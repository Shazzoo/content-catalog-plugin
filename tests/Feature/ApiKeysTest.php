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
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->artisan('migrate', ['--path' => dirname(__DIR__, 2).'/database/migrations', '--realpath' => true]);
    $this->app->register(ContentCatalogApiServiceProvider::class, force: true);
});

function contentCatalogAdmin(): Model
{
    return config('auth.providers.users.model')::factory()->create(['is_admin' => true]);
}

/**
 * Gives the user a key and turns the API on for it.
 */
function enabledContentCatalogKey(Model $user): string
{
    $access = ContentCatalogApiKey::forUser($user);
    $key = $access->issueKey();
    $access->enable();
    $access->save();

    return $key;
}

it('accepts the key of every admin and logs whose key it was', function (): void {
    $ada = contentCatalogAdmin();
    $bob = contentCatalogAdmin();
    $adaKey = enabledContentCatalogKey($ada);
    $bobKey = enabledContentCatalogKey($bob);

    $this->withToken($adaKey)->getJson('/api/content-catalog/templates?purpose=ada')->assertOk();
    $this->withToken($bobKey)->getJson('/api/content-catalog/templates?purpose=bob')->assertOk();

    $logs = ContentCatalogApiRequestLog::query()->get()->keyBy('purpose');

    expect($logs['ada'])
        ->user_id->toBe($ada->getKey())
        ->api_key_last_four->toBe(substr($adaKey, -4))
        ->and($logs['bob'])
        ->user_id->toBe($bob->getKey())
        ->api_key_last_four->toBe(substr($bobKey, -4))
        ->and(ContentCatalogApiKey::forUser($ada)->last_used_at)->not->toBeNull();
});

it('rejects a revoked key and keeps the keys of other admins working', function (): void {
    $ada = contentCatalogAdmin();
    $bob = contentCatalogAdmin();
    $adaKey = enabledContentCatalogKey($ada);
    $bobKey = enabledContentCatalogKey($bob);

    ContentCatalogApiKey::revokeFor($ada);

    $this->withToken($adaKey)->getJson('/api/content-catalog/templates')->assertUnauthorized();
    $this->withToken($bobKey)->getJson('/api/content-catalog/templates')->assertOk();
});

it('rejects the previous key after rotating', function (): void {
    $ada = contentCatalogAdmin();
    $oldKey = enabledContentCatalogKey($ada);
    $newKey = ContentCatalogApiKey::issueFor($ada);

    $this->withToken($oldKey)->getJson('/api/content-catalog/templates')->assertUnauthorized();
    $this->withToken($newKey)->getJson('/api/content-catalog/templates')->assertOk();
});

it('rejects the key of a user who is no longer admin', function (): void {
    $ada = contentCatalogAdmin();
    $key = enabledContentCatalogKey($ada);
    enabledContentCatalogKey(contentCatalogAdmin());

    $ada->forceFill(['is_admin' => false])->save();

    $this->withToken($key)->getJson('/api/content-catalog/templates')->assertUnauthorized();
});

it('answers 404 to everyone while the API is off for every admin', function (): void {
    $key = ContentCatalogApiKey::issueFor(contentCatalogAdmin());

    $this->getJson('/api/content-catalog/templates')->assertNotFound();
    $this->withToken('wrong-key')->getJson('/api/content-catalog/templates')->assertNotFound();
    $this->withToken($key)->getJson('/api/content-catalog/templates')->assertNotFound();
});

it('keeps the API off for a key whose owner did not turn it on', function (): void {
    $adaKey = enabledContentCatalogKey(contentCatalogAdmin());
    $bobKey = ContentCatalogApiKey::issueFor(contentCatalogAdmin());

    $this->withToken($adaKey)->getJson('/api/content-catalog/templates')->assertOk();
    $this->withToken($bobKey)->getJson('/api/content-catalog/templates')->assertNotFound();
    $this->withToken('wrong-key')->getJson('/api/content-catalog/templates')->assertUnauthorized();
});

it('turns the API off for one admin when their own timer runs out', function (): void {
    $ada = contentCatalogAdmin();
    $adaKey = enabledContentCatalogKey($ada);

    $bob = ContentCatalogApiKey::forUser(contentCatalogAdmin());
    $bob->disable_after_enabled = false;
    $bobKey = $bob->issueKey();
    $bob->enable();
    $bob->save();

    $this->travel(25)->hours();

    $this->withToken($adaKey)->getJson('/api/content-catalog/templates')->assertNotFound();
    $this->withToken($bobKey)->getJson('/api/content-catalog/templates')->assertOk();

    expect(ContentCatalogApiKey::forUser($ada)->enabled)->toBeFalse();
});

it('switches the API off once the timer of the last admin ran out', function (): void {
    $ada = contentCatalogAdmin();
    $key = enabledContentCatalogKey($ada);

    $this->travel(25)->hours();

    $this->withToken($key)->getJson('/api/content-catalog/templates')->assertNotFound();

    expect(ContentCatalogApiKey::query()->where('user_id', $ada->getKey())->sole()->enabled)->toBeFalse();
});

it('shows the switch as off on the settings page once the timer ran out', function (): void {
    $ada = contentCatalogAdmin();
    enabledContentCatalogKey($ada);

    $this->travel(25)->hours();
    $this->actingAs($ada);

    Livewire::test(ContentCatalogApiSettingsPage::class)
        ->assertSet('data.enabled', false)
        ->assertDontSee(__('content-catalog-api::messages.access.turns_off_in'));

    expect(ContentCatalogApiKey::query()->where('user_id', $ada->getKey())->sole()->enabled)->toBeFalse();
});

it('lets an admin manage only their own key and switch on the settings page', function (): void {
    $ada = contentCatalogAdmin();
    $bob = contentCatalogAdmin();
    $bobKey = enabledContentCatalogKey($bob);

    $this->actingAs($ada);

    Livewire::test(ContentCatalogApiSettingsPage::class)
        ->assertSee(__('content-catalog-api::messages.key.none'))
        ->assertDontSee(substr($bobKey, -4))
        ->assertSet('data.enabled', false)
        ->call('rotateApiKey')
        ->set('data.enabled', true)
        ->set('data.turn_off_after_hours', 2)
        ->call('save')
        ->set('data.enabled', false)
        ->call('save')
        ->call('revokeApiKey');

    expect(ContentCatalogApiKey::forUser($ada))
        ->hasKey()->toBeFalse()
        ->enabled->toBeFalse()
        ->disable_after_hours->toBe(2)
        ->and(ContentCatalogApiKey::forUser($bob))
        ->last_four->toBe(substr($bobKey, -4))
        ->enabled->toBeTrue()
        ->disable_after_hours->toBe(24);
});

it('turns the API off after 24 hours by default', function (): void {
    $access = ContentCatalogApiKey::forUser(contentCatalogAdmin());

    expect($access->disable_after_enabled)->toBeTrue()
        ->and($access->disable_after_hours)->toBe(24);

    $this->freezeSecond();
    $access->enable();

    expect($access->expires_at->equalTo(now()->addHours(24)))->toBeTrue();

    $this->actingAs(contentCatalogAdmin());

    Livewire::test(ContentCatalogApiSettingsPage::class)
        ->assertSet('data.turn_off_after', true)
        ->assertSet('data.turn_off_after_hours', 24);
});
