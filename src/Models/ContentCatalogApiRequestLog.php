<?php

namespace Shazzoo\ContentCatalogApi\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ContentCatalogApiRequestLog extends Model
{
    public const CREATED_AT = null;

    public const UPDATED_AT = null;

    /**
     * Every operation the controller logs.
     *
     * @var list<string>
     */
    public const OPERATIONS = [
        'content-catalog.read',
        'content-catalog.plugins.read',
        'content-catalog.resource.read',
        'content-catalog.page.create',
        'content-catalog.page.replace',
        'content-catalog.page.update',
        'content-catalog.resource.create',
        'content-catalog.resource.replace',
        'content-catalog.resource.update',
        'content-catalog.media.create',
    ];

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

    /**
     * The readable label of an operation, or the operation itself when it has none.
     */
    public static function operationLabel(string $operation): string
    {
        $key = 'content-catalog-api::messages.operations.'.str_replace('.', '_', str($operation)->after('content-catalog.')->toString());

        return trans()->has($key) ? __($key) : $operation;
    }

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
