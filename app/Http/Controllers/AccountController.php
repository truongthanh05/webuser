<?php

namespace App\Http\Controllers;

use App\Services\GameAccounts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function loginForm() { return view('account.login'); }

    public function login(Request $request, GameAccounts $accounts)
    {
        $input = $request->validate(['username' => 'required|string|max:20', 'password' => 'required|string|max:100']);
        try { $user = $accounts->authenticate($input['username'], $input['password']); }
        catch (\Illuminate\Database\QueryException) {
            return back()->withErrors(['username' => 'Chưa kết nối được database game. Vui lòng kiểm tra MySQL đang chạy.'])->onlyInput('username');
        }
        $accounts->loginAttempt($input['username'], $user?->id, $user !== null, $request->ip());
        if (!$user) { throw ValidationException::withMessages(['username' => 'Tài khoản hoặc mật khẩu không đúng, hoặc tài khoản đã bị khóa.']); }
        Auth::login($user, false);
        $request->session()->regenerate();
        $request->session()->put('account_password_stamp', $user->passwordStamp());
        return redirect()->intended(route('account'));
    }

    public function dashboard() { return view('account.dashboard'); }
    public function passwordForm() { return view('account.password'); }

    public function changePassword(Request $request, GameAccounts $accounts)
    {
        $input = $request->validate([
            'current_password' => 'required|string|max:100',
            'password' => 'required|string|min:6|max:100|confirmed|different:current_password',
        ]);
        try { $accounts->changePassword($request->user(), $input['current_password'], $input['password']); }
        catch (\Illuminate\Database\QueryException) {
            return back()->withErrors(['current_password' => 'Chưa đổi được mật khẩu. Vui lòng thử lại.']);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('status', 'Đã đổi mật khẩu. Vui lòng đăng nhập lại.');
    }

    public function history(Request $request, GameAccounts $accounts)
    {
        $kind = $request->query('type', 'login');
        if (!is_string($kind) || !in_array($kind, ['login', 'donate', 'giftcode'], true)) { abort(404); }
        $input = $request->validate(['page' => 'nullable|integer|min:1|max:10000']);
        $entries = $accounts->history($kind, $request->user()->id, (int) ($input['page'] ?? 1), $request->url());
        return view('account.history', compact('entries', 'kind'));
    }

    public function feature(Request $request)
    {
        return view('account.pending', ['feature' => $request->routeIs('account.donate') ? 'Donate chuyển khoản' : 'Giftcode']);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }
}
