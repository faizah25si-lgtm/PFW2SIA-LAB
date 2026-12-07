<?php

namespace App\Http\Controllers;


use App\Models\User;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function index()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        // Cek validasi input form login
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        // Cek apakah $credentials tersedia di database
        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            // Set session
            $request->session()->regenerate();

            // Simpan waktu login
            session(['last_login' => now()]);

            // Diarahkan ke halaman dashboard
            return redirect()->intended(route('dashboard'))
                ->with('success', 'Login berhasil!');
        }

        // Jika login gagal, kembalikan ke halaman login dengan pesan error
        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }


    public function handleGoogleCallback(Request $request)
    {
        //$googleUser = Socialite::driver('google')->user();Z
        $googleUser = Socialite::driver('google')
            ->setHttpClient(new Client(['verify' => false]))
            ->stateless()
            ->user();

        $email_user = $googleUser->email;
        //dd($email_user);

        // - Cek Apakah email ada
        $user = User::where('email', $email_user)->first();

        // - jika ada -> redirect dashboard
        if ($user) {
            Auth::login($user);
            session(['last_login' => now()]);
            return redirect()->intended(route('dashboard.index'));
        }

        // - jika tidak -> redirect ke halaman login + info errornya
        return redirect()->route('auth.login')
            ->withErrors('Email ' . $email_user . ' tidak dikenali!');
    }
    /**Kode untuk autentikasi dan redirect. */
}
