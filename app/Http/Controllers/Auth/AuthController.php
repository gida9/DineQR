<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Restaurant\QrRestaurant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;

final class AuthController extends Controller
{
    public function loginForm()
    {
        return view('auth.login');
    }

    public function registerForm()
    {
        return view('auth.register');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        if (!Auth::attempt($data)) {
            throw ValidationException::withMessages([
                'email' => 'Invalid email or password.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->route('restaurants.index');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'restaurant_name' => ['required', 'string', 'max:150'],
            'password' => [
                'required',
                'confirmed',
                'max:72',
                Password::min(10)->letters()->numbers(),
            ],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);

            $slug = Str::slug($data['restaurant_name']);

            $restaurant = QrRestaurant::create([
                'name' => $data['restaurant_name'],
                'slug' => ($slug ?: 'restaurant').'-'.Str::lower(Str::random(12)),
                'is_active' => true,
                'currency' => 'SAR',
                'timezone' => 'Asia/Riyadh',
            ]);

            DB::table('qr_restaurant_users')->insert([
                'restaurant_id' => $restaurant->id,
                'user_id' => $user->id,
                'role' => 'owner',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('qr_theme_settings')->insert([
                'restaurant_id' => $restaurant->id,
                'primary_color' => '#176B57',
                'background_color' => '#F8FAF9',
                'text_color' => '#182822',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $user;
        });

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('restaurants.index');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
