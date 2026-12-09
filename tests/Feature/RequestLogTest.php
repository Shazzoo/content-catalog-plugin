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

it('shows a readable label for every logged operation', function (): void {
    $log = requestLog($this->ada, 'content-catalog.page.create', '2026-12-01 10:00:00');

    foreach (ContentCatalogApiRequestLog::OPERATIONS as $operation) {
        expect(ContentCatalogApiRequestLog::operationLabel($operation))->not->toBe($operation);
    }

    Livewire::test(ContentCatalogApiSettingsPage::class)
        ->assertTableColumnFormattedStateSet('operation', __('content-catalog-api::messages.operations.page_create'), $log);
});

it('falls back to the raw operation when it has no label', function (): void {
    expect(ContentCatalogApiRequestLog::operationLabel('content-catalog.something.new'))->toBe('content-catalog.something.new');
});

it('filters the request log by date, operation and user', function (): void {
    $early = requestLog($this->ada, 'content-catalog.read', '2026-11-01 09:00:00');
    $created = requestLog($this->ada, 'content-catalog.page.create', '2026-12-01 10:00:00');
    $byBob = requestLog($this->bob, 'content-catalog.page.update', '2026-12-05 23:30:00');

    Livewire::test(ContentCatalogApiSettingsPage::class)
        ->assertCanSeeTableRecords([$early, $created, $byBob])
        ->filterTable('requested_at', ['from' => '2026-12-01', 'until' => '2026-12-05'])
        ->assertCanSeeTableRecords([$created, $byBob])
        ->assertCanNotSeeTableRecords([$early])
        ->removeTableFilters()
        ->filterTable('operation', ['content-catalog.page.create', 'content-catalog.page.update'])
        ->assertCanSeeTableRecords([$created, $byBob])
        ->assertCanNotSeeTableRecords([$early])
        ->removeTableFilters()
        ->filterTable('user', $this->bob->getKey())
        ->assertCanSeeTableRecords([$byBob])
        ->assertCanNotSeeTableRecords([$early, $created]);
});
