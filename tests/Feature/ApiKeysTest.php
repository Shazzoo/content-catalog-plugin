<?php

/*
 * Draait binnen een Content Studio Core-site met deze plugin in vendor:
 * vendor/bin/pest vendor/shazzoo/content-catalog-plugin/tests
 */

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Shazzoo\ContentCatalogApi\ContentCatalogApiServiceProvider;
use Shazzoo\ContentCatalogApi\Filament\Pages\ContentCatalogApiSettingsPage;
use Shazzoo\ContentCatalogApi\Models\ContentCatalogApiKey;
use Shazzoo\ContentCatalogApi\Models\ContentCatalogApiRequestLog;
use Shazzoo\ContentCatalogApi\Models\ContentCatalogApiSettings;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->artisan('migrate', ['--path' => dirname(__DIR__, 2).'/database/migrations', '--realpath' => true]);
    $this->app->register(ContentCatalogApiServiceProvider::class, force: true);

    ContentCatalogApiSettings::current()->forceFill(['enabled' => true])->save();
});

function contentCatalogAdmin(): Model
{
    return config('auth.providers.users.model')::factory()->create(['is_admin' => true]);
}

it('accepts the key of every admin and logs whose key it was', function (): void {
    $ada = contentCatalogAdmin();
    $bob = contentCatalogAdmin();
    $adaKey = ContentCatalogApiKey::issueFor($ada);
    $bobKey = ContentCatalogApiKey::issueFor($bob);

    $this->withToken($adaKey)->getJson('/api/content-catalog/templates?purpose=ada')->assertOk();
    $this->withToken($bobKey)->getJson('/api/content-catalog/templates?purpose=bob')->assertOk();

    $logs = ContentCatalogApiRequestLog::query()->get()->keyBy('purpose');

    expect($logs['ada'])
        ->user_id->toBe($ada->getKey())
        ->api_key_last_four->toBe(substr($adaKey, -4))
        ->and($logs['bob'])
        ->user_id->toBe($bob->getKey())
        ->api_key_last_four->toBe(substr($bobKey, -4))
        ->and(ContentCatalogApiKey::findFor($ada)->last_used_at)->not->toBeNull();
});

it('rejects a revoked key and keeps the keys of other admins working', function (): void {
    $ada = contentCatalogAdmin();
    $bob = contentCatalogAdmin();
    $adaKey = ContentCatalogApiKey::issueFor($ada);
    $bobKey = ContentCatalogApiKey::issueFor($bob);

    ContentCatalogApiKey::revokeFor($ada);

    $this->withToken($adaKey)->getJson('/api/content-catalog/templates')->assertUnauthorized();
    $this->withToken($bobKey)->getJson('/api/content-catalog/templates')->assertOk();
});

it('rejects the previous key after rotating', function (): void {
    $ada = contentCatalogAdmin();
    $oldKey = ContentCatalogApiKey::issueFor($ada);
    $newKey = ContentCatalogApiKey::issueFor($ada);

    $this->withToken($oldKey)->getJson('/api/content-catalog/templates')->assertUnauthorized();
    $this->withToken($newKey)->getJson('/api/content-catalog/templates')->assertOk();
});

it('rejects the key of a user who is no longer admin', function (): void {
    $ada = contentCatalogAdmin();
    $key = ContentCatalogApiKey::issueFor($ada);

    $ada->forceFill(['is_admin' => false])->save();

    $this->withToken($key)->getJson('/api/content-catalog/templates')->assertUnauthorized();
});

it('lets an admin manage only their own key on the settings page', function (): void {
    $ada = contentCatalogAdmin();
    $bob = contentCatalogAdmin();
    $bobKey = ContentCatalogApiKey::issueFor($bob);

    $this->actingAs($ada);

    Livewire::test(ContentCatalogApiSettingsPage::class)
        ->assertSee(__('content-catalog-api::messages.key.none'))
        ->assertDontSee(substr($bobKey, -4))
        ->call('rotateApiKey')
        ->call('revokeApiKey');

    expect(ContentCatalogApiKey::findFor($ada))->toBeNull()
        ->and(ContentCatalogApiKey::findFor($bob)->last_four)->toBe(substr($bobKey, -4));
});

it('turns the API off after 24 hours by default', function (): void {
    ContentCatalogApiSettings::query()->delete();

    $settings = ContentCatalogApiSettings::current();

    expect($settings->disable_after_enabled)->toBeTrue()
        ->and($settings->disable_after_hours)->toBe(24);

    $this->freezeSecond();
    $settings->enable();

    expect($settings->expires_at->equalTo(now()->addHours(24)))->toBeTrue();

    $this->actingAs(contentCatalogAdmin());

    Livewire::test(ContentCatalogApiSettingsPage::class)
        ->assertSet('data.turn_off_after', true)
        ->assertSet('data.turn_off_after_hours', 24);
});
