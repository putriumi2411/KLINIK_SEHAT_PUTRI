<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class AuthController extends Controller {
  public function form() { return view('login'); }
  public function login(Request $r) {
    if (Auth::attempt($r->validate(['email' => 'required|email', 'password' => 'required']))) { $r->session()->regenerate(); return redirect('/'); }
    return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
  }
  public function logout(Request $r) { Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken(); return redirect('/login'); }
}
