@props([
    // dados de demonstração — trocar pela fonte real depois
    'quotaGb' => 15,
    'fileCount' => '1.284',
    'accounts' => [
        ['email' => 'arthur@gmail.com', 'used' => 12.4, 'hue' => 262],
        ['email' => 'arthur.work@gmail.com', 'used' => 9.8, 'hue' => 32],
        ['email' => 'financeiro.adac@gmail.com', 'used' => 4.2, 'hue' => 158],
        ['email' => 'midia.adac@gmail.com', 'used' => 14.1, 'hue' => 320],
    ],
])

@php
    use App\Services\DriveService;

    $driveService = new DriveService();

    $drivesQuotes = $driveService->getStorageTotals();



    $gb = fn ($n) => number_format($n, 1, ',', '.') . ' GB';

    $accounts = collect($accounts)->map(function ($a) use ($quotaGb) {
        $pct = $a['used'] / $quotaGb * 100;

        return [...$a,
            'color' => "oklch(0.63 0.16 {$a['hue']})",
            'short' => str_replace('@gmail.com', '', $a['email']),
            'pct' => $pct,
            'pctClass' => $pct >= 90 ? 'text-warn' : ($pct >= 75 ? 'text-attn' : 'text-faint'),
        ];
    });

    $poolCap = $accounts->count() * $quotaGb;
    $poolUsed = $accounts->sum('used');
    $poolPct = $poolCap ? $poolUsed / $poolCap * 100 : 0;

    $nav = [
        ['label' => 'Visão geral', 'href' => route('dashboard.overview'), 'current' => request()->routeIs('dashboard.overview'), 'count' => null],
        ['label' => 'Arquivos', 'href' => route('dashboard.files'), 'current' => request()->routeIs('dashboard.files'), 'count' => null],
        ['label' => 'Contas', 'href' => '#', 'current' => false, 'count' => (string) $accounts->count()],
    ];
@endphp

<flux:sidebar class="w-66! p-0! gap-0! h-dvh sticky top-0 overflow-hidden bg-white border-r border-[#FAF9F5EB]">

    <flux:sidebar.header class="px-5 pt-5 pb-4.5 gap-2.75 justify-start">
        <img class="size-10" src="{{ asset('images/logo.svg') }}" alt="logo">
        <div class="flex flex-col gap-px">
            <div class="font-semibold text-base tracking-[-0.02em] leading-none">ClusterDrive</div>
            <div class="text-xs text-muted tracking-normal">Armazenamento unificado</div>
        </div>
    </flux:sidebar.header>

    <flux:navlist class="px-3 gap-0.5">
        @foreach ($nav as $item)
            <flux:navlist.item
                :href="$item['href']"
                :current="$item['current']"
                class="h-9.5! px-2.75! rounded-lg text-ink-soft! data-current:bg-brand-soft! data-current:font-semibold"
            >
                <span class="flex items-center justify-between gap-2 text-sm">
                    <span>{{ $item['label'] }}</span>
                    @if ($item['count'])
                        <span class="font-mono text-xs opacity-60">{{ $item['count'] }}</span>
                    @endif
                </span>
            </flux:navlist.item>
        @endforeach
    </flux:navlist>

    <flux:separator variant="subtle" class="mx-5 mt-4 bg-divider!" />

    <div class="flex items-center justify-between px-5 pt-4 pb-2.5">
        <span class="text-[10.5px] font-semibold uppercase tracking-[0.07em] text-muted">Contas conectadas</span>
        <span class="font-mono text-[11px] text-faint">{{ $drivesQuotes['totalAccounts']}}</span>
    </div>

    <div class="flex-1 min-h-0 overflow-y-auto px-3 pb-1 flex flex-col gap-0.5">
        @foreach ($drivesQuotes['drivesQuotas'] as $email => $drive)
            <button type="button" class="flex flex-col gap-1.5 px-2.5 py-2.25 rounded-[9px] cursor-pointer transition-colors hover:bg-hover">
                <div class="flex items-center gap-2.25 w-full">
                    <span class="size-2 shrink-0 rounded-sm" style="background: {{ $drive['color'] }}"></span>
                    <span class="flex-1 min-w-0 truncate text-left text-xs font-medium">{{ str_replace('@gmail.com', '', $email) }}</span>
                    <span class="font-mono text-[10.5px]">{{ round($drive['percent_used_individually']) }}%</span>
                </div>
                <flux:progress
                    :value="$drive['percent_used_individually']"
                    class="h-1! bg-track!"
                    style="--flux-progress-color: {{ $drive['color'] }}"
                />
            </button>
        @endforeach

        <flux:button
            :href="route('google.redirect')"
            variant="ghost"
            icon="plus"
            class="mt-1.5 justify-start! h-auto! px-2.5! py-2.25! rounded-lg! border! border-dashed! border-line! text-brand! text-xs! font-medium!"
        >
            Conectar nova conta
        </flux:button>
    </div>
</flux:sidebar>
