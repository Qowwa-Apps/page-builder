<x-filament-panels::page>
    {{-- Plain CSS on purpose: package views are not scanned by Filament's prebuilt Tailwind build.
         Filament colour variables are full colours (oklch), so use var(--x) directly, never rgb(var(--x)). --}}
    <style>
        .pb-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; margin-bottom: .75rem; }
        .pb-group { display: inline-flex; border-radius: .5rem; overflow: hidden; border: 1px solid color-mix(in oklab, var(--gray-950) 15%, transparent); background: #fff; }
        .dark .pb-group { background: var(--gray-900); border-color: color-mix(in oklab, #fff 15%, transparent); }
        .pb-group button { display: inline-flex; align-items: center; gap: .375rem; padding: .4rem .8rem; font-size: .875rem; font-weight: 500; color: var(--gray-700); background: transparent; cursor: pointer; }
        .dark .pb-group button { color: var(--gray-200); }
        .pb-group button + button { border-inline-start: 1px solid color-mix(in oklab, var(--gray-950) 10%, transparent); }
        .pb-group button:hover:not(:disabled):not([aria-pressed="true"]) { background: color-mix(in oklab, var(--primary-500) 10%, transparent); }
        .pb-group button[aria-pressed="true"] { background: var(--primary-600); color: #fff; }
        .pb-group button:disabled { opacity: .4; cursor: not-allowed; }
        .pb-group svg { width: 1.1rem; height: 1.1rem; }
        .pb-status { font-size: .875rem; color: var(--gray-500); }
        .pb-actions { display: flex; gap: .5rem; margin-inline-start: auto; }
        .pb-stage { display: flex; justify-content: center; padding: .75rem; border-radius: .75rem; background: var(--gray-100); }
        .dark .pb-stage { background: var(--gray-950); }
        .pb-frame { height: 78vh; max-width: 100%; border: 0; border-radius: .5rem; background: #fff; box-shadow: 0 1px 3px rgb(0 0 0 / .1); transition: width .2s; }
    </style>

    {{-- Bridge between the canvas iframe (postMessage) and this Livewire page. --}}
    <div
        x-data="{
            device: 'desktop',
            frame() { return this.$refs.frame; },
            post(msg) { this.frame()?.contentWindow?.postMessage({ pb: 1, ...msg }, location.origin); },
            busy() { return !! document.querySelector('.fi-modal-open'); },
            handle(e) {
                const m = e.data;
                if (e.origin !== location.origin || e.source !== this.frame()?.contentWindow || !m || m.pb !== 1) return;
                switch (m.type) {
                    case 'settings': $wire.mountAction('settings', { id: m.id }); break;
                    case 'add-block': $wire.mountAction('addBlock', { columnId: m.columnId, index: m.index }); break;
                    case 'add-row': $wire.addRow(m.index ?? null); break;
                    case 'add-column': $wire.addColumn(m.rowId); break;
                    case 'resize': $wire.resizeColumn(m.id, m.span, m.bp); break;
                    case 'move': $wire.moveNode(m.id, m.dir); break;
                    case 'duplicate': $wire.duplicateNode(m.id); break;
                    case 'remove': $wire.mountAction('delete', { id: m.id }); break;
                    case 'undo': if (! this.busy()) $wire.undo(); break;
                    case 'redo': if (! this.busy()) $wire.redo(); break;
                }
            },
            keys(e) {
                const t = e.target;
                if (this.busy() || t.closest?.('input, textarea, select, [contenteditable]')) return;
                const mod = e.metaKey || e.ctrlKey, k = e.key.toLowerCase();
                if (mod && k === 'z' && ! e.shiftKey) { e.preventDefault(); $wire.undo(); }
                else if (mod && ((k === 'z' && e.shiftKey) || k === 'y')) { e.preventDefault(); $wire.redo(); }
            },
        }"
        x-on:message.window="handle($event)"
        x-on:keydown.window="keys($event)"
        x-on:pb-patch.window="post({ type: 'patch', rowId: $event.detail.rowId, html: $event.detail.html, full: $event.detail.rowId ? null : $event.detail.html })"
        class="pb-editor"
    >
        <div class="pb-toolbar">
            <div class="pb-group" role="group" aria-label="{{ __('page-builder::editor.undo_and_redo') }}">
                <button type="button" wire:click="undo" @disabled(! $canUndo) title="{{ __('page-builder::editor.undo_hint') }}">
                    @svg('heroicon-m-arrow-uturn-left') {{ __('page-builder::editor.undo') }}
                </button>
                <button type="button" wire:click="redo" @disabled(! $canRedo) title="{{ __('page-builder::editor.redo_hint') }}">
                    @svg('heroicon-m-arrow-uturn-right') {{ __('page-builder::editor.redo') }}
                </button>
            </div>

            <div class="pb-group" role="group" aria-label="{{ __('page-builder::editor.preview_size') }}">
                @foreach (['desktop' => [__('page-builder::editor.desktop'), 'heroicon-m-computer-desktop'], 'tablet' => [__('page-builder::editor.tablet'), 'heroicon-m-device-tablet'], 'mobile' => [__('page-builder::editor.mobile'), 'heroicon-m-device-phone-mobile']] as $key => [$label, $icon])
                    <button type="button" x-on:click="device = '{{ $key }}'" x-bind:aria-pressed="device === '{{ $key }}'">
                        @svg($icon) {{ $label }}
                    </button>
                @endforeach
            </div>

            <span class="pb-status">@if ($dirty) {{ __('page-builder::editor.unsaved_changes') }} @else {{ __('page-builder::editor.all_changes_saved') }} @endif</span>

            <div class="pb-actions">
                <x-filament::button color="gray" wire:click="discard" :disabled="! $dirty">{{ __('page-builder::editor.discard_changes') }}</x-filament::button>
                <x-filament::button wire:click="save" :disabled="! $dirty">{{ __('page-builder::editor.save_page') }}</x-filament::button>
            </div>
        </div>

        <div class="pb-stage" wire:ignore>
            <iframe x-ref="frame" src="{{ $this->canvasUrl }}" title="{{ __('page-builder::editor.page_canvas') }}"
                x-bind:style="{ width: device === 'desktop' ? '100%' : device === 'tablet' ? '820px' : '390px' }"
                class="pb-frame"></iframe>
        </div>
    </div>
</x-filament-panels::page>
