<?php

namespace Shazzoo\ContentCatalogApi\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Shazzoo\ContentCatalogApi\Models\ContentCatalogApiKey;
use Shazzoo\ContentCatalogApi\Models\ContentCatalogApiSettings;

final class ContentCatalogApiGuard
{
    public function authorize(Request $request): ContentCatalogApiKey
    {
        $key = 'content-catalog-api:'.$request->ip();

        abort_if(RateLimiter::tooManyAttempts($key, 60), 429);
        RateLimiter::hit($key, 60);

        abort_unless(ContentCatalogApiSettings::current()->isAvailable(), 404);

        $apiKey = ContentCatalogApiKey::findByPlainKey($request->bearerToken());

        abort_if($apiKey === null, 401);

        $apiKey->forceFill(['last_used_at' => now()])->save();

        $request->attributes->set('content_catalog_api_key', $apiKey);

        return $apiKey;
    }
}
