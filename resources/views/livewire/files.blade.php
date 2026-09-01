<div
    class="flex flex-col h-full min-h-0"
    x-on:trash-confirm.window="$flux.modal('trash-file').show()"
    x-on:trash-done.window="$flux.modal('trash-file').close()"
>

    <header class="shrink-0 px-4 py-3 sm:px-6 sm:py-0 sm:h-16 flex flex-wrap items-center gap-3 sm:gap-4.5 bg-white border-b border-line">
        <flux:sidebar.toggle class="lg:hidden -ml-1.5" icon="bars-2" />

        <div class="flex flex-col gap-px min-w-0 sm:min-w-32.5">
            <div class="font-semibold tracking-[-0.022em]">Arquivos</div>
            {{-- no mobile a contagem já aparece logo abaixo, no corpo --}}
            <div class="max-sm:hidden text-[11.5px] text-subtle">
                {{ number_format($totalFiles, 0, ',', '.') }} {{ $totalFiles === 1 ? 'arquivo' : 'arquivos' }} em {{ count($accounts) }} {{ count($accounts) === 1 ? 'conta' : 'contas' }}
            </div>
        </div>

        <div class="order-last w-full sm:order-none sm:w-auto sm:flex-1 sm:max-w-100 sm:ml-auto">
            <flux:input
                size="sm"
                icon="magnifying-glass"
                placeholder="Buscar em todas as contas…"
                wire:model.live.debounce.300ms="search"
            />
        </div>

        <div class="ml-auto sm:ml-0 flex items-center gap-0.5 p-0.75 rounded-[10px] bg-hover">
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

            @if ($files && $view === 'grade')
                <section class="grid grid-cols-2 sm:grid-cols-[repeat(auto-fill,minmax(196px,1fr))] gap-3.5">
                    @foreach ($files as $file)
                        <div
                            wire:key="card-{{ $file['id'] }}"
                            class="relative flex flex-col gap-2.25 p-2.5 bg-white border border-line rounded-[14px] transition-colors hover:border-brand"
                        >
                            <a href="{{ $file['link'] }}" target="_blank" class="flex flex-col gap-2.25 min-w-0">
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
                            </a>

                            <div class="flex items-center justify-between gap-2">
                                <span class="flex items-center gap-1.5 min-w-0">
                                    <span class="size-1.75 shrink-0 rounded-sm" style="background: {{ $file['color'] }}"></span>
                                    <span class="truncate text-[11.5px] text-muted">{{ str_replace('@gmail.com', '', $file['email']) }}</span>
                                </span>
                                <span class="font-mono text-[11.5px] text-muted">{{ $file['size'] }}</span>
                            </div>

                            <div class="absolute top-4 right-4">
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
                    <div wire:key="{{ $file['id'] }}" class="grid grid-cols-[1fr_88px_40px] sm:grid-cols-[1fr_200px_96px_120px_40px] gap-3 px-4 sm:px-4.5 py-3 items-center border-b border-divider last:border-b-0 transition-colors hover:bg-hover">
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

                        <div class="flex justify-end">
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

    <flux:modal name="trash-file" variant="bare" class="w-105 max-w-[calc(100vw-4rem)]">
        <div class="flex flex-col bg-white rounded-[18px] overflow-hidden shadow-[0_24px_60px_oklch(0.2_0.02_262/0.3)]">
            <div class="flex flex-col gap-1.5 px-6 pt-5.25 pb-4.5">
                <div class="text-[17px] font-semibold tracking-[-0.024em]">Mover para a lixeira?</div>
                <div class="text-[12.5px] text-muted leading-relaxed">
                    <span class="font-medium text-ink-soft">{{ $pendingTrash['name'] ?? 'O arquivo' }}</span>
                    sai da listagem e vai para a lixeira do Google Drive, onde pode ser restaurado por 30 dias.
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
