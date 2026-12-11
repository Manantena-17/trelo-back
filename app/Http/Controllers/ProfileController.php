<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'last_name'        => ['required', 'string', 'min:2', 'max:100'],
            'first_name'       => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^03[2-478] [0-9]{2} [0-9]{3} [0-9]{2}$/'],
            'email'            => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id . ',_id'],
            'current_password' => ['nullable', 'string'],
            'password'         => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (! empty($data['password'])) {
            if (empty($data['current_password']) || ! Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => ['Current password is incorrect.'],
                ]);
            }
            $user->password = $data['password'];
        }

        $user->fill([
            'last_name'  => $data['last_name'],
            'first_name' => $data['first_name'],
            'phone'      => $data['phone'],
            'email'      => $data['email'],
        ]);
        $user->save();

        return response()->json($user);
    }
}
