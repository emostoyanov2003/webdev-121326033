<?php

namespace App\Http\Controllers;

use App\Models\EnglishUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Auth\Notifications\ResetPassword;

class EnglishAuthController extends Controller
{
    // Показва формата за регистрация
    public function showRegister()
    {
        return view('english.auth.register');
    }

    // Регистрация (в таблица english_users, не users)
    public function register(Request $request)
    {
        if(is_string($request->input('email'))) $request->merge(['email'=>mb_strtolower(trim($request->input('email')))]);
        $validated = $request->validate([
            'name'      => 'required|string|max:150',
            'surname'   => 'required|string|max:150',
            'last_name' => 'required|string|max:150',
            'email'     => 'required|email|max:255|unique:english_users,email', // <-- важно
            'phone'     => 'required|string|min:10|max:30',
            'password'  => 'required|string|min:8|confirmed',
            'terms'     => 'required|accepted',
        ], [
            'name.required'      => 'Моля, въведете име.',
            'surname.required'   => 'Моля, въведете презиме.',
            'last_name.required' => 'Моля, въведете фамилия.',
            'email.required'     => 'Моля, въведете имейл адрес.',
            'email.email'        => 'Невалиден имейл адрес.',
            'email.unique'       => 'Този имейл вече е регистриран.',
            'phone.required'     => 'Моля, въведете телефонен номер.',
            'phone.min'          => 'Телефонният номер трябва да съдържа поне 10 цифри.',
            'password.required'  => 'Моля, въведете парола.',
            'password.min'       => 'Паролата трябва да съдържа поне 8 символа.',
            'password.confirmed' => 'Паролите не съвпадат.',
            'terms.accepted'     => 'Необходимо е да приемете Общите условия и Политиката за поверителност.',
            'terms.required'     => 'Необходимо е да приемете Общите условия и Политиката за поверителност.',
        ]);

        $user = EnglishUser::create([
            'name'      => $validated['name'],
            'surname'   => $validated['surname'],
            'last_name' => $validated['last_name'],
            'email'     => $validated['email'],
            'phone'     => $validated['phone'],
            'password'  => Hash::make($validated['password']),
            'role'      => 'user',
            'terms_accepted_at' => now(),
        ]);

        // логваме през guard('english')
        Auth::guard('english')->login($user);
        $request->session()->regenerate();

        // смени към име на реален маршрут (home/dashboard)
        return redirect()->intended(route('english.home'));
    }

    // Показва формата за логин
    public function showLogin()
    {
        if (Auth::guard('english')->check()) {
            return redirect()->route('english.home');
        }
        return view('english.auth.login');
    }

    // Обработва логина (guard: english)
    public function login(Request $request)
    {
        if(is_string($request->input('email'))) $request->merge(['email'=>mb_strtolower(trim($request->input('email')))]);
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ], [
            'email.required'    => 'Моля, въведете имейл адрес.',
            'email.email'       => 'Моля, въведете валиден имейл адрес.',
            'password.required' => 'Моля, въведете парола.',
        ]);

        if (Auth::guard('english')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            
            return redirect()->intended(route('english.home'));
        }

        return back()->withErrors([
            'email' => 'Грешен имейл или парола.',
        ])->onlyInput('email');
    }

    // Logout (guard: english)
    public function logout(Request $request)
    {
        if($request->user()) app(\App\Services\ApiSessionService::class)->revokeBrowserSessions($request->user(),$request->session()->getId());
        Auth::guard('english')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('english.login');
    }

    // --- Забравена парола: форма ---
    public function showForgotPassword()
    {
        return view('english.auth.forgot-password');
    }

    // --- Изпращане на линк за възстановяване (broker: english) ---
    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        ResetPassword::createUrlUsing(function ($notifiable, string $token) {
            return url(route('english.password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));
        });

        $status = Password::broker('english')->sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT || $status === Password::INVALID_USER) {
            return back()->with('status','Ако профилът съществува, ще получите линк за възстановяване.');
        }

        $errorMessages = [
            Password::RESET_THROTTLED   => 'Моля, изчакайте малко преди да поискате нов линк.',
            Password::INVALID_USER      => 'Няма регистриран потребител с този имейл адрес.',
            Password::RESET_LINK_SENT   => 'Линкът беше изпратен успешно.',
            Password::RESET_THROTTLED   => 'Прекалено много опити, опитайте по‑късно.',
        ];

        return back()->withErrors(['email' => $errorMessages[$status] ?? 'Възникна неочаквана грешка.']);
    }

    // --- Форма за нова парола ---
    public function showResetForm(string $token)
    {
        return view('english.auth.reset-password', [
            'token' => $token,
            'email' => request('email'),
        ]);
    }

    // --- Обновяване на паролата (broker: english) ---
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token'                 => 'required',
            'email'                 => 'required|email',
            'password'              => 'required|string|min:8|confirmed',
        ]);

        $status = Password::broker('english')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (EnglishUser $user, string $password) {
                $user->forceFill([
                    'password'       => Hash::make($password),
                    'remember_token' => Str::random(60),
                    'email_verified_at' => now(),
                ])->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('english.login')
            : back()->withErrors(['email' => __($status)]);
    }
}
