<?php

namespace App\Service;

use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileService
{

    public function getProfile(User $user): User
    {
        $settings = $user->settings()->firstOrCreate([]);

        if ($settings->wasRecentlyCreated) {
            $settings->refresh();
        }

        $user->setRelation('settings', $settings);

        return $user;
    }

    public function updateProfile(User $user, array $data): User
    {
        $user->fill($data);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return $this->getProfile($user);
    }

    public function updateAvatar(User $user, UploadedFile $file): User
    {
        $oldPath = $user->avatar_path;
        $newPath = $file->store("avatars/{$user->id}", 'public');

        $user->update(['avatar_path' => $newPath]);

        if ($oldPath && $oldPath !== $newPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return $this->getProfile($user);
    }

    public function deleteAvatar(User $user): User
    {
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->update(['avatar_path' => null]);
        }

        return $this->getProfile($user);
    }

    public function updatePassword(User $user, string $newPassword): void
    {
        $user->update([
            'password' => Hash::make($newPassword),
        ]);
    }

    public function updateSettings(User $user, array $data): UserSetting
    {
        $settings = $user->settings()->firstOrCreate([]);

        if (isset($data['currency_code'])) {
            $data['currency_code'] = strtoupper($data['currency_code']);
        }

        $settings->update($data);

        return $settings->refresh();
    }
}
