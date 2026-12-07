<?php

namespace Shazzoo\ContentCatalogApi\Support;

use Illuminate\Http\Request;
use Shazzoo\ContentCatalogApi\Models\ContentCatalogApiKey;
use Shazzoo\ContentCatalogApi\Models\ContentCatalogApiRequestLog;

final class ContentCatalogRequestLogger
{
    public function log(Request $request, string $operation): void
    {
        $apiKey = $request->attributes->get('content_catalog_api_key');

        if (! $apiKey instanceof ContentCatalogApiKey) {
            $apiKey = null;
        }

        $purpose = $request->input('purpose', $request->query('purpose'));

        ContentCatalogApiRequestLog::query()->create([
            'operation' => $operation,
            'purpose' => filled($purpose) ? str((string) $purpose)->limit(255)->toString() : null,
            'user_id' => $apiKey?->user_id,
            'api_key_last_four' => $apiKey?->last_four,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'request_path' => $request->path(),
            'requested_at' => now(),
        ]);
    }
}
