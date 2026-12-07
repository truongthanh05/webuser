<?php

namespace Tests\Feature;

use App\Models\GameAccount;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\AccountSchema;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use AccountSchema;
    protected function setUp(): void { parent::setUp(); $this->prepareAccountSchema(); }

    private function signIn(string $username = 'player-one', string $password = 'fixture-password'): void
    {
        session()->forget('url.intended');
        $this->post('/dang-nhap', compact('username', 'password'))->assertRedirect('/tai-khoan');
        $this->assertAuthenticated();
    }

    public function test_existing_game_credentials_log_in_directly_without_creating_a_web_account(): void
    {
        $this->signIn();
        $this->assertSame(11, Auth::id());
        $this->assertDatabaseCount('web_users', 0);
        $this->assertDatabaseCount('web_sessions', 0);
        $this->assertDatabaseHas('web_login_attempts', ['game_account_id' => 11, 'success' => 1]);
        $this->assertArrayNotHasKey('password', Auth::user()->toArray());
        $this->assertArrayNotHasKey('is_admin', Auth::user()->toArray());
        $this->assertStringNotContainsString('fixture-password', serialize(session()->all()));
        $this->get('/tai-khoan')->assertOk()->assertSee('Chiến binh')->assertSee('Donate chuyển khoản')->assertSee('Giftcode');
    }

    public function test_wrong_credentials_and_sql_injection_do_not_log_in(): void
    {
        foreach ([['player-one', 'wrong'], ['missing', 'fixture-password'], ["' OR 1=1 --", 'wrong']] as [$username, $password]) {
            $this->from('/dang-nhap')->post('/dang-nhap', compact('username', 'password'))->assertSessionHasErrors('username');
            $this->assertGuest();
        }
        $this->assertDatabaseCount('web_users', 0);
    }

    public function test_account_table_alone_is_enough_to_log_in_and_show_empty_history(): void
    {
        $tables = json_decode(file_get_contents(base_path('content/schema-reference.json')), true)['tables'];
        foreach (array_keys($tables) as $table) { if (str_starts_with($table, 'web_')) { Schema::drop($table); } }
        Schema::drop('player');
        $this->signIn();
        $this->get('/tai-khoan')->assertOk()->assertSee('player-one');
        $this->get('/tai-khoan/lich-su')->assertOk()->assertSee('Chưa có lịch sử');
    }

    public function test_active_zero_and_no_character_do_not_block_login(): void
    {
        $this->signIn('player-two', 'other-password');
        $this->get('/tai-khoan')->assertOk()->assertSee('player-two');
    }

    public function test_banned_account_is_denied_and_revoked_when_ban_changes(): void
    {
        DB::table('account')->where('id', 11)->update(['ban' => true]);
        $this->post('/dang-nhap', ['username' => 'player-one', 'password' => 'fixture-password'])->assertSessionHasErrors('username');
        $this->assertGuest();
        DB::table('account')->where('id', 11)->update(['ban' => false]);
        $this->signIn();
        DB::table('account')->where('id', 11)->update(['ban' => true]);
        Auth::guard()->forgetUser(); // Simulate a new HTTP request loading the account from DB.
        $this->get('/tai-khoan')->assertRedirect('/dang-nhap');
        $this->assertGuest();
        $this->get('/')->assertOk();
    }

    public function test_guests_read_public_content_but_cannot_open_donate_or_giftcode(): void
    {
        foreach (['/', '/dien-dan', '/cam-nang', '/cam-nang/chuyen-sinh'] as $path) { $this->get($path)->assertOk(); }
        foreach (['/tai-khoan', '/tai-khoan/donate', '/tai-khoan/giftcode', '/tai-khoan/lich-su', '/tai-khoan/doi-mat-khau'] as $path) { $this->get($path)->assertRedirect('/dang-nhap'); }
        $this->get('/dang-ky')->assertNotFound();
        $this->post('/dang-ky')->assertNotFound();
        $this->signIn();
        $this->get('/tai-khoan/donate')->assertOk()->assertSee('Sắp mở');
        $this->get('/tai-khoan/giftcode')->assertOk()->assertSee('Sắp mở');
        $this->post('/tai-khoan/donate')->assertStatus(405);
        $this->post('/tai-khoan/giftcode')->assertStatus(405);
        $this->assertDatabaseCount('web_orders', 0);
    }

    public function test_histories_only_show_the_current_game_account(): void
    {
        foreach ([11, 22] as $id) {
            DB::table('web_orders')->insert(['order_code' => 'ORDER-'.$id, 'game_account_id' => $id, 'total_vnd' => 20000, 'expires_at' => now()->addHour()]);
            DB::table('web_giftcode_redemptions')->insert(['request_key' => 'req-'.$id, 'game_account_id' => $id, 'code_sha256' => hash('sha256', 'fixture-'.$id), 'code_masked' => 'MASK-'.$id]);
            DB::table('web_login_attempts')->insert(['game_account_id' => $id, 'success' => true, 'ip_address' => '127.0.0.'.$id]);
        }
        $this->signIn();
        $this->get('/tai-khoan/lich-su?type=donate&game_account_id=22')->assertOk()->assertSee('ORDER-11')->assertDontSee('ORDER-22');
        $this->get('/tai-khoan/lich-su?type=giftcode')->assertOk()->assertSee('MASK-11')->assertDontSee('MASK-22');
        $this->get('/tai-khoan/lich-su')->assertOk()->assertSee('127.0.0.11')->assertDontSee('127.0.0.22');
    }

    public function test_password_change_updates_existing_account_and_invalidates_old_session(): void
    {
        $this->signIn();
        $oldStamp = session('account_password_stamp');
        $guardKey = Auth::guard()->getName();
        $this->post('/tai-khoan/doi-mat-khau', ['current_password' => 'fixture-password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertRedirect('/dang-nhap')->assertSessionHas('status');
        $this->assertDatabaseHas('account', ['id' => 11, 'password' => 'new-password']);
        $this->assertGuest();
        $this->withSession([$guardKey => 11, 'account_password_stamp' => $oldStamp]);
        Auth::guard()->forgetUser();
        $this->get('/tai-khoan')->assertRedirect('/dang-nhap');
        $this->assertGuest();
        $this->signIn('player-one', 'new-password');
    }

    public function test_wrong_old_password_online_game_and_mismatched_confirmation_do_not_change_password(): void
    {
        $this->signIn();
        $this->post('/tai-khoan/doi-mat-khau', ['current_password' => 'wrong', 'password' => 'new-pass', 'password_confirmation' => 'new-pass'])->assertSessionHasErrors('current_password');
        $this->post('/tai-khoan/doi-mat-khau', ['current_password' => 'fixture-password', 'password' => 'new-pass', 'password_confirmation' => 'mismatch'])->assertSessionHasErrors('password');
        DB::table('account')->where('id', 11)->update(['last_time_login' => '2026-11-21 12:00:00', 'last_time_logout' => '2026-11-21 11:00:00']);
        $this->post('/tai-khoan/doi-mat-khau', ['current_password' => 'fixture-password', 'password' => 'new-pass', 'password_confirmation' => 'new-pass'])->assertSessionHasErrors('current_password');
        $this->assertDatabaseHas('account', ['id' => 11, 'password' => 'fixture-password']);
    }

    public function test_public_articles_still_work_if_a_previous_login_loses_database_access(): void
    {
        $this->signIn();
        Auth::guard()->forgetUser();
        Schema::drop('account');
        $this->get('/')->assertOk()->assertSee('Đăng nhập');
        $this->assertGuest();
        $this->get('/cam-nang/chuyen-sinh')->assertOk();
    }

    public function test_logout_removes_the_session_and_private_pages_are_protected_again(): void
    {
        $this->signIn();
        $this->post('/dang-xuat')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/tai-khoan/giftcode')->assertRedirect('/dang-nhap');
    }

    public function test_login_attempts_are_limited_and_csrf_is_required(): void
    {
        for ($i = 0; $i < 5; $i++) { $this->post('/dang-nhap', ['username' => 'throttle-test', 'password' => 'wrong'])->assertStatus(302); }
        $this->post('/dang-nhap', ['username' => 'throttle-test', 'password' => 'wrong'])->assertStatus(429);
        $this->app['env'] = 'csrf-check';
        $this->post('/dang-nhap', ['username' => 'player-one', 'password' => 'wrong'])->assertStatus(419);
    }
}
