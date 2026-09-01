<div
    class="flex flex-col h-full min-h-0"
    x-on:trash-confirm.window="$flux.modal('trash-file').show()"
    x-on:trash-done.window="$flux.modal('trash-file').close()"
    x-on:preview-open.window="$flux.modal('preview-file').show()"
>

    <header class="shrink-0 px-4 py-3 sm:px-6 sm:py-0 sm:h-16 flex flex-wrap items-center gap-3 sm:gap-4.5 bg-white border-b border-line">
        <flux:sidebar.toggle class="lg:hidden -ml-1.5" icon="bars-2" />

        <div class="flex flex-col gap-px min-w-0 sm:min-w-32.5">
            <div class="font-semibold tracking-[-0.022em]">Arquivos</div>
            {{-- no mobile a contagem já aparece logo abaixo, no corpo --}}
            <div @class(['max-sm:hidden text-[11.5px] text-subtle', 'hidden' => ! count($accounts)])>
                {{ number_format($totalFiles, 0, ',', '.') }} {{ $totalFiles === 1 ? 'arquivo' : 'arquivos' }} em {{ count($accounts) }} {{ count($accounts) === 1 ? 'conta' : 'contas' }}
            </div>
        </div>

        <div @class(['order-last w-full sm:order-none sm:w-auto sm:flex-1 sm:max-w-100 sm:ml-auto', 'hidden' => ! count($accounts)])>
            <flux:input
                size="sm"
                icon="magnifying-glass"
                placeholder="Buscar em todas as contas…"
                wire:model.live.debounce.300ms="search"
            />
        </div>

        <div @class(['ml-auto sm:ml-0 flex items-center gap-0.5 p-0.75 rounded-[10px] bg-hover', 'hidden' => ! count($accounts)])>
            @foreach (['lista' => 'Lista', 'grade' => 'Grade'] as $mode => $label)
                <button
                    type="button"
                    wire:click="$set('view', '{{ $mode }}')"
                    @class([
                        'h-7 px-2.75 rounded-lg text-xs font-medium cursor-pointer transition-colors',
                        'bg-white text-ink shadow-xs' => $view === $mode,
                        'text-subtle hover:text-ink' => $view !== $mode,
                    ])
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </header>

    @php
        $openable = fn ($file) => new Illuminate\View\ComponentAttributeBag([
            'x-data' => '{ clickTimer: null }',
            'x-on:click' => 'const range = $event.shiftKey; clearTimeout(clickTimer); clickTimer = setTimeout(() => $wire.toggleSelect('.Js::from($file['id']).', '.$file['drive_id'].', range), 180)',
            'x-on:dblclick' => 'clearTimeout(clickTimer); $wire.preview('.Js::from($file['id']).')',
        ]);
    @endphp

    @if (! count($accounts))
        <x-empty-accounts />
    @else

    <div class="flex-1 overflow-y-auto">
        <div class="px-4 sm:px-6 pt-4.5 pb-8 flex flex-col gap-3.5">

            {{-- filtros por conta --}}
            <section class="flex items-center gap-2.5 flex-wrap">
                <div class="text-[13px] text-subtle">
                    {{ number_format($matchingFiles, 0, ',', '.') }} {{ $matchingFiles === 1 ? 'arquivo' : 'arquivos' }}
                    @if ($remainingFiles)
                        <span class="text-faint">· exibindo {{ count($files) }}</span>
                    @endif
                </div>

                @if ($view === 'grade')
                    @php
                        $columns = ['name' => 'Nome', 'size' => 'Tamanho', 'modified' => 'Modificado'];
                    @endphp

                    <flux:dropdown position="bottom" align="start">
                        <flux:button size="xs" variant="ghost" icon:trailing="chevron-down" class="cursor-pointer text-subtle!">
                            {{ $columns[$sort] }} {{ $direction === 'asc' ? '↑' : '↓' }}
                        </flux:button>

                        <flux:menu>
                            @foreach ($columns as $column => $label)
                                <flux:menu.item wire:click="sortBy('{{ $column }}')">{{ $label }}</flux:menu.item>
                            @endforeach
                        </flux:menu>
                    </flux:dropdown>
                @endif

                <div class="flex gap-1.5 ml-auto flex-wrap">
                    <button
                        type="button"
                        wire:click="filterBy"
                        @class([
                            'flex items-center gap-1.5 px-2.75 py-1.25 rounded-full border text-xs font-medium cursor-pointer transition-colors',
                            'border-brand bg-accent-soft text-brand' => $account === '',
                            'border-line bg-white text-ink-soft hover:bg-hover' => $account !== '',
                        ])
                    >
                        Todas as contas
                    </button>

                    @foreach ($accounts as $email => $drive)
                        <button
                            type="button"
                            wire:click="filterBy('{{ $email }}')"
                            @class([
                                'flex items-center gap-1.5 px-2.75 py-1.25 rounded-full border text-xs font-medium cursor-pointer transition-colors',
                                'border-brand bg-accent-soft text-brand' => $account === $email,
                                'border-line bg-white text-ink-soft hover:bg-hover' => $account !== $email,
                            ])
                        >
                            <span class="size-1.75 rounded-sm" style="background: {{ $drive['color'] }}"></span>
                            {{ str_replace('@gmail.com', '', $email) }}
                        </button>
                    @endforeach
                </div>
            </section>

            @if ($selected)
                <section class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl border border-brand bg-accent-soft">
                    <span class="text-[12.5px] font-medium text-brand">
                        {{ count($selected) }} {{ count($selected) === 1 ? 'selecionado' : 'selecionados' }}
                    </span>

                    <div class="ml-auto flex items-center gap-2">
                        <button type="button" wire:click="clearSelection" class="text-[12.5px] font-medium text-subtle cursor-pointer hover:text-ink">
                            Limpar
                        </button>

                        <flux:button size="xs" variant="danger" icon="trash" class="cursor-pointer" wire:click="confirmTrashSelected">
                            Excluir
                        </flux:button>
                    </div>
                </section>
            @endif

            @if ($trashError)
                <section class="px-3.5 py-2.5 rounded-xl border border-red-200 bg-red-50 text-[12.5px] text-red-700">
                    {{ $trashError }}
                </section>
            @endif

            @if ($files && $view === 'grade')
                <section class="grid grid-cols-2 sm:grid-cols-[repeat(auto-fill,minmax(196px,1fr))] gap-3.5">
                    @foreach ($files as $file)
                        <div
                            wire:key="card-{{ $file['id'] }}"
                            {{ $openable($file) }}
                            @class([
                                'relative flex flex-col gap-2.25 p-2.5 bg-white border rounded-[14px] cursor-pointer select-none transition-colors',
                                'border-brand ring-2 ring-brand/25' => isset($selected[$file['id']]),
                                'border-line hover:border-brand' => ! isset($selected[$file['id']]),
                            ])
                        >
                            <div class="flex flex-col gap-2.25 min-w-0">
                                <div
                                    class="relative h-26 overflow-hidden rounded-[10px] flex items-center justify-center border-t-[3px]"
                                    style="border-top-color: {{ $file['color'] }}; background: repeating-linear-gradient(135deg, oklch(0.968 0.004 258) 0 8px, oklch(0.948 0.004 258) 8px 16px)"
                                >
                                    <span class="px-2.25 py-1.25 rounded-[7px] bg-white border border-line font-mono text-[10px] font-bold text-ink-soft">{{ $file['ext'] }}</span>

                                    @if ($file['thumb'] ?? null)
                                        <img
                                            src="{{ str_replace('=s220', '=s440', $file['thumb']) }}"
                                            alt=""
                                            loading="lazy"
                                            referrerpolicy="no-referrer"
                                            onerror="this.remove()"
                                            class="absolute inset-0 size-full object-cover bg-white"
                                        >
                                    @endif
                                </div>

                                <div class="truncate text-[13px] font-medium">{{ $file['name'] }}</div>
                            </div>

                            <div class="flex items-center justify-between gap-2">
                                <span class="flex items-center gap-1.5 min-w-0">
                                    <span class="size-1.75 shrink-0 rounded-sm" style="background: {{ $file['color'] }}"></span>
                                    <span class="truncate text-[11.5px] text-muted">{{ str_replace('@gmail.com', '', $file['email']) }}</span>
                                </span>
                                <span class="font-mono text-[11.5px] text-muted">{{ $file['size'] }}</span>
                            </div>

                            <div class="absolute top-4 right-4" x-on:click.stop x-on:dblclick.stop>
                                <x-file-actions :file="$file" button-class="bg-white! border! border-line! shadow-xs" />
                            </div>
                        </div>
                    @endforeach
                </section>
            @elseif ($files)

            <section class="bg-white border border-line rounded-[14px] overflow-hidden">
                @php
                    $caret = fn ($column) => $sort === $column ? ($direction === 'asc' ? '↑' : '↓') : '';
                @endphp

                <div class="grid grid-cols-[1fr_88px_40px] sm:grid-cols-[1fr_200px_96px_120px_40px] gap-3 px-4 sm:px-4.5 py-2.5 border-b border-divider bg-canvas text-[10px] font-semibold uppercase tracking-[0.06em] text-subtle">
                    <button type="button" wire:click="sortBy('name')" class="flex items-center gap-1 text-left cursor-pointer hover:text-ink">
                        Nome <span class="font-mono text-[11px] text-brand">{{ $caret('name') }}</span>
                    </button>
                    <span class="max-sm:hidden">Conta de origem</span>
                    <button type="button" wire:click="sortBy('size')" class="flex items-center justify-end gap-1 cursor-pointer hover:text-ink">
                        Tamanho <span class="font-mono text-[11px] text-brand">{{ $caret('size') }}</span>
                    </button>
                    <button type="button" wire:click="sortBy('modified')" class="max-sm:hidden flex items-center gap-1 text-left cursor-pointer hover:text-ink">
                        Modificado <span class="font-mono text-[11px] text-brand">{{ $caret('modified') }}</span>
                    </button>
                    <span></span>
                </div>

                @foreach ($files as $file)
                    <div
                        wire:key="{{ $file['id'] }}"
                        {{ $openable($file) }}
                        @class([
                            'grid grid-cols-[1fr_88px_40px] sm:grid-cols-[1fr_200px_96px_120px_40px] gap-3 px-4 sm:px-4.5 py-3 items-center border-b border-divider last:border-b-0 cursor-pointer select-none transition-colors',
                            'bg-accent-soft' => isset($selected[$file['id']]),
                            'hover:bg-hover' => ! isset($selected[$file['id']]),
                        ])
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="relative size-7.5 shrink-0 rounded-lg bg-hover text-ink-soft flex items-center justify-center font-mono text-[9px] font-bold">
                                {{ $file['ext'] }}
                                <span class="sm:hidden absolute -top-0.5 -right-0.5 size-2 rounded-sm ring-2 ring-white" style="background: {{ $file['color'] }}"></span>
                            </span>
                            <span class="min-w-0 truncate text-[13.5px] font-medium">{{ $file['name'] }}</span>
                        </div>

                        <div class="max-sm:hidden flex items-center gap-2 min-w-0">
                            <span class="size-2 shrink-0 rounded-sm" style="background: {{ $file['color'] }}"></span>
                            <span class="truncate text-[12.5px] text-subtle">{{ str_replace('@gmail.com', '', $file['email']) }}</span>
                        </div>

                        <div class="text-right font-mono text-[12.5px] text-ink-soft">{{ $file['size'] }}</div>

                        <div class="max-sm:hidden text-[12.5px] text-muted">{{ $file['modified'] }}</div>

                        <div class="flex justify-end" x-on:click.stop x-on:dblclick.stop>
                            <x-file-actions :file="$file" />
                        </div>
                    </div>
                @endforeach
            </section>

            @endif

            @if (! $files)
                <div class="py-14 flex flex-col items-center gap-1.5 bg-white border border-line rounded-[14px]">
                    @if ($totalFiles)
                        <span class="text-[13.5px] font-medium">Nenhum arquivo encontrado</span>
                        <span class="text-[12.5px] text-subtle">Ajuste a busca ou o filtro de contas.</span>
                    @else
                        <span class="text-[13.5px] font-medium">Nenhum arquivo por aqui</span>
                        <span class="text-[12.5px] text-subtle">Conecte uma conta ou envie arquivos para começar.</span>
                    @endif
                </div>
            @endif

            @if ($remainingFiles)
                <button
                    type="button"
                    wire:click="loadMore"
                    wire:loading.attr="disabled"
                    class="w-full px-4.5 py-3 flex items-center justify-center gap-2 bg-white border border-line rounded-xl text-[12.5px] font-medium text-brand cursor-pointer transition-colors hover:bg-hover disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="loadMore">
                        Carregar mais ({{ number_format($remainingFiles, 0, ',', '.') }} restantes)
                    </span>
                    <span wire:loading wire:target="loadMore">Carregando…</span>
                </button>
            @endif
        </div>
    </div>

    @endif

    <flux:modal name="preview-file" variant="bare" class="w-[min(1080px,calc(100vw-3rem))]">
        @if ($previewing)
            @php
                $mime = $previewing['mime'] ?? '';
                $stream = route('files.download', [$previewing['drive_id'], $previewing['id']]).'?inline=1';
                $image = ($previewing['thumb'] ?? null) ? str_replace('=s220', '=s1600', $previewing['thumb']) : $stream;
            @endphp

            <div
                wire:key="preview-{{ $previewing['id'] }}"
                x-data="{ loaded: false }"
                class="flex flex-col h-[80vh] max-h-[calc(100vh-3rem)] bg-white rounded-[18px] overflow-hidden shadow-[0_24px_60px_oklch(0.2_0.02_262/0.3)]"
            >
                <div class="shrink-0 flex items-center gap-3 px-5 py-3.5 border-b border-divider">
                    <span class="size-7.5 shrink-0 rounded-lg bg-hover text-ink-soft flex items-center justify-center font-mono text-[9px] font-bold">
                        {{ $previewing['ext'] }}
                    </span>

                    <div class="flex flex-col min-w-0">
                        <div class="truncate text-[13.5px] font-medium">{{ $previewing['name'] }}</div>
                        <div class="text-[11.5px] text-subtle">
                            {{ $previewing['size'] }} · {{ str_replace('@gmail.com', '', $previewing['email']) }}
                        </div>
                    </div>

                    <div class="ml-auto flex items-center gap-2">
                        <flux:button size="xs" variant="ghost" icon="arrow-down-tray" class="cursor-pointer max-sm:hidden" href="{{ route('files.download', [$previewing['drive_id'], $previewing['id']]) }}">
                            Baixar
                        </flux:button>
                        <flux:button size="xs" variant="ghost" icon="arrow-top-right-on-square" class="cursor-pointer max-sm:hidden" href="{{ $previewing['link'] }}" target="_blank">
                            Abrir no Drive
                        </flux:button>
                        <flux:modal.close>
                            <flux:button size="xs" variant="ghost" square icon="x-mark" class="cursor-pointer" />
                        </flux:modal.close>
                    </div>
                </div>

                <div class="relative flex-1 min-h-0 flex items-center justify-center overflow-hidden bg-canvas">
                    @php
                        $renderable = str_starts_with($mime, 'image/')
                            || str_starts_with($mime, 'video/')
                            || str_starts_with($mime, 'audio/')
                            || $mime === 'application/pdf'
                            || str_starts_with($mime, 'text/');
                    @endphp

                    @if ($renderable)
                        <div x-show="! loaded" class="absolute inset-0 flex items-center justify-center bg-canvas">
                            <span class="size-7 rounded-full border-2 border-line border-t-brand animate-spin"></span>
                        </div>
                    @endif

                    @if (str_starts_with($mime, 'image/'))
                        <img
                            src="{{ $image }}"
                            alt="{{ $previewing['name'] }}"
                            x-on:load="loaded = true"
                            x-on:error="loaded = true"
                            x-bind:class="loaded || 'opacity-0'"
                            class="max-h-full max-w-full object-contain"
                        >
                    @elseif (str_starts_with($mime, 'video/'))
                        <video
                            src="{{ $stream }}"
                            controls
                            x-on:loadeddata="loaded = true"
                            x-on:error="loaded = true"
                            class="max-h-full max-w-full"
                        ></video>
                    @elseif (str_starts_with($mime, 'audio/'))
                        <audio src="{{ $stream }}" controls x-on:loadeddata="loaded = true" x-on:error="loaded = true" class="w-2/3"></audio>
                    @elseif ($mime === 'application/pdf' || str_starts_with($mime, 'text/'))
                        <iframe
                            src="{{ $stream }}"
                            title="{{ $previewing['name'] }}"
                            x-on:load="loaded = true"
                            class="size-full bg-white"
                        ></iframe>
                    @else
                        {{-- gdocs, zip e afins não têm stream renderável --}}
                        <div class="flex flex-col items-center gap-1.5 px-6 text-center">
                            <span class="text-[13.5px] font-medium">Sem pré-visualização para {{ $previewing['ext'] }}</span>
                            <span class="text-[12.5px] text-subtle">Baixe o arquivo ou abra no Drive.</span>
                        </div>
                    @endif
                </div>

                <div class="sm:hidden shrink-0 flex gap-2 px-5 py-3 border-t border-divider bg-canvas">
                    <flux:button size="xs" variant="ghost" icon="arrow-down-tray" class="cursor-pointer" href="{{ route('files.download', [$previewing['drive_id'], $previewing['id']]) }}">
                        Baixar
                    </flux:button>
                    <flux:button size="xs" variant="ghost" icon="arrow-top-right-on-square" class="cursor-pointer" href="{{ $previewing['link'] }}" target="_blank">
                        Abrir no Drive
                    </flux:button>
                </div>
            </div>
        @endif
    </flux:modal>

    <flux:modal name="trash-file" variant="bare" class="w-105 max-w-[calc(100vw-4rem)]">
        <div class="flex flex-col bg-white rounded-[18px] overflow-hidden shadow-[0_24px_60px_oklch(0.2_0.02_262/0.3)]">
            @php
                $trashCount = count($pendingTrash['files'] ?? []);
            @endphp

            <div class="flex flex-col gap-1.5 px-6 pt-5.25 pb-4.5">
                <div class="text-[17px] font-semibold tracking-[-0.024em]">Mover para a lixeira?</div>
                <div class="text-[12.5px] text-muted leading-relaxed">
                    <span class="font-medium text-ink-soft">{{ $pendingTrash['label'] ?? 'O arquivo' }}</span>
                    @if ($trashCount > 1)
                        saem da listagem e vão para a lixeira do Google Drive, onde podem ser restaurados por 30 dias.
                    @else
                        sai da listagem e vai para a lixeira do Google Drive, onde pode ser restaurado por 30 dias.
                    @endif
                </div>
            </div>

            <div class="flex justify-end gap-2 px-6 py-3.75 border-t border-divider bg-canvas">
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost" class="cursor-pointer">Cancelar</flux:button>
                </flux:modal.close>

                <flux:button
                    size="sm"
                    variant="danger"
                    icon="trash"
                    class="cursor-pointer"
                    wire:click="trash"
                    wire:loading.attr="disabled"
                >
                    Mover para a lixeira
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
