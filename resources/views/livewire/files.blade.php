<div class="flex flex-col h-full min-h-0">

    <header class="shrink-0 h-16 px-6 flex items-center gap-4.5 bg-white border-b border-line">
        <div class="flex flex-col gap-px min-w-32.5">
            <div class="font-semibold tracking-[-0.022em]">Arquivos</div>
            <div class="text-[11.5px] text-subtle">
                {{ number_format(count($files), 0, ',', '.') }} {{ count($files) === 1 ? 'arquivo' : 'arquivos' }} em {{ $totalAccounts }} {{ $totalAccounts === 1 ? 'conta' : 'contas' }}
            </div>
        </div>

        <div class="flex-1 max-w-100 ml-auto">
            <flux:input size="sm" icon="magnifying-glass" placeholder="Buscar em todas as contas…" />
        </div>
    </header>

    <div class="flex-1 overflow-y-auto">
        <div class="px-6 pt-4.5 pb-8">

            <section class="bg-white border border-line rounded-[14px] overflow-hidden">
                <div class="grid grid-cols-[1fr_200px_96px_120px_40px] gap-3 px-4.5 py-2.5 border-b border-divider bg-canvas text-[10px] font-semibold uppercase tracking-[0.06em] text-subtle">
                    <span>Nome</span>
                    <span>Conta de origem</span>
                    <span class="text-right">Tamanho</span>
                    <span>Modificado</span>
                    <span></span>
                </div>

                @forelse ($files as $file)
                    <div class="grid grid-cols-[1fr_200px_96px_120px_40px] gap-3 px-4.5 py-3 items-center border-b border-divider last:border-b-0 transition-colors hover:bg-hover">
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
                            <flux:button size="xs" variant="ghost" square class="cursor-pointer" icon="ellipsis-horizontal" />
                        </div>
                    </div>
                @empty
                    <div class="px-4.5 py-10 flex flex-col items-center gap-1.5">
                        <span class="text-[13.5px] font-medium">Nenhum arquivo por aqui</span>
                        <span class="text-[12.5px] text-subtle">Conecte uma conta ou envie arquivos para começar.</span>
                    </div>
                @endforelse
            </section>
        </div>
    </div>
</div>
