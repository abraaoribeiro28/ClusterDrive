@php
    use App\Services\DriveService;

    $driveService = new DriveService();

    $drivesQuotes = $driveService->getStorageTotals();

    $nav = [
        ['label' => 'Visão geral', 'href' => route('dashboard.overview'), 'current' => request()->routeIs('dashboard.overview')],
        ['label' => 'Arquivos', 'href' => route('dashboard.files'), 'current' => request()->routeIs('dashboard.files')],
    ];
@endphp

<flux:sidebar collapsible="mobile" class="w-66! p-0! gap-0! h-dvh sticky top-0 overflow-hidden bg-white border-r border-[#FAF9F5EB]">

    <flux:sidebar.header class="px-5 pt-5 pb-4.5 gap-2.75 justify-start">
        <img class="size-10" src="{{ asset('images/logo.svg') }}" alt="logo">
        <div class="flex flex-col gap-px min-w-0">
            <div class="font-semibold text-base tracking-[-0.02em] leading-none">ClusterDrive</div>
            <div class="truncate text-xs text-muted tracking-normal">Armazenamento unificado</div>
        </div>

        <flux:sidebar.toggle class="lg:hidden ml-auto -mr-1" icon="x-mark" />
    </flux:sidebar.header>

    <flux:navlist class="px-3 gap-0.5">
        @foreach ($nav as $item)
            <flux:navlist.item
                :href="$item['href']"
                :current="$item['current']"
                wire:navigate
                class="h-9.5! px-2.75! rounded-lg text-ink-soft! data-current:bg-brand-soft! data-current:font-semibold"
            >
                <span class="text-sm">{{ $item['label'] }}</span>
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

    <div class="shrink-0 flex items-center gap-2.5 px-5 py-3.5 border-t border-divider">
        <span class="size-7 shrink-0 rounded-full bg-brand-soft text-brand flex items-center justify-center text-[11px] font-semibold uppercase">
            {{ mb_substr(auth()->user()->name, 0, 1) }}
        </span>

        <div class="flex flex-col gap-px min-w-0 flex-1">
            <span class="truncate text-xs font-medium">{{ auth()->user()->name }}</span>
            <span class="truncate text-[10.5px] text-faint">{{ auth()->user()->email }}</span>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <flux:button
                type="submit"
                size="xs"
                variant="ghost"
                square
                icon="arrow-right-start-on-rectangle"
                class="cursor-pointer"
                title="Sair"
            />
        </form>
    </div>
</flux:sidebar>
