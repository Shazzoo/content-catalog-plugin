<?php

namespace Shazzoo\ContentCatalogApi\Filament\Pages;

use Filament\Actions\Action;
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
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use Shazzoo\ContentCatalogApi\Models\ContentCatalogApiRequestLog;
use Shazzoo\ContentCatalogApi\Models\ContentCatalogApiSettings;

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
        $this->fillForm(ContentCatalogApiSettings::current());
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
        $settings = ContentCatalogApiSettings::current();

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
                                    ->content(fn (): ?HtmlString => $this->countdown(ContentCatalogApiSettings::current()))
                                    ->visible(function (): bool {
                                        $settings = ContentCatalogApiSettings::current();

                                        return $settings->enabled && $settings->expires_at !== null;
                                    }),
                            ]),
                        Section::make(__('content-catalog-api::messages.key.heading'))
                            ->description(__('content-catalog-api::messages.key.description'))
                            ->schema([
                                Placeholder::make('current_key')
                                    ->label(__('content-catalog-api::messages.key.current'))
                                    ->content($settings->api_key_last_four
                                        ? __('content-catalog-api::messages.key.ends_in', ['digits' => $settings->api_key_last_four])
                                        : __('content-catalog-api::messages.key.none')),
                                Placeholder::make('last_rotated_at')
                                    ->label(__('content-catalog-api::messages.key.last_rotated'))
                                    ->content($settings->last_rotated_at?->isoFormat('LLLL') ?? __('content-catalog-api::messages.key.never')),
                            ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $settings = ContentCatalogApiSettings::current();
        $wasEnabled = $settings->enabled;

        $settings->disable_after_enabled = (bool) $data['turn_off_after'];
        $settings->disable_after_hours = $settings->disable_after_enabled
            ? (int) $data['turn_off_after_hours']
            : null;

        if (! $data['enabled']) {
            $settings->disable();
        } elseif (! $wasEnabled) {
            $settings->enable();
        }

        $settings->save();

        $this->fillForm($settings);

        Notification::make()
            ->title(__('content-catalog-api::messages.notifications.saved'))
            ->success()
            ->send();
    }

    public function rotateApiKey(): void
    {
        $this->newApiKey = ContentCatalogApiSettings::current()->rotateApiKey();

        Notification::make()
            ->title(__('content-catalog-api::messages.notifications.rotated'))
            ->body(__('content-catalog-api::messages.notifications.rotated_body'))
            ->warning()
            ->persistent()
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
            ->query(ContentCatalogApiRequestLog::query())
            ->defaultSort('requested_at', 'desc')
            ->columns([
                TextColumn::make('requested_at')->label(__('content-catalog-api::messages.logs.used_at'))->dateTime()->sortable(),
                TextColumn::make('purpose')->label(__('content-catalog-api::messages.logs.purpose'))->placeholder('—')->searchable(),
                TextColumn::make('operation')->label(__('content-catalog-api::messages.logs.operation'))->badge(),
                TextColumn::make('api_key_last_four')->label(__('content-catalog-api::messages.logs.api_key'))->prefix('…')->placeholder('—'),
                TextColumn::make('ip_address')->label(__('content-catalog-api::messages.logs.ip_address'))->searchable(),
                TextColumn::make('user_agent')
                    ->label(__('content-catalog-api::messages.logs.user_agent'))
                    ->limit(60)
                    ->tooltip(fn (ContentCatalogApiRequestLog $record): ?string => $record->user_agent),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rotateApiKey')
                ->label(__('content-catalog-api::messages.actions.rotate'))
                ->icon('heroicon-o-arrow-path')
                ->requiresConfirmation()
                ->modalDescription(__('content-catalog-api::messages.actions.rotate_confirmation'))
                ->action('rotateApiKey'),
            Action::make('save')
                ->label(__('content-catalog-api::messages.actions.save'))
                ->action('save')
                ->keyBindings(['command+s', 'ctrl+s']),
        ];
    }

    private function countdown(ContentCatalogApiSettings $settings): ?HtmlString
    {
        if ($settings->expires_at === null) {
            return null;
        }

        $endsAt = Js::from($settings->expires_at->getTimestampMs());
        $expired = Js::from(__('content-catalog-api::messages.access.turned_off'));
        $until = e(__('content-catalog-api::messages.access.until', ['time' => $settings->expires_at->isoFormat('LLLL')]));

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
            ><span x-text="remaining" style="font-variant-numeric: tabular-nums; font-weight: 600"></span> <span style="opacity: 0.7">{$until}</span></span>
            HTML);
    }

    private function fillForm(ContentCatalogApiSettings $settings): void
    {
        $this->form->fill([
            'enabled' => $settings->enabled,
            'turn_off_after' => $settings->disable_after_enabled,
            'turn_off_after_hours' => $settings->disable_after_hours,
        ]);
    }
}
