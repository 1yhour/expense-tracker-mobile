<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateAvatarRequest;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Requests\Profile\UpdateSettingsRequest;
use App\Http\Resources\UserResource;
use App\Http\Resources\UserSettingResource;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(
        protected ProfileService $profileService
    ) {}

    public function show(Request $request): UserResource
    {
        return new UserResource(
            $this->profileService->getProfile($request->user('api'))
        );
    }

    public function update(UpdateProfileRequest $request): UserResource
    {
        return new UserResource(
            $this->profileService->updateProfile(
                $request->user('api'),
                $request->validated()
            )
        );
    }

    public function updateAvatar(UpdateAvatarRequest $request): UserResource
    {
        return new UserResource(
            $this->profileService->updateAvatar(
                $request->user('api'),
                $request->file('avatar')
            )
        );
    }

    public function deleteAvatar(Request $request): UserResource
    {
        return new UserResource(
            $this->profileService->deleteAvatar($request->user('api'))
        );
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $this->profileService->updatePassword(
            $request->user('api'),
            $request->validated('password')
        );

        return response()->json([
            'message' => 'Password updated successfully.',
        ]);
    }

    public function updateSettings(UpdateSettingsRequest $request): JsonResponse
    {
        return (new UserSettingResource(
            $this->profileService->updateSettings(
                $request->user('api'),
                $request->validated()
            )
        ))->response()->setStatusCode(200);
    }
}
