<x-filament-panels::page>
    @php
        $copyable = <<<'JS'
            {
                copied: false,
                async copy(text) {
                    if (window.isSecureContext && navigator.clipboard) {
                        await navigator.clipboard.writeText(text)
                    } else {
                        const field = document.createElement('textarea')
                        field.value = text
                        field.style.position = 'fixed'
                        field.style.opacity = '0'
                        document.body.appendChild(field)
                        field.select()
                        document.execCommand('copy')
                        field.remove()
                    }

                    this.copied = true
                    setTimeout(() => (this.copied = false), 2000)
                },
            }
            JS;
    @endphp

    <form wire:submit="save">
        {{ $this->form }}
    </form>

    @if ($newApiKey)
        <x-filament::section :heading="__('content-catalog-api::messages.new_key.heading')" :description="__('content-catalog-api::messages.new_key.description')">
            <div x-data="{{ $copyable }}">
                <x-filament::input.wrapper>
                    <x-filament::input type="text" readonly :value="$newApiKey" x-ref="apiKey" />

                    <x-slot name="suffix">
                        <div class="fi-input-wrp-actions">
                            <x-filament::icon-button
                                icon="heroicon-o-clipboard"
                                :label="__('content-catalog-api::messages.new_key.copy')"
                                color="gray"
                                x-show="! copied"
                                x-on:click="copy($refs.apiKey.value)"
                            />
                            <x-filament::icon-button
                                icon="heroicon-o-check"
                                :label="__('content-catalog-api::messages.actions.copied')"
                                color="success"
                                x-cloak
                                x-show="copied"
                                x-on:click="copy($refs.apiKey.value)"
                            />
                        </div>
                    </x-slot>
                </x-filament::input.wrapper>
            </div>
        </x-filament::section>
    @endif

    <div x-data="{{ $copyable }}">
        <x-filament::section
            :heading="__('content-catalog-api::messages.instructions.heading')"
            :description="__('content-catalog-api::messages.instructions.description')"
            collapsible
            collapsed
            persist-collapsed
            id="content-catalog-api-ai-instructions"
        >
            <x-slot name="afterHeader">
                <x-filament::button color="gray" size="sm" x-on:click.stop="copy($refs.instructions.value)">
                    <x-filament::icon icon="heroicon-o-clipboard" class="fi-btn-icon" x-show="! copied" />
                    <x-filament::icon icon="heroicon-o-check" class="fi-btn-icon" x-cloak x-show="copied" />
                    <span x-show="! copied">{{ __('content-catalog-api::messages.instructions.copy') }}</span>
                    <span x-cloak x-show="copied">{{ __('content-catalog-api::messages.actions.copied') }}</span>
                </x-filament::button>
            </x-slot>

            <x-filament::input.wrapper class="fi-fo-textarea-wrp">
                <textarea class="fi-fo-textarea" readonly rows="6" style="width: 100%; font-family: var(--mono-font-family, ui-monospace, monospace); font-size: 0.8125rem" x-ref="instructions">{{ $this->aiInstructions() }}</textarea>
            </x-filament::input.wrapper>
        </x-filament::section>
    </div>

    <x-filament::section
        :heading="__('content-catalog-api::messages.logs.heading')"
        :description="__('content-catalog-api::messages.logs.description')"
        collapsible
        collapsed
        persist-collapsed
        id="content-catalog-api-usage-logs"
    >
        {{ $this->table }}
    </x-filament::section>
</x-filament-panels::page>
