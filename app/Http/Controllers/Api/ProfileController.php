<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Requests\Profile\UploadAvatarRequest;
use App\Http\Resources\AuthUserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        if (array_key_exists('name', $validated)) {
            $validated['name'] = trim((string) $validated['name']);
        }

        if (array_key_exists('bio', $validated)) {
            $bio = is_string($validated['bio']) ? trim($validated['bio']) : null;
            $validated['bio'] = $bio !== '' ? $bio : null;
        }

        if (array_key_exists('interests', $validated)) {
            $interests = collect($validated['interests'] ?? [])
                ->map(fn (string $item): string => trim($item))
                ->filter(fn (string $item): bool => $item !== '')
                ->unique(fn (string $item): string => mb_strtolower($item))
                ->values()
                ->all();

            $validated['interests'] = $interests;
        }

        if (array_key_exists('social_links', $validated)) {
            $rawLinks = is_array($validated['social_links']) ? $validated['social_links'] : [];
            $existingLinks = is_array($user->social_links) ? $user->social_links : [];
            $merged = array_merge($existingLinks, $rawLinks);

            $cleanedLinks = [];
            foreach (['instagram', 'whatsapp'] as $network) {
                $val = isset($merged[$network]) && is_string($merged[$network])
                    ? trim($merged[$network])
                    : null;

                if ($val !== null && $val !== '') {
                    $cleanedLinks[$network] = $val;
                }
            }

            $validated['social_links'] = $cleanedLinks;
        }

        $user->fill($validated);
        $user->save();

        return response()->json([
            'message' => 'Perfil actualizado correctamente.',
            'user' => (new AuthUserResource($user->fresh()))->resolve($request),
        ]);
    }

    public function uploadAvatar(UploadAvatarRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $previousAvatar = $user->avatar_url;

        $storedPath = $request->file('avatar')->store('avatars', 'public');

        if (filled($previousAvatar) && ! Str::startsWith($previousAvatar, ['http://', 'https://'])) {
            Storage::disk('public')->delete($previousAvatar);
        }

        // Cambiar la foto principal exige revalidar identidad facial 1:1 (Puerta de Confianza)
        $user->forceFill([
            'avatar_url' => $storedPath,
            'is_verified' => false,
            'verified_at' => null,
        ])->save();

        return response()->json([
            'message' => 'Foto de perfil actualizada correctamente.',
            'user' => (new AuthUserResource($user->fresh()))->resolve($request),
        ]);
    }
}
