<?php

namespace Shazzoo\ContentCatalogApi\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * The API key of one admin. Only a sha256 hash of the key is stored.
 */
final class ContentCatalogApiKey extends Model
{
    protected $table = 'content_catalog_api_keys';

    protected $hidden = [
        'key_hash',
    ];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Model, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'));
    }

    /**
     * Creates a key for the user, replacing the one they had, and returns
     * the plain key. It is not stored and cannot be shown again.
     */
    public static function issueFor(Model $user): string
    {
        $key = 'cca_'.Str::random(64);

        self::query()->where('user_id', $user->getKey())->delete();

        $apiKey = new self;
        $apiKey->forceFill([
            'user_id' => $user->getKey(),
            'key_hash' => hash('sha256', $key),
            'last_four' => substr($key, -4),
        ])->save();

        return $key;
    }

    public static function revokeFor(Model $user): void
    {
        self::query()->where('user_id', $user->getKey())->delete();
    }

    public static function findFor(Model $user): ?self
    {
        return self::query()->where('user_id', $user->getKey())->first();
    }

    /**
     * Finds the key of an admin by its plain value. Keys of users who are no
     * longer admin do not count.
     */
    public static function findByPlainKey(?string $key): ?self
    {
        if (blank($key)) {
            return null;
        }

        $apiKey = self::query()->with('user')->where('key_hash', hash('sha256', $key))->first();

        if (! $apiKey?->user?->getAttribute('is_admin')) {
            return null;
        }

        return $apiKey;
    }
}
