<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Services\Activity;
use App\Services\Policy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function csrf(Request $r)
    {
        return ['token' => csrf_token()];
    }

    public function me(Request $r)
    {
        return ['user' => $r->user()?->load('role')];
    }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($data)) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
        }
        $r->session()->regenerate();
        Activity::log('auth.login', $r->user());

        return ['user' => $r->user()->load('role')];
    }

    public function logout(Request $r)
    {
        Activity::log('auth.logout', $r->user());
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return ['message' => 'Anda telah keluar.'];
    }

    public function register(Request $r)
    {
        abort_unless(Policy::get()['self_registration'], 403, 'Pendaftaran mandiri dinonaktifkan.');
        $d = $r->validate(['name' => 'required|string|max:150', 'email' => 'required|email|max:255|unique:users', 'phone' => 'required|string|max:30', 'address' => 'required|string|max:2000', 'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()]]);
        unset($d['password_confirmation']);
        $u = DB::transaction(function () use ($d) {
            $u = User::create($d + ['role_id' => Role::where('name', 'Member')->firstOrFail()->id, 'status' => Policy::get()['registration_approval'] ? 'Pending' : 'Active', 'member_number' => 'MBR-'.strtoupper(Str::random(10))]);
            Activity::log('member.registered', $u);

            return $u;
        });
        Auth::login($u);
        $r->session()->regenerate();

        return response()->json(['user' => $u->load('role')], 201);
    }

    public function profile(Request $r)
    {
        $u = $r->user();
        $d = $r->validate(['name' => 'required|string|max:150', 'phone' => 'required|string|max:30', 'address' => 'required|string|max:2000',
            'email' => 'required|email|max:255|unique:users,email,'.$u->id, 'current_password' => 'nullable|string', 'password' => ['nullable', 'confirmed', PasswordRule::min(10)->letters()->numbers()]]);
        if ($d['email'] !== $u->email || ! empty($d['password'])) {
            if (! Hash::check($d['current_password'] ?? '', $u->password)) {
                throw ValidationException::withMessages(['current_password' => 'Kata sandi saat ini diperlukan untuk mengubah email atau kata sandi.']);
            }
        }
        $before = collect($u->getAttributes())->except(['password', 'remember_token'])->all();
        unset($d['current_password'],$d['password_confirmation']);
        if (empty($d['password'])) {
            unset($d['password']);
        }
        $u->update($d);
        Activity::log('profile.updated', $u, $before);

        return ['user' => $u->load('role')];
    }

    public function forgot(Request $r)
    {
        $r->validate(['email' => 'required|email']);
        Password::sendResetLink($r->only('email'));

        return ['message' => 'Jika email terdaftar, tautan pemulihan telah dikirim. Periksa kotak masuk Anda.'];
    }

    public function reset(Request $r)
    {
        $r->validate(['email' => 'required|email', 'token' => 'required|string', 'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()]]);
        $status = Password::reset($r->only('email', 'password', 'password_confirmation', 'token'), function (User $u, string $password) {
            $u->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->where('user_id', $u->id)->delete();
            Activity::log('auth.password_reset', $u);
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['token' => 'Tautan tidak valid atau telah kedaluwarsa.']);
        }

        return ['message' => 'Kata sandi berhasil diperbarui. Silakan masuk.'];
    }
}
