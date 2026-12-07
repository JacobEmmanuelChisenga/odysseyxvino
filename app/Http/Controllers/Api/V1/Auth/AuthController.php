<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DeleteAccountRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\RequestOtpRequest;
use App\Http\Requests\Auth\ResetPinRequest;
use App\Http\Resources\UserResource;
use App\Services\Auth\AuthService;
use App\Services\Customers\CustomerAccountDeletionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly CustomerAccountDeletionService $accountDeletion,
    ) {}

    public function requestOtp(RequestOtpRequest $request): JsonResponse
    {
        $this->authService->requestRegistrationOtp($request->validated('phone'));

        return response()->json([
            'message' => 'OTP sent successfully.',
        ]);
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());

        return response()->json([
            'message' => 'Registration successful.',
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'user' => new UserResource($result['user']),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login(
            $request->validated('phone'),
            $request->validated('pin'),
        );

        return response()->json([
            'message' => 'Login successful.',
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'user' => new UserResource($result['user']),
        ]);
    }

    public function requestPinReset(RequestOtpRequest $request): JsonResponse
    {
        $this->authService->requestPinResetOtp($request->validated('phone'));

        return response()->json([
            'message' => 'If the phone number is registered, an OTP has been sent.',
        ]);
    }

    public function resetPin(ResetPinRequest $request): JsonResponse
    {
        $data = $request->validated();

        $this->authService->resetPin($data['phone'], $data['otp'] ?? '', $data['pin']);

        return response()->json([
            'message' => 'PIN reset successfully.',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $accessToken = $request->user()->currentAccessToken();

        if ($accessToken instanceof \Laravel\Sanctum\PersonalAccessToken) {
            $accessToken->delete();
        }

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('customerProfile'));
    }

    public function destroyAccount(DeleteAccountRequest $request): JsonResponse
    {
        $user = $request->user();
        $this->accountDeletion->deleteByCustomer($user, $request->validated('pin'));

        return response()->json([
            'message' => 'Your account has been deleted.',
        ]);
    }
}
