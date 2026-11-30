<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->validated());
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user'  => $user,
            'token' => $token,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'user'  => $user,
            'token' => $token,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        try {
            $user = User::where('email', $data['email'])->first();

            if ($user) {
                $token = Str::random(64);
                $table = DB::connection('mongodb')->table('password_resets');

                $table->where('email', $data['email'])->delete();
                $table->insert([
                    'email'      => $data['email'],
                    'token'      => Hash::make($token),
                    'created_at' => now()->timestamp,
                ]);

                $url = env('FRONTEND_URL', 'http://localhost:5173')
                    . '/reset-password?token=' . $token
                    . '&email=' . urlencode($data['email']);

                Mail::to($data['email'])->send(new ResetPasswordMail($url));
            }
        } catch (\Throwable $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'file'  => basename($e->getFile()) . ':' . $e->getLine(),
            ], 500);
        }

        // Same answer whether the email exists or not (security)
        return response()->json([
            'message' => 'If this email exists, a reset link has been sent.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'token'    => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $table = DB::connection('mongodb')->table('password_resets');
        $record = $table->where('email', $data['email'])->first();
        $record = $record ? (array) $record : null;

        $expired = $record && (now()->timestamp - $record['created_at']) > 3600;

        if (! $record || $expired || ! Hash::check($data['token'], $record['token'])) {
            throw ValidationException::withMessages([
                'token' => ['This reset link is invalid or has expired.'],
            ]);
        }

        $user = User::where('email', $data['email'])->firstOrFail();
        $user->password = $data['password'];
        $user->save();

        $table->where('email', $data['email'])->delete();
        $user->tokens()->delete();

        return response()->json(['message' => 'Password reset successfully.']);
    }
}
