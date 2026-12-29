<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('register creates an unverified user and returns a sanctum token', function (): void {
    $response = $this->postJson('/api/auth/register', [
        'name' => 'Valeria Rojas',
        'email' => 'VALERIA@Example.com',
        'password' => 'Secret1234!',
        'password_confirmation' => 'Secret1234!',
        'device_name' => 'pixel-9',
    ]);

    $response->assertCreated()
        ->assertJsonPath('user.name', 'Valeria Rojas')
        ->assertJsonPath('user.email', 'valeria@example.com')
        ->assertJsonPath('user.is_verified', false)
        ->assertJsonPath('user.is_profile_complete', false)
        ->assertJsonStructure([
            'message',
            'token',
            'user' => [
                'id',
                'name',
                'email',
                'is_verified',
                'verified_at',
                'bio',
                'avatar_url',
                'intent',
                'interests',
                'social_links' => ['instagram', 'whatsapp'],
                'is_profile_complete',
                'created_at',
            ],
        ]);

    $this->assertDatabaseHas('users', [
        'email' => 'valeria@example.com',
        'is_verified' => false,
    ]);
});

test('login authenticates valid credentials and rejects invalid ones', function (): void {
    User::factory()->create([
        'email' => 'mateo@kairos.app',
        'password' => 'KairosPass2026',
    ]);

    $badResponse = $this->postJson('/api/auth/login', [
        'email' => 'mateo@kairos.app',
        'password' => 'wrong-password',
    ]);

    $badResponse->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);

    $okResponse = $this->postJson('/api/auth/login', [
        'email' => 'MATEO@kairos.app',
        'password' => 'KairosPass2026',
    ]);

    $okResponse->assertOk()
        ->assertJsonPath('user.email', 'mateo@kairos.app')
        ->assertJsonStructure(['token', 'user']);
});

test('me and logout require sanctum authentication and revoke current token', function (): void {
    $this->getJson('/api/auth/me')->assertUnauthorized();

    $user = User::factory()->withCompletedProfile()->create();
    $plainToken = $user->createToken('test-device')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$plainToken)
        ->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('user.is_profile_complete', true);

    $this->withHeader('Authorization', 'Bearer '.$plainToken)
        ->postJson('/api/auth/logout')
        ->assertOk();

    expect($user->tokens()->count())->toBe(0);
});

test('profile update stores intent, deduplicated interests, bio, and private social links', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user, 'sanctum')
        ->putJson('/api/profile', [
            'name' => 'Camila Torres',
            'bio' => 'En el campus estudiando diseño.',
            'intent' => 'charlar',
            'interests' => ['Café', 'Diseño', 'café', 'Conciertos'],
            'social_links' => [
                'instagram' => '@camila.design',
                'whatsapp' => '+51999888777',
            ],
        ]);

    $response->assertOk()
        ->assertJsonPath('user.name', 'Camila Torres')
        ->assertJsonPath('user.intent', 'charlar')
        ->assertJsonPath('user.interests', ['Café', 'Diseño', 'Conciertos'])
        ->assertJsonPath('user.social_links.instagram', '@camila.design')
        ->assertJsonPath('user.social_links.whatsapp', '+51999888777')
        ->assertJsonPath('user.is_profile_complete', true);
});

test('profile update rejects unsupported intent values', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->putJson('/api/profile', [
            'intent' => 'citas_tinder',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['intent']);
});

test('uploading a new avatar stores the image, deletes old file, and resets verification status', function (): void {
    Storage::fake('public');

    $oldFile = UploadedFile::fake()->image('old.jpg', 300, 300);
    $oldPath = $oldFile->store('avatars', 'public');

    $user = User::factory()->identityVerified()->create([
        'avatar_url' => $oldPath,
    ]);

    $newFile = UploadedFile::fake()->image('selfie.png', 400, 400);

    $response = $this->actingAs($user, 'sanctum')
        ->postJson('http://10.0.2.2:8000/api/profile/avatar', [
            'avatar' => $newFile,
        ]);

    $response->assertOk()
        ->assertJsonPath('user.is_verified', false)
        ->assertJsonPath('user.verified_at', null);

    $user->refresh();

    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($user->avatar_url);
    expect($response->json('user.avatar_url'))
        ->toStartWith('http://10.0.2.2:8000/storage/avatars/');
});
