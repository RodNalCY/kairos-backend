<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin User
 */
class AuthUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $avatarUrl = $this->resolveAvatarUrl($request, $this->avatar_url);
        $socialLinks = is_array($this->social_links) ? $this->social_links : [];

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'is_verified' => (bool) $this->is_verified,
            'verified_at' => $this->verified_at?->toIso8601String(),
            'bio' => $this->bio,
            'avatar_url' => $avatarUrl,
            'intent' => $this->intent,
            'interests' => array_values($this->interests ?? []),
            'social_links' => [
                'instagram' => $socialLinks['instagram'] ?? null,
                'whatsapp' => $socialLinks['whatsapp'] ?? null,
            ],
            'is_profile_complete' => $this->isProfileComplete(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    private function resolveAvatarUrl(Request $request, ?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        $cleanPath = ltrim($path, '/');
        if (! Str::startsWith($cleanPath, 'storage/')) {
            $cleanPath = 'storage/'.$cleanPath;
        }

        $hostAndBase = rtrim($request->getSchemeAndHttpHost().$request->getBaseUrl(), '/');

        return $hostAndBase.'/'.$cleanPath;
    }
}
