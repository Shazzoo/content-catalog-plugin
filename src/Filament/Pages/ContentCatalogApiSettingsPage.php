<?php

namespace Shazzoo\ContentCatalogApi\Filament\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use Shazzoo\ContentCatalogApi\Models\ContentCatalogApiKey;
use Shazzoo\ContentCatalogApi\Models\ContentCatalogApiRequestLog;

final class ContentCatalogApiSettingsPage extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static string|\UnitEnum|null $navigationGroup = 'Plugins';

    protected static ?string $navigationLabel = 'Content Catalog API';

    protected static ?string $title = 'Content Catalog API';

    protected static ?int $navigationSort = 30;

    protected string $view = 'content-catalog-api::filament.pages.settings';

    public ?array $data = [];

    public ?string $newApiKey = null;

    public function mount(): void
    {
        $this->fillForm($this->ownAccess());
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->getAttribute('is_admin');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return self::canAccess();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Grid::make(['default' => 1, 'lg' => 2])
                    ->schema([
                        Section::make(__('content-catalog-api::messages.access.heading'))
                            ->description(__('content-catalog-api::messages.access.description'))
                            ->schema([
                                Toggle::make('enabled')
                                    ->label(__('content-catalog-api::messages.access.enabled'))
                                    ->helperText(__('content-catalog-api::messages.access.enabled_hint')),
                                Grid::make(2)
                                    ->schema([
                                        Toggle::make('turn_off_after')
                                            ->label(__('content-catalog-api::messages.access.turn_off_after'))
                                            ->live()
                                            ->helperText(__('content-catalog-api::messages.access.turn_off_after_hint')),
                                        TextInput::make('turn_off_after_hours')
                                            ->hiddenLabel()
                                            ->integer()
                                            ->minValue(1)
                                            ->numeric()
                                            ->required(fn (Get $get): bool => (bool) $get('turn_off_after'))
                                            ->suffix(__('content-catalog-api::messages.access.hours'))
                                            ->visible(fn (Get $get): bool => (bool) $get('turn_off_after')),
                                    ]),
                                Placeholder::make('turns_off_at')
                                    ->label(__('content-catalog-api::messages.access.turns_off_in'))
                                    ->content(fn (): ?HtmlString => $this->countdown($this->ownAccess()))
                                    ->visible(function (): bool {
                                        $access = $this->ownAccess();

                                        return $access->enabled && $access->expires_at !== null;
                                    }),
                            ]),
                        Section::make(__('content-catalog-api::messages.key.heading'))
                            ->description(__('content-catalog-api::messages.key.description'))
                            ->schema([
                                Placeholder::make('current_key')
                                    ->label(__('content-catalog-api::messages.key.current'))
                                    ->content(fn (): string => ($apiKey = $this->ownApiKey())
                                        ? __('content-catalog-api::messages.key.ends_in', ['digits' => $apiKey->last_four])
                                        : __('content-catalog-api::messages.key.none')),
                                Placeholder::make('key_created_at')
                                    ->label(__('content-catalog-api::messages.key.created_at'))
                                    ->content(fn (): ?string => $this->ownApiKey()?->key_created_at?->isoFormat('LLLL'))
                                    ->visible(fn (): bool => $this->ownApiKey() !== null),
                                Placeholder::make('key_last_used_at')
                                    ->label(__('content-catalog-api::messages.key.last_used'))
                                    ->content(fn (): string => $this->ownApiKey()?->last_used_at?->isoFormat('LLLL') ?? __('content-catalog-api::messages.key.never'))
                                    ->visible(fn (): bool => $this->ownApiKey() !== null),
                            ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $access = $this->ownAccess();
        $wasEnabled = $access->enabled;

        $access->disable_after_enabled = (bool) $data['turn_off_after'];
        $access->disable_after_hours = $access->disable_after_enabled
            ? (int) $data['turn_off_after_hours']
            : null;

        if (! $data['enabled']) {
            $access->disable();
        } elseif (! $wasEnabled) {
            $access->enable();
        }

        $access->save();

        $this->fillForm($access);

        Notification::make()
            ->title(__('content-catalog-api::messages.notifications.saved'))
            ->success()
            ->send();
    }

    public function rotateApiKey(): void
    {
        $this->newApiKey = ContentCatalogApiKey::issueFor(auth()->user());

        Notification::make()
            ->title(__('content-catalog-api::messages.notifications.rotated'))
            ->body(__('content-catalog-api::messages.notifications.rotated_body'))
            ->warning()
            ->persistent()
            ->send();
    }

    public function revokeApiKey(): void
    {
        ContentCatalogApiKey::revokeFor(auth()->user());
        $this->newApiKey = null;

        Notification::make()
            ->title(__('content-catalog-api::messages.notifications.revoked'))
            ->success()
            ->send();
    }

    public function aiInstructions(): string
    {
        return __('content-catalog-api::messages.instructions.text', [
            'site' => config('app.name'),
            'url' => url('/'),
            'base' => url('api/content-catalog'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(ContentCatalogApiRequestLog::query()->with('user'))
            ->defaultSort('requested_at', 'desc')
            ->columns([
                TextColumn::make('requested_at')->label(__('content-catalog-api::messages.logs.used_at'))->dateTime()->sortable(),
                TextColumn::make('purpose')->label(__('content-catalog-api::messages.logs.purpose'))->placeholder('—')->searchable(),
                TextColumn::make('operation')
                    ->label(__('content-catalog-api::messages.logs.operation'))
                    ->formatStateUsing(fn (string $state): string => ContentCatalogApiRequestLog::actionLabel(ContentCatalogApiRequestLog::action($state)))
                    ->color(fn (string $state): string => match (ContentCatalogApiRequestLog::action($state)) {
                        'create' => 'success',
                        'replace' => 'warning',
                        'update' => 'info',
                        default => 'gray',
                    })
                    ->description(fn (ContentCatalogApiRequestLog $record): ?string => $record->request_path ? '/'.$record->request_path : null)
                    ->badge(),
                TextColumn::make('user.name')->label(__('content-catalog-api::messages.logs.user'))->placeholder('—'),
                TextColumn::make('api_key_last_four')->label(__('content-catalog-api::messages.logs.api_key'))->prefix('…')->placeholder('—'),
                TextColumn::make('ip_address')->label(__('content-catalog-api::messages.logs.ip_address'))->searchable(),
                TextColumn::make('user_agent')
                    ->label(__('content-catalog-api::messages.logs.user_agent'))
                    ->limit(60)
                    ->tooltip(fn (ContentCatalogApiRequestLog $record): ?string => $record->user_agent),
            ])
            ->filters([
                Filter::make('requested_at')
                    ->schema([
                        DatePicker::make('from')->label(__('content-catalog-api::messages.logs.from')),
                        DatePicker::make('until')->label(__('content-catalog-api::messages.logs.until')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('requested_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('requested_at', '<=', $date)))
                    ->indicateUsing(fn (array $data): array => array_filter([
                        'from' => filled($data['from'] ?? null) ? __('content-catalog-api::messages.logs.from').' '.Carbon::parse($data['from'])->isoFormat('LL') : null,
                        'until' => filled($data['until'] ?? null) ? __('content-catalog-api::messages.logs.until').' '.Carbon::parse($data['until'])->isoFormat('LL') : null,
                    ])),
                SelectFilter::make('action')
                    ->label(__('content-catalog-api::messages.logs.operation'))
                    ->multiple()
                    ->options(collect(ContentCatalogApiRequestLog::ACTIONS)
                        ->mapWithKeys(fn (string $action): array => [$action => ContentCatalogApiRequestLog::actionLabel($action)])
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['values'] ?? [],
                        fn (Builder $query, array $actions): Builder => $query->where(function (Builder $query) use ($actions): void {
                            foreach ($actions as $action) {
                                $query->orWhere('operation', 'like', "%.{$action}");
                            }
                        }),
                    )),
                SelectFilter::make('user')
                    ->label(__('content-catalog-api::messages.logs.user'))
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createApiKey')
                ->label(__('content-catalog-api::messages.actions.create'))
                ->icon('heroicon-o-key')
                ->visible(fn (): bool => $this->ownApiKey() === null)
                ->action('rotateApiKey'),
            Action::make('rotateApiKey')
                ->label(__('content-catalog-api::messages.actions.rotate'))
                ->icon('heroicon-o-arrow-path')
                ->requiresConfirmation()
                ->modalDescription(__('content-catalog-api::messages.actions.rotate_confirmation'))
                ->visible(fn (): bool => $this->ownApiKey() !== null)
                ->action('rotateApiKey'),
            Action::make('revokeApiKey')
                ->label(__('content-catalog-api::messages.actions.revoke'))
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription(__('content-catalog-api::messages.actions.revoke_confirmation'))
                ->visible(fn (): bool => $this->ownApiKey() !== null)
                ->action('revokeApiKey'),
            Action::make('save')
                ->label(__('content-catalog-api::messages.actions.save'))
                ->action('save')
                ->keyBindings(['command+s', 'ctrl+s']),
        ];
    }

    private function ownAccess(): ContentCatalogApiKey
    {
        $access = ContentCatalogApiKey::forUser(auth()->user());

        // Switches the API off when the timer ran out, so the form shows it.
        $access->isAvailable();

        return $access;
    }

    private function ownApiKey(): ?ContentCatalogApiKey
    {
        $access = $this->ownAccess();

        return $access->hasKey() ? $access : null;
    }

    private function countdown(ContentCatalogApiKey $access): ?HtmlString
    {
        if ($access->expires_at === null) {
            return null;
        }

        $endsAt = Js::from($access->expires_at->getTimestampMs());
        $expired = Js::from(__('content-catalog-api::messages.access.turned_off'));

        return new HtmlString(<<<HTML
            <span
                x-data="{
                    remaining: '',
                    timer: null,
                    init() {
                        this.tick()
                        this.timer = setInterval(() => this.tick(), 1000)
                    },
                    destroy() {
                        clearInterval(this.timer)
                    },
                    tick() {
                        const seconds = Math.max(0, Math.floor(({$endsAt} - Date.now()) / 1000))

                        if (seconds === 0) {
                            this.remaining = {$expired}

                            return
                        }

                        const pad = (value) => String(value).padStart(2, '0')

                        this.remaining = Math.floor(seconds / 3600) + ':' + pad(Math.floor(seconds / 60) % 60) + ':' + pad(seconds % 60)
                    },
                }"
            ><span x-text="remaining" style="font-variant-numeric: tabular-nums; font-weight: 600"></span></span>
            HTML);
    }

    private function fillForm(ContentCatalogApiKey $access): void
    {
        $this->form->fill([
            'enabled' => $access->enabled,
            'turn_off_after' => $access->disable_after_enabled,
            'turn_off_after_hours' => $access->disable_after_hours ?? 24,
        ]);
    }
}
