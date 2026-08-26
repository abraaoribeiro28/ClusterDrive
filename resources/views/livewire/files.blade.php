<div
    class="flex flex-col h-full min-h-0"
    x-on:trash-confirm.window="$flux.modal('trash-file').show()"
    x-on:trash-done.window="$flux.modal('trash-file').close()"
>

    <header class="shrink-0 h-16 px-6 flex items-center gap-4.5 bg-white border-b border-line">
        <div class="flex flex-col gap-px min-w-32.5">
            <div class="font-semibold tracking-[-0.022em]">Arquivos</div>
            <div class="text-[11.5px] text-subtle">
                {{ number_format($totalFiles, 0, ',', '.') }} {{ $totalFiles === 1 ? 'arquivo' : 'arquivos' }} em {{ count($accounts) }} {{ count($accounts) === 1 ? 'conta' : 'contas' }}
            </div>
        </div>

        <div class="flex-1 max-w-100 ml-auto">
            <flux:input
                size="sm"
                icon="magnifying-glass"
                placeholder="Buscar em todas as contas…"
                wire:model.live.debounce.300ms="search"
            />
        </div>
    </header>

    <div class="flex-1 overflow-y-auto">
        <div class="px-6 pt-4.5 pb-8 flex flex-col gap-3.5">

            {{-- filtros por conta --}}
            <section class="flex items-center gap-2.5 flex-wrap">
                <div class="text-[13px] text-subtle">
                    {{ number_format($matchingFiles, 0, ',', '.') }} {{ $matchingFiles === 1 ? 'arquivo' : 'arquivos' }}
                    @if ($remainingFiles)
                        <span class="text-faint">· exibindo {{ count($files) }}</span>
                    @endif
                </div>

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

            <section class="bg-white border border-line rounded-[14px] overflow-hidden">
                <div class="grid grid-cols-[1fr_200px_96px_120px_40px] gap-3 px-4.5 py-2.5 border-b border-divider bg-canvas text-[10px] font-semibold uppercase tracking-[0.06em] text-subtle">
                    <span>Nome</span>
                    <span>Conta de origem</span>
                    <span class="text-right">Tamanho</span>
                    <span>Modificado</span>
                    <span></span>
                </div>

                @forelse ($files as $file)
                    <div wire:key="{{ $file['id'] }}" class="grid grid-cols-[1fr_200px_96px_120px_40px] gap-3 px-4.5 py-3 items-center border-b border-divider last:border-b-0 transition-colors hover:bg-hover">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="size-7.5 shrink-0 rounded-lg bg-hover text-ink-soft flex items-center justify-center font-mono text-[9px] font-bold">{{ $file['ext'] }}</span>
                            <span class="min-w-0 truncate text-[13.5px] font-medium">{{ $file['name'] }}</span>
                        </div>

                        <div class="flex items-center gap-2 min-w-0">
                            <span class="size-2 shrink-0 rounded-sm" style="background: {{ $file['color'] }}"></span>
                            <span class="truncate text-[12.5px] text-subtle">{{ str_replace('@gmail.com', '', $file['email']) }}</span>
                        </div>

                        <div class="text-right font-mono text-[12.5px] text-ink-soft">{{ $file['size'] }}</div>

                        <div class="text-[12.5px] text-muted">{{ $file['modified'] }}</div>

                        <div class="flex justify-end">
                            <flux:dropdown position="bottom" align="end">
                                <flux:button size="xs" variant="ghost" square class="cursor-pointer" icon="ellipsis-horizontal" />

                                <flux:menu>
                                    <flux:menu.item icon="arrow-down-tray" href="{{ route('files.download', [$file['drive_id'], $file['id']]) }}">
                                        Baixar
                                    </flux:menu.item>
                                    <flux:menu.item icon="arrow-top-right-on-square" href="{{ $file['link'] }}" target="_blank">
                                        Abrir no Drive
                                    </flux:menu.item>

                                    <flux:menu.separator />

                                    <flux:menu.item
                                        icon="trash"
                                        variant="danger"
                                        wire:click="confirmTrash({{ $file['drive_id'] }}, {{ Js::from($file['id']) }}, {{ Js::from($file['name']) }})"
                                    >
                                        Excluir
                                    </flux:menu.item>
                                </flux:menu>
                            </flux:dropdown>
                        </div>
                    </div>
                @empty
                    <div class="px-4.5 py-10 flex flex-col items-center gap-1.5">
                        @if ($totalFiles)
                            <span class="text-[13.5px] font-medium">Nenhum arquivo encontrado</span>
                            <span class="text-[12.5px] text-subtle">Ajuste a busca ou o filtro de contas.</span>
                        @else
                            <span class="text-[13.5px] font-medium">Nenhum arquivo por aqui</span>
                            <span class="text-[12.5px] text-subtle">Conecte uma conta ou envie arquivos para começar.</span>
                        @endif
                    </div>
                @endforelse

                @if ($remainingFiles)
                    <button
                        type="button"
                        wire:click="loadMore"
                        wire:loading.attr="disabled"
                        class="w-full px-4.5 py-3.25 flex items-center justify-center gap-2 text-[12.5px] font-medium text-brand cursor-pointer transition-colors hover:bg-hover disabled:opacity-60"
                    >
                        <span wire:loading.remove wire:target="loadMore">
                            Carregar mais ({{ number_format($remainingFiles, 0, ',', '.') }} restantes)
                        </span>
                        <span wire:loading wire:target="loadMore">Carregando…</span>
                    </button>
                @endif
            </section>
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
