<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}
    </form>

    @if ($newApiKey)
        <x-filament::section heading="New API key" description="Copy this key now. It is stored only as a hash and cannot be recovered later.">
            <div
                x-data="{
                    copied: false,
                    async copy() {
                        const input = this.$refs.apiKey

                        if (window.isSecureContext && navigator.clipboard) {
                            await navigator.clipboard.writeText(input.value)
                        } else {
                            input.select()
                            document.execCommand('copy')
                            window.getSelection().removeAllRanges()
                        }

                        this.copied = true
                        setTimeout(() => (this.copied = false), 2000)
                    },
                }"
            >
                <x-filament::input.wrapper>
                    <x-filament::input type="text" readonly :value="$newApiKey" x-ref="apiKey" />

                    <x-slot name="suffix">
                        <div class="fi-input-wrp-actions">
                            <x-filament::icon-button
                                icon="heroicon-o-clipboard"
                                label="Copy API key"
                                color="gray"
                                x-show="! copied"
                                x-on:click="copy()"
                            />
                            <x-filament::icon-button
                                icon="heroicon-o-check"
                                label="Gekopieerd"
                                color="success"
                                x-cloak
                                x-show="copied"
                                x-on:click="copy()"
                            />
                        </div>
                    </x-slot>
                </x-filament::input.wrapper>
            </div>
        </x-filament::section>
    @endif

    <x-filament::section
        heading="API usage logs"
        description="Successful authenticated requests. Raw API keys are never stored."
        collapsible
        persist-collapsed
        id="content-catalog-api-usage-logs"
    >
        {{ $this->table }}
    </x-filament::section>
</x-filament-panels::page>
