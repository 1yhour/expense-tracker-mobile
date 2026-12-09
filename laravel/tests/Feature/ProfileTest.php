<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_profile_endpoints(): void
    {
        $this->getJson('/api/profile')->assertUnauthorized();
        $this->patchJson('/api/profile', ['name' => 'Nope'])->assertUnauthorized();
        $this->postJson('/api/profile/avatar')->assertUnauthorized();
        $this->deleteJson('/api/profile/avatar')->assertUnauthorized();
        $this->putJson('/api/profile/password')->assertUnauthorized();
        $this->patchJson('/api/profile/settings')->assertUnauthorized();
    }

    public function test_register_creates_default_user_settings(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated();

        $user = User::where('email', 'jane@example.com')->firstOrFail();

        $this->assertDatabaseHas('user_settings', [
            'user_id' => $user->id,
            'currency_code' => 'USD',
            'notifications_enabled' => true,
            'budget_alert_enabled' => true,
        ]);
    }

    public function test_show_profile_returns_user_and_creates_default_settings_if_missing(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'api')->getJson('/api/profile');

        $response->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', $user->name)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.avatar_url', null)
            ->assertJsonPath('data.settings.currency_code', 'USD')
            ->assertJsonPath('data.settings.notifications_enabled', true)
            ->assertJsonPath('data.settings.budget_alert_enabled', true);

        $this->assertDatabaseHas('user_settings', [
            'user_id' => $user->id,
            'currency_code' => 'USD',
        ]);
    }

    public function test_update_profile_updates_name_and_email_and_enforces_uniqueness(): void
    {
        $otherUser = User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
            'email_verified_at' => now(),
        ]);

        // Rejects another user's email
        $this->actingAs($user, 'api')
            ->patchJson('/api/profile', ['email' => $otherUser->email])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        // Allows keeping own email without resetting verification
        $this->actingAs($user, 'api')
            ->patchJson('/api/profile', [
                'name' => 'Same Email Name',
                'email' => 'old@example.com',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Same Email Name');

        $this->assertNotNull($user->fresh()->email_verified_at);

        // Changing email updates it and resets email_verified_at
        $this->actingAs($user, 'api')
            ->patchJson('/api/profile', [
                'name' => 'New Name',
                'email' => 'new@example.com',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.email', 'new@example.com')
            ->assertJsonPath('data.email_verified_at', null);
    }

    public function test_upload_replace_and_delete_avatar(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        // Upload first avatar
        $firstResponse = $this->actingAs($user, 'api')->post('/api/profile/avatar', [
            'avatar' => UploadedFile::fake()->image('first.jpg', 200, 200),
        ]);

        $firstResponse->assertOk();
        $firstPath = $user->fresh()->avatar_path;
        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);

        // Replace with second avatar; first should be deleted
        $secondResponse = $this->actingAs($user, 'api')->post('/api/profile/avatar', [
            'avatar' => UploadedFile::fake()->image('second.png', 200, 200),
        ]);

        $secondResponse->assertOk();
        $secondPath = $user->fresh()->avatar_path;
        $this->assertNotNull($secondPath);
        $this->assertNotEquals($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // Delete avatar
        $deleteResponse = $this->actingAs($user, 'api')->deleteJson('/api/profile/avatar');

        $deleteResponse->assertOk()
            ->assertJsonPath('data.avatar_url', null);

        $this->assertNull($user->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($secondPath);
    }

    public function test_update_password_validates_current_password_and_allows_new_login(): void
    {
        $user = User::factory()->create([
            'email' => 'pw@example.com',
            'password' => Hash::make('oldpassword'),
        ]);

        // Wrong current password
        $this->actingAs($user, 'api')
            ->putJson('/api/profile/password', [
                'current_password' => 'wrongpassword',
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);

        // Valid password change
        $this->actingAs($user, 'api')
            ->putJson('/api/profile/password', [
                'current_password' => 'oldpassword',
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ])
            ->assertOk();

        // Can log in with new password
        $this->postJson('/api/auth/login', [
            'email' => 'pw@example.com',
            'password' => 'newpassword123',
        ])->assertOk()->assertJsonStructure(['access_token']);
    }

    public function test_update_settings_normalizes_currency_and_validates_input(): void
    {
        $user = User::factory()->create();

        // Invalid currency code
        $this->actingAs($user, 'api')
            ->patchJson('/api/profile/settings', [
                'currency_code' => 'US1',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['currency_code']);

        // Valid update
        $response = $this->actingAs($user, 'api')
            ->patchJson('/api/profile/settings', [
                'currency_code' => 'khr',
                'notifications_enabled' => false,
                'budget_alert_enabled' => false,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.currency_code', 'KHR')
            ->assertJsonPath('data.notifications_enabled', false)
            ->assertJsonPath('data.budget_alert_enabled', false);

        $this->assertDatabaseHas('user_settings', [
            'user_id' => $user->id,
            'currency_code' => 'KHR',
            'notifications_enabled' => false,
            'budget_alert_enabled' => false,
        ]);
    }
}
