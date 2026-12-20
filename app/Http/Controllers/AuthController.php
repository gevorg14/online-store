<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, RateLimiter};
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login() { return view('login'); }
    public function register() { return view('register'); }
    private function email(Request $request): void { $request->merge(['email'=>mb_strtolower(trim((string) $request->input('email')))]); }
    public function signIn(Request $request)
    {
        $this->email($request);
        $credentials=$request->validate(['email'=>'required|email|max:160','password'=>'required|string|max:64']);
        $key='sign-in:'.hash('sha256',$credentials['email'].'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key,5)) throw ValidationException::withMessages(['email'=>'Too many attempts. Try again in a minute.']);
        if (!Auth::attempt($credentials)) {
            RateLimiter::hit($key,60);
            throw ValidationException::withMessages(['email'=>'Email or password is incorrect.']);
        }
        RateLimiter::clear($key); $request->session()->regenerate(); return redirect()->intended('/');
    }
    public function create(Request $request)
    {
        $this->email($request);
        $data=$request->validate(['name'=>'required|string|max:100','email'=>'required|email|max:160|unique:users,email',
            'password'=>['required','string','min:10','max:64','confirmed',function ($attribute,$value,$fail) { if (strlen($value)>72) $fail('Use a password of at most 72 bytes.'); }]]);
        User::create(['name'=>$data['name'],'email'=>$data['email'],'password'=>$data['password']]);
        return redirect('/login')->with('success','Your account is ready. Sign in to continue.');
    }
    public function logout(Request $request)
    {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect('/');
    }
}
