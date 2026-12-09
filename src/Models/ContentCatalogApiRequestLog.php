<?php

namespace Shazzoo\ContentCatalogApi\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ContentCatalogApiRequestLog extends Model
{
    public const CREATED_AT = null;

    public const UPDATED_AT = null;

    /**
     * The action at the end of every logged operation, such as the "create"
     * of "content-catalog.page.create".
     *
     * @var list<string>
     */
    public const ACTIONS = ['read', 'create', 'replace', 'update'];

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
     * The action of an operation: its last segment.
     */
    public static function action(string $operation): string
    {
        return str($operation)->afterLast('.')->toString();
    }

    /**
     * The short label of an action, or the action itself when it has none.
     */
    public static function actionLabel(string $action): string
    {
        $key = "content-catalog-api::messages.operations.{$action}";

        return trans()->has($key) ? __($key) : $action;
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
