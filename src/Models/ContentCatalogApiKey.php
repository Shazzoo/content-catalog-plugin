<?php

namespace Shazzoo\ContentCatalogApi\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * API access of one admin: their key, whether the API is on for them and
 * when it turns itself off. Only a sha256 hash of the key is stored.
 */
final class ContentCatalogApiKey extends Model
{
    protected $table = 'content_catalog_api_keys';

    protected $fillable = [
        'disable_after_enabled',
        'disable_after_hours',
        'enabled',
        'expires_at',
        'user_id',
    ];

    protected $hidden = [
        'key_hash',
    ];

    protected $attributes = [
        'disable_after_enabled' => true,
        'disable_after_hours' => 24,
        'enabled' => false,
    ];

    protected function casts(): array
    {
        return [
            'disable_after_enabled' => 'boolean',
            'disable_after_hours' => 'integer',
            'enabled' => 'boolean',
            'expires_at' => 'datetime',
            'key_created_at' => 'datetime',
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
     * The access row of the user; a new, unsaved one when they have none yet.
     */
    public static function forUser(Model $user): self
    {
        return self::query()->firstOrNew(['user_id' => $user->getKey()]);
    }

    /**
     * Creates a key for the user, replacing the one they had, and returns
     * the plain key. It is not stored and cannot be shown again.
     */
    public static function issueFor(Model $user): string
    {
        return self::forUser($user)->issueKey();
    }

    public static function revokeFor(Model $user): void
    {
        self::forUser($user)->revokeKey();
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

    /**
     * Switches the API off for every admin whose timer ran out, so their
     * switch on the settings page shows it as off.
     */
    public static function turnOffExpired(): void
    {
        self::query()
            ->where('enabled', true)
            ->where('expires_at', '<=', now())
            ->update(['enabled' => false]);
    }

    /**
     * Whether the API is on for at least one admin. While it is off for
     * everyone, the API answers 404 to every request.
     */
    public static function anyEnabled(): bool
    {
        self::turnOffExpired();

        return self::query()
            ->where('enabled', true)
            ->whereNotNull('key_hash')
            ->exists();
    }

    public function issueKey(): string
    {
        $key = 'cca_'.Str::random(64);

        $this->forceFill([
            'key_hash' => hash('sha256', $key),
            'last_four' => substr($key, -4),
            'key_created_at' => now(),
            'last_used_at' => null,
        ])->save();

        return $key;
    }

    public function revokeKey(): void
    {
        if (! $this->exists) {
            return;
        }

        $this->forceFill([
            'key_hash' => null,
            'last_four' => null,
            'key_created_at' => null,
            'last_used_at' => null,
        ])->save();
    }

    public function hasKey(): bool
    {
        return filled($this->key_hash);
    }

    public function isAvailable(): bool
    {
        if (! $this->enabled) {
            return false;
        }

        if ($this->expires_at?->isPast()) {
            $this->forceFill(['enabled' => false])->save();

            return false;
        }

        return true;
    }

    public function enable(): void
    {
        $this->enabled = true;
        $this->expires_at = $this->disable_after_enabled && $this->disable_after_hours
            ? now()->addHours($this->disable_after_hours)
            : null;
    }

    public function disable(): void
    {
        $this->enabled = false;
        $this->expires_at = null;
    }
}
