<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Mail\ResetPasswordMail;
use App\Models\User;
use App\Support\Mongo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use MongoDB\BSON\ObjectId;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Log;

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
        $data = $request->validate(['email' => ['required', 'string', 'email']]);

        $user = User::where('email', $data['email'])->first();

        if ($user) {
            $token = Str::random(64);
            $tokens = Mongo::col('reset_tokens');
            $tokens->deleteMany(['user_id' => new ObjectId((string) $user->id)]);
            $tokens->insertOne([
                'user_id'    => new ObjectId((string) $user->id),
                'token'      => Hash::make($token),
                'created_at' => Mongo::now(),   // real Date: the TTL index removes it after 1 h
            ]);

            $link = rtrim(config('app.frontend_url'), '/')
                . '/reset-password?token=' . $token . '&email=' . urlencode($data['email']);

            try {
                $user->notify(new ResetPasswordNotification($link));
            } catch (\Throwable $e) {
                Log::warning('Reset email failed: ' . $e->getMessage());
            }
        }

        // Same answer whether the email exists or not
        return response()->json(['message' => 'If this email exists, a reset link has been sent.']);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'string', 'email'],
            'token'    => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $invalid = ValidationException::withMessages(['token' => ['This reset link is invalid or has expired.']]);

        $user = User::where('email', $data['email'])->first();
        if (! $user) throw $invalid;

        $tokens = Mongo::col('reset_tokens');
        $record = $tokens->findOne(['user_id' => new ObjectId((string) $user->id)]);

        // TTL can lag up to 60 s, so the age is checked here too
        if (! $record
            || $record['created_at']->toDateTime()->getTimestamp() < now()->subHour()->getTimestamp()
            || ! Hash::check($data['token'], $record['token'])) {
            throw $invalid;
        }

        $user->password = $data['password'];     // hashed by the model cast
        $user->save();

        $tokens->deleteMany(['user_id' => new ObjectId((string) $user->id)]);
        $user->tokens()->delete();

        return response()->json(['message' => 'Password reset successfully.']);
    }
}
