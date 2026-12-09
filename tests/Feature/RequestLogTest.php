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
use Shazzoo\ContentCatalogApi\Models\ContentCatalogApiRequestLog;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->artisan('migrate', ['--path' => dirname(__DIR__, 2).'/database/migrations', '--realpath' => true]);
    $this->app->register(ContentCatalogApiServiceProvider::class, force: true);

    $this->ada = config('auth.providers.users.model')::factory()->create(['is_admin' => true, 'name' => 'Ada']);
    $this->bob = config('auth.providers.users.model')::factory()->create(['is_admin' => true, 'name' => 'Bob']);

    $this->actingAs($this->ada);
});

function requestLog(Model $user, string $operation, string $requestedAt): ContentCatalogApiRequestLog
{
    return ContentCatalogApiRequestLog::query()->create([
        'operation' => $operation,
        'user_id' => $user->getKey(),
        'ip_address' => '127.0.0.1',
        'request_path' => 'api/content-catalog/pages',
        'requested_at' => $requestedAt,
    ]);
}

it('shows only the action of an operation as its label', function (): void {
    $log = requestLog($this->ada, 'content-catalog.resource.update', '2026-12-01 10:00:00');

    foreach (ContentCatalogApiRequestLog::ACTIONS as $action) {
        expect(ContentCatalogApiRequestLog::actionLabel($action))->not->toBe($action);
    }

    Livewire::test(ContentCatalogApiSettingsPage::class)
        ->assertTableColumnFormattedStateSet('operation', __('content-catalog-api::messages.operations.update'), $log);
});

it('falls back to the raw action when it has no label', function (): void {
    expect(ContentCatalogApiRequestLog::actionLabel('archive'))->toBe('archive');
});

it('filters the request log by date, action and user', function (): void {
    $early = requestLog($this->ada, 'content-catalog.read', '2026-11-01 09:00:00');
    $created = requestLog($this->ada, 'content-catalog.page.create', '2026-12-01 10:00:00');
    $byBob = requestLog($this->bob, 'content-catalog.page.update', '2026-12-05 23:30:00');
    $uploaded = requestLog($this->ada, 'content-catalog.media.create', '2026-12-06 08:00:00');

    Livewire::test(ContentCatalogApiSettingsPage::class)
        ->assertCanSeeTableRecords([$early, $created, $byBob, $uploaded])
        ->filterTable('requested_at', ['from' => '2026-12-01', 'until' => '2026-12-05'])
        ->assertCanSeeTableRecords([$created, $byBob])
        ->assertCanNotSeeTableRecords([$early, $uploaded])
        ->removeTableFilters()
        ->filterTable('action', ['create'])
        ->assertCanSeeTableRecords([$created, $uploaded])
        ->assertCanNotSeeTableRecords([$early, $byBob])
        ->removeTableFilters()
        ->filterTable('action', ['read', 'update'])
        ->assertCanSeeTableRecords([$early, $byBob])
        ->assertCanNotSeeTableRecords([$created, $uploaded])
        ->removeTableFilters()
        ->filterTable('user', $this->bob->getKey())
        ->assertCanSeeTableRecords([$byBob])
        ->assertCanNotSeeTableRecords([$early, $created]);
});
