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
        if (! $user) {
            return response()->json(['message' => 'No account with this email.', 'link' => null], 404);
        }

        $token = Str::random(64);
        $tokens = Mongo::col('reset_tokens');
        $tokens->deleteMany(['user_id' => new ObjectId((string) $user->id)]);
        $tokens->insertOne([
            'user_id'    => new ObjectId((string) $user->id),
            'token'      => Hash::make($token),     // hashed, like a password
            'created_at' => Mongo::now(),           // real Date: the TTL index deletes it after 1 h
        ]);

        // No email: the link is returned and displayed on screen
        $link = rtrim(config('app.frontend_url', 'http://localhost:5173'), '/')
            . '/reset-password?token=' . $token . '&email=' . urlencode($data['email']);

        return response()->json(['message' => 'Reset link created (valid 1 hour).', 'link' => $link]);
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
