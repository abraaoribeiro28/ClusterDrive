@php
    use App\Services\DriveService;

    $driveService = new DriveService();

    // donut
    $cursor = 0;

    $stops = array_map(function ($drive) use (&$cursor) {
        $width = $drive['percent_used_total'];
        $stop = "{$drive['color']} {$cursor}% " . ($cursor + $width) . '%';
        $cursor += $width;

        return $stop;
    }, $drivesQuotas['drivesQuotas']);

    $stops[] = "oklch(0.935 0.004 258) {$cursor}% 100%";

    $stops = implode(', ', $stops);

    // stats
    $stats = [
        ['label' => 'Contas', 'value' => $drivesQuotas['totalAccounts']],
        ['label' => 'Capacidade', 'value' => $driveService->formatBytes($totalStorageQuota)],
        ['label' => 'Disponível', 'value' => $driveService->formatBytes($totalStorageFree)],
    ];
@endphp

<div
    class="flex flex-col h-full min-h-0"
    x-on:disconnect-confirm.window="$flux.modal('disconnect-drive').show()"
    x-on:disconnect-done.window="$flux.modal('disconnect-drive').close()"
>

    <header class="shrink-0 px-4 py-3 sm:px-6 sm:py-0 sm:h-16 flex flex-wrap items-center gap-3 sm:gap-4.5 bg-white border-b border-line">
        <flux:sidebar.toggle class="lg:hidden -ml-1.5" icon="bars-2" />

        <div class="flex flex-col gap-px min-w-0 sm:min-w-32.5">
            <div class="font-semibold tracking-[-0.022em]">Visão geral</div>
        </div>

        <form
            action="{{ route('dashboard.files') }}"
            method="GET"
            @class(['order-last w-full sm:order-none sm:w-auto sm:flex-1 sm:max-w-100 sm:ml-auto', 'hidden' => ! $drivesQuotas['totalAccounts']])
        >
            <flux:input size="sm" icon="magnifying-glass" name="q" placeholder="Buscar em todas as contas…" />
        </form>

        @if ($drivesQuotas['totalAccounts'])
            <flux:modal.trigger name="uploader">
                <flux:button size="sm" variant="primary" icon="arrow-up-tray" class="ml-auto sm:ml-0 cursor-pointer">
                    <span class="max-sm:hidden">Enviar arquivos</span>
                    <span class="sm:hidden">Enviar</span>
                </flux:button>
            </flux:modal.trigger>
        @endif
    </header>

    @if (! $drivesQuotas['totalAccounts'])
        <x-empty-accounts />
    @else

    <div class="flex-1 overflow-y-auto">
        <div class="px-4 sm:px-6 pt-5.5 pb-8 flex flex-col gap-4">

            {{-- indicadores --}}
            <section class="bg-white border border-line rounded-2xl px-4 sm:px-6 py-5.5 grid grid-cols-1 sm:grid-cols-[1fr_168px] gap-6 sm:gap-7.5">
                <div class="flex flex-col gap-4 min-w-0">
                    <div class="flex flex-wrap items-baseline justify-between gap-4">
                        <div class="flex items-baseline gap-2.5">
                            <span class="font-mono text-[27px] sm:text-[34px] font-bold tracking-[-0.04em]">{{ $driveService->formatBytes($totalStorageUsage) }}</span>
                            <span class="text-sm text-subtle">usados de {{ $driveService->formatBytes($totalStorageQuota) }}</span>
                        </div>
                        <span class="text-[12.5px] text-subtle">
                            <span class="font-mono font-semibold text-[oklch(0.46_0.13_155)]">{{ $driveService->formatBytes($totalStorageFree) }}</span> livres
                        </span>
                    </div>

                    <div class="flex gap-0.75 h-3.5 rounded-[5px] bg-divider overflow-hidden">
                        @foreach ($drivesQuotas['drivesQuotas'] as $email => $drive)
                            <div
                                class="h-full"
                                style="width: {{ $drive['percent_used_total'] }}%; background: {{ $drive['color'] }};"
                            ></div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-3 gap-px bg-track border border-track rounded-xl overflow-hidden">
                        @foreach ($stats as $st)
                            <div class="bg-white px-3.5 py-3 flex flex-col gap-0.75">
                                <span class="text-[10px] font-semibold uppercase tracking-[0.06em] text-faint">{{ $st['label'] }}</span>
                                <span class="font-mono text-[17px] font-semibold tracking-tight whitespace-nowrap">{{ $st['value'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-col items-center justify-center gap-3">
                    <div class="relative size-32 rounded-full" style="background: conic-gradient({{ $stops }})">
                        <div class="absolute inset-5 rounded-full bg-white flex flex-col items-center justify-center">
                            <span class="font-mono text-xl font-bold tracking-[-0.03em]">{{ $totalStorageQuota ? round(($totalStorageUsage / $totalStorageQuota) * 100, 2) : 0 }}%</span>
                            <span class="text-[10px] text-faint tracking-[0.02em]">ocupado</span>
                        </div>
                    </div>
                    <span class="text-[11px] text-faint">uso por conta</span>
                </div>
            </section>

            {{-- cards por conta --}}
            <section class="grid grid-cols-[repeat(auto-fill,minmax(248px,1fr))] gap-3.5">
                @foreach ($drivesQuotas['drivesQuotas'] as $email => $drive)
                    @php
                        $status = $drive['percent_used_individually'] >= 90 ? 'quase cheio' : ($drive['percent_used_individually'] >= 75 ? 'atenção' : 'saudável');
                    @endphp
                    <div class="bg-white border border-line rounded-[14px] overflow-hidden flex flex-col">
                        <div class="h-0.75" style="background: {{ $drive['color'] }}"></div>
                        <div class="px-4 pt-3.75 pb-4 flex flex-col gap-3.25">
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="flex flex-col gap-0.5 min-w-0">
                                    <span class="truncate text-[13.5px] font-semibold tracking-[-0.012em]">{{ str_replace('@gmail.com', '', $email), }}</span>
                                    <span class="font-mono text-[11px] text-faint">{{ strstr($email, '@') }}</span>
                                </div>

                                @if($status === 'quase cheio')
                                    <flux:badge rounded color="red" size="sm">{{ $status }}</flux:badge>
                                @elseif($status === 'atenção')
                                    <flux:badge rounded color="yellow" size="sm">{{ $status }}</flux:badge>
                                @else
                                    <flux:badge rounded color="green" size="sm">{{ $status }}</flux:badge>
                                @endif
                            </div>

                            <div class="flex flex-col gap-1.75">
                                <div class="flex items-baseline justify-between">
                                    <span class="font-mono text-[19px] font-semibold tracking-[-0.03em]">{{ $drive['formated']['usage'] }}</span>
                                    <span class="text-[11.5px] text-muted">de {{ $drive['formated']['limit'] }}</span>
                                </div>

                                <flux:progress :value="$drive['percent_used_individually']" color="{{ $drive['color'] }}" />
                                <div class="flex items-center justify-between font-mono text-[11.5px]">
                                    <span>{{ round($drive['percent_used_individually']) }}% usado</span>
                                    <span class="text-muted">{{ $drive['formated']['free'] }} livres</span>
                                </div>
                            </div>

                            <div class="flex gap-1.5 pt-0.5">
                                <flux:button size="sm" class="flex-1 cursor-pointer" :href="route('dashboard.files', ['conta' => $email])">Ver arquivos</flux:button>
                                <flux:dropdown position="bottom" align="end">
                                    <flux:button
                                        size="sm"
                                        square
                                        class="cursor-pointer"
                                        icon="ellipsis-horizontal"
                                        wire:target="sync,disconnect"
                                        wire:loading.class="opacity-50 pointer-events-none"
                                    />

                                    <flux:menu>
                                        <flux:menu.item icon="arrow-path" wire:click="sync">
                                            Sincronizar
                                        </flux:menu.item>

                                        <flux:menu.separator />

                                        <flux:menu.item
                                            icon="link-slash"
                                            variant="danger"
                                            wire:click="confirmDisconnect({{ $drive['id'] }}, {{ Js::from($email) }})"
                                        >
                                            Desconectar
                                        </flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>
                            </div>
                        </div>
                    </div>
                @endforeach
            </section>

            {{-- ocupação por tipo + atividade recente --}}
            <section class="grid grid-cols-1 lg:grid-cols-[1fr_1.15fr] gap-3.5">
                <div class="bg-white border border-line rounded-[14px] px-5 py-4.5 flex flex-col gap-3.75">
                    <div class="text-[13px] font-semibold tracking-[-0.012em]">Ocupação por tipo de arquivo</div>

                    <div class="flex flex-col gap-3">
                        @forelse ($usageByType as $type)
                            <div class="flex flex-col gap-1.5">
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="text-[12.5px] font-medium">{{ $type['label'] }}</span>
                                    <span class="font-mono text-[11.5px] text-muted">{{ $type['value'] }}</span>
                                </div>

                                <flux:progress
                                    :value="$type['percent']"
                                    class="bg-divider"
                                    style="--flux-progress-color: {{ $type['color'] }}"
                                />
                            </div>
                        @empty
                            <span class="text-[12.5px] text-faint">Nenhum arquivo encontrado nas contas conectadas.</span>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white border border-line rounded-[14px] px-5 pt-4.5 pb-2 flex flex-col gap-1">
                    <div class="text-[13px] font-semibold tracking-[-0.012em] pb-2">Atividade recente</div>

                    @forelse ($recentActivity as $event)
                        <div class="flex items-center gap-2.75 py-2.5 border-t border-divider">
                            <span class="size-1.75 shrink-0 rounded-[2px]" style="background: {{ $event['color'] }}"></span>
                            <span class="flex-1 min-w-0 text-[12.5px] truncate">{{ $event['text'] }}</span>
                            <span class="font-mono text-[11px] text-faint whitespace-nowrap">{{ $event['time'] }}</span>
                        </div>
                    @empty
                        <span class="py-2.5 text-[12.5px] text-faint">Nenhuma atividade recente.</span>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    @endif

    <flux:modal name="disconnect-drive" variant="bare" class="w-105 max-w-[calc(100vw-4rem)]">
        <div class="flex flex-col bg-white rounded-[18px] overflow-hidden shadow-[0_24px_60px_oklch(0.2_0.02_262/0.3)]">
            <div class="flex flex-col gap-1.5 px-6 pt-5.25 pb-4.5">
                <div class="text-[17px] font-semibold tracking-[-0.024em]">Desconectar conta?</div>
                <div class="text-[12.5px] text-muted leading-relaxed">
                    <span class="font-medium text-ink-soft">{{ $pendingDisconnect['email'] ?? 'A conta' }}</span>
                    sai do painel e o acesso ao Google Drive é revogado. Nenhum arquivo é apagado do Drive.
                </div>
            </div>

            <div class="flex justify-end gap-2 px-6 py-3.75 border-t border-divider bg-canvas">
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost" class="cursor-pointer">Cancelar</flux:button>
                </flux:modal.close>

                <flux:button
                    size="sm"
                    variant="danger"
                    icon="link-slash"
                    class="cursor-pointer"
                    wire:click="disconnect"
                    wire:loading.attr="disabled"
                >
                    Desconectar
                </flux:button>
            </div>
        </div>
    </flux:modal>

    <livewire:archive-upload-modal :drivesQuotas="$drivesQuotas"/>
</div>
