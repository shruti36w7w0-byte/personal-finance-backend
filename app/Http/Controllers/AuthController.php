<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function __construct(
        private AuthService $authService
    ) {
    }

    /**
     * Register
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->register(
                $request->validated()
            );

            Log::info('User registered successfully', [
                'user_id' => $result['user']->id,
                'ip' => $request->ip(),
                'path' => $request->path(),
                'action' => 'register',
                'status' => 'success',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'User registered successfully.',
                'data' => [
                    'user' => $result['user'],
                    'token' => $result['token'],
                ],
            ], 201);

        } catch (\Throwable $e) {

            Log::error('User registration failed', [
                'ip' => $request->ip(),
                'path' => $request->path(),
                'action' => 'register',
                'status' => 'failed',
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to register user.',
            ], 500);
        }
    }

    /**
     * Login
     */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->login(
                $request->email,
                $request->password
            );

            Log::info('User logged in successfully', [
                'user_id' => $result['user']->id,
                'ip' => $request->ip(),
                'path' => $request->path(),
                'action' => 'login',
                'status' => 'success',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Login successful.',
                'data' => [
                    'user' => $result['user'],
                    'token' => $result['token'],
                ],
            ]);

        } catch (\Throwable $e) {

            Log::warning('Login failed', [
                'ip' => $request->ip(),
                'path' => $request->path(),
                'action' => 'login',
                'status' => 'failed',
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password.',
            ], 401);
        }
    }

    /**
     * Logout
     */
    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout(
            $request->user()
        );

        Log::info('User logged out', [
            'user_id' => $request->user()->id,
            'ip' => $request->ip(),
            'path' => $request->path(),
            'action' => 'logout',
            'status' => 'success',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Logout successful.',
            'data' => null,
        ]);
    }

    /**
     * Profile
     */
    public function profile(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Profile fetched successfully.',
            'data' => [
                'user' => $request->user(),
            ],
        ]);
    }
}