<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function show() { return view('auth.register'); }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name'      => ['required', 'string', 'max:100'],
            'username'       => ['required', 'string', 'min:4', 'max:50', 'alpha_dash:ascii', 'unique:users,username'],
            'password'       => ['required', 'confirmed', Password::min(8)],
            'contact_number' => ['required', 'string', 'regex:/^[0-9+\-\s]{7,15}$/', 'max:15'],
            'address'        => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'username.unique'         => 'That username is already taken.',
            'username.alpha_dash'     => 'Use only letters, numbers, dashes and underscores in the username.',
            'password.confirmed'      => 'The passwords do not match.',
            'contact_number.regex'    => 'Enter a valid phone number.',
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'full_name' => $data['full_name'], 'username' => $data['username'],
                'password'  => $data['password'], 'role' => 'customer', 'status' => 'Active',
            ]);
            Customer::create([
                'user_id' => $user->id, 'customer_name' => $data['full_name'],
                'contact_number' => $data['contact_number'], 'address' => $data['address'],
                'customer_type' => 'Household',
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

       return redirect()->route('order')->with('ok', 'Welcome to AquaPoint! You can request a delivery below.');
    }
}