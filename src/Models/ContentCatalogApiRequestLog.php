<?php

namespace Shazzoo\ContentCatalogApi\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ContentCatalogApiRequestLog extends Model
{
    public const CREATED_AT = null;

    public const UPDATED_AT = null;

    protected $table = 'content_catalog_api_request_logs';

    protected $fillable = [
        'api_key_last_four',
        'ip_address',
        'operation',
        'purpose',
        'request_path',
        'requested_at',
        'user_agent',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Model, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'));
    }
}
