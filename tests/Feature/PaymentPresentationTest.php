<?php
namespace Tests\Feature;

use App\Models\GameAccount;
use Tests\Support\AccountSchema;
use Tests\TestCase;

class PaymentPresentationTest extends TestCase {
    use AccountSchema;
    protected function setUp(): void {parent::setUp();$this->prepareAccountSchema();view()->share('errors',new \Illuminate\Support\ViewErrorBag());require_once base_path('payments/bootstrap.php');}
    private function paymentData(?int $first): array {
        return ['enabled'=>true,'exchange_enabled'=>true,'wallet'=>['balance'=>20000,'total_coin'=>20000,'streak'=>2,'first_order_id'=>$first],
            'pending'=>null,'settings'=>\NroPayments\Rules::defaults(),'catalog_names'=>[457=>'Thỏi vàng',1693=>'Cải trang'],
            'orders'=>[],'ledger'=>[],'claims'=>[],'history_page'=>1,'has_more'=>false];
    }
    public function test_forum_replaces_feedback_with_public_top_link(): void {
        $this->get('/')->assertOk()->assertSee('/top-nap#forum-board',false)->assertSee('TOP NẠP')->assertDontSee('Góp ý');
    }
    public function test_first_deposit_reward_disappears_only_after_confirmed_first_order(): void {
        $this->actingAs(GameAccount::findOrFail(11));
        $this->view('account.payments',['data'=>$this->paymentData(null),'requestKey'=>'fixture'])->assertSee('Quà nạp đầu')->assertSee('reward-first')->assertSee('data-exchange-dialog',false);
        $this->view('account.payments',['data'=>$this->paymentData(123),'requestKey'=>'fixture'])->assertDontSee('Quà nạp đầu')->assertDontSee('reward-first')->assertSee('Quà tích lũy')->assertSee('VIP hằng ngày');
    }
    public function test_leaderboard_escapes_names_and_renders_all_ten_characters(): void {
        $top=[];for($i=0;$i<10;$i++)$top[]=['name'=>$i===0?'<script>bad</script>':'Player'.$i,'total_vnd'=>100000-$i];
        $this->view('account.top',compact('top'))->assertSee('&lt;script&gt;bad&lt;/script&gt;',false)->assertDontSee('<script>bad</script>',false)->assertSee('Player9')->assertSee('rank-1')->assertSee('TOP NẠP');
        $this->view('account.top',['top'=>[]])->assertSee('Chưa có giao dịch nạp được xác nhận.');
    }
}
