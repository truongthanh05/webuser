<?php

namespace App\Services;

use App\Models\GameAccount;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GameAccounts
{
    public function authenticate(string $username, string $password): ?GameAccount
    {
        // Bound parameters, matching the existing game credential comparison.
        return GameAccount::where('username', $username)->where('password', $password)->where('ban', 0)->first();
    }

    public function profile(GameAccount $user): object
    {
        $player = null;
        try { $player = DB::table('player')->where('account_id', $user->id)->first(['id', 'name', 'gender', 'head']); }
        catch (\Illuminate\Database\QueryException) { /* A character is optional for website login. */ }
        return (object) [
            'id' => $user->id, 'username' => $user->username, 'active' => $user->active,
            'player_id' => $player?->id, 'player_name' => $player?->name, 'gender' => $player?->gender, 'head' => $player?->head,
        ];
    }

    public function loginAttempt(string $username, ?int $id, bool $success, string $ip): void
    {
        try {
            DB::table('web_login_attempts')->insert([
                'game_account_id' => $id, 'attempted_username' => $username, 'ip_address' => $ip,
                'success' => $success, 'result_code' => $success ? 'ok' : 'invalid_credentials', 'occurred_at' => now(),
            ]);
        } catch (\Illuminate\Database\QueryException) { /* Optional history must not block account login. */ }
    }

    public function changePassword(GameAccount $user, string $current, string $next): void
    {
        DB::transaction(function () use ($user, $current, $next) {
            $row = DB::table('account')->where('id', $user->id)->where('password', $current)->where('ban', 0)
                ->lockForUpdate()->first(['id', 'password', 'last_time_login', 'last_time_logout']);
            if (!$row) { throw ValidationException::withMessages(['current_password' => 'Mật khẩu hiện tại không đúng.']); }
            if ($row->last_time_login && (!$row->last_time_logout || strtotime($row->last_time_login) > strtotime($row->last_time_logout))) {
                throw ValidationException::withMessages(['current_password' => 'Hãy thoát game hoàn toàn rồi thử lại.']);
            }
            DB::table('account')->where('id', $user->id)->where('password', $row->password)->update(['password' => $next]);
        });
        try {
            DB::table('web_audit_logs')->insert(['actor_game_account_id' => $user->id, 'actor_type' => 'user', 'action' => 'password_changed', 'created_at' => now()]);
        } catch (\Illuminate\Database\QueryException) { /* Optional audit table. */ }
    }

    public function history(string $kind, int $accountId, int $page, string $path): LengthAwarePaginator
    {
        [$table, $columns] = match ($kind) {
            'login' => ['web_login_attempts', ['id', 'ip_address', 'success', 'occurred_at']],
            'donate' => ['web_orders', ['id', 'order_code', 'total_vnd', 'status', 'created_at']],
            'giftcode' => ['web_giftcode_redemptions', ['id', 'code_masked', 'status', 'created_at']],
        };
        try {
            $query=DB::table($table)->where($table.'.game_account_id', $accountId);
            if ($kind==='donate' && \Illuminate\Support\Facades\Schema::hasTable('web_order_finance')) {
                $query->leftJoin('web_order_finance as finance','finance.order_id','=','web_orders.id')
                    ->where(fn($q)=>$q->whereNull('finance.kind')->orWhere('finance.kind','deposit'));
            }
            return $query->orderByDesc($table.'.id')->select(array_map(fn($c)=>$table.'.'.$c,$columns))->paginate(10, ['*'], 'page', $page)->withQueryString();
        }
        catch (\Illuminate\Database\QueryException) { return new LengthAwarePaginator([], 0, 10, $page, ['path' => $path, 'query' => ['type' => $kind]]); }
    }
}
