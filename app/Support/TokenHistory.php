<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

class TokenHistory
{
    /**
     * Bangun riwayat token gabungan (aktif, kedaluwarsa, dan dicabut) milik pengguna.
     *
     * @return Collection<int, array{
     *     id: int|null,
     *     name: string,
     *     abilities: array<int, string>,
     *     created_at: Carbon|null,
     *     last_used_at: Carbon|null,
     *     expires_at: Carbon|null,
     *     status: string,
     *     revoked_at: Carbon|null
     * }>
     */
    public static function for(User $user): Collection
    {
        $activities = Activity::query()
            ->where('log_name', 'api-token')
            ->where('causer_id', $user->getKey())
            ->where('causer_type', $user->getMorphClass())
            ->whereIn('event', ['created', 'deleted'])
            ->orderBy('created_at')
            ->get();

        $created = [];
        $revoked = [];

        foreach ($activities as $activity) {
            $tokenId = $activity->properties['token_id'] ?? null;

            if ($tokenId === null) {
                continue;
            }

            $tokenId = (int) $tokenId;

            if ($activity->event === 'created') {
                $created[$tokenId] = [
                    'name' => (string) ($activity->properties['token_name'] ?? ''),
                    'abilities' => (array) ($activity->properties['abilities'] ?? []),
                    'created_at' => $activity->created_at,
                ];
            } else {
                $revoked[$tokenId] = $activity->created_at;
            }
        }

        $rows = collect();

        foreach ($user->tokens()->get() as $token) {
            $isExpired = $token->expires_at !== null && $token->expires_at->isPast();

            $rows->push([
                'id' => $token->getKey(),
                'name' => (string) $token->name,
                'abilities' => array_values((array) ($token->abilities ?? [])),
                'created_at' => $token->created_at,
                'last_used_at' => $token->last_used_at,
                'expires_at' => $token->expires_at,
                'status' => $isExpired ? 'kedaluwarsa' : 'aktif',
                'revoked_at' => null,
            ]);
        }

        foreach ($revoked as $tokenId => $revokedAt) {
            if ($user->tokens()->whereKey($tokenId)->exists()) {
                continue;
            }

            $rows->push([
                'id' => null,
                'name' => (string) ($created[$tokenId]['name'] ?? "Token #{$tokenId}"),
                'abilities' => array_values($created[$tokenId]['abilities'] ?? []),
                'created_at' => $created[$tokenId]['created_at'] ?? null,
                'last_used_at' => null,
                'expires_at' => null,
                'status' => 'dicabut',
                'revoked_at' => $revokedAt,
            ]);
        }

        return $rows
            ->sortByDesc(fn (array $row): int => $row['created_at']?->getTimestamp() ?? 0)
            ->values();
    }
}
