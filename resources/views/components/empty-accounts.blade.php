{{-- estado vazio: nenhuma conta do Drive conectada --}}
<div class="flex-1 flex items-center justify-center px-6 py-16">
    <div class="flex flex-col items-center gap-5 text-center">

        <div class="flex items-end gap-2.5">
            <span
                class="size-13 rounded-[11px] border border-line"
                style="background: repeating-linear-gradient(135deg, oklch(0.968 0.004 258) 0 6px, oklch(0.941 0.004 258) 6px 12px)"
            ></span>
            <span class="size-13 rounded-[11px] border border-dashed border-line bg-white/60"></span>
            <span class="size-13 rounded-[11px] border border-dashed border-line opacity-55"></span>
        </div>

        <div class="flex flex-col gap-2 max-w-118">
            <h2 class="text-[21px] font-semibold tracking-[-0.028em]">Conecte sua primeira conta do Drive</h2>
            <p class="text-[13.5px] text-subtle leading-relaxed">
                Cada conta Google adiciona 15 GB ao seu armazenamento. O ClusterDrive junta tudo em um
                só explorador e escolhe o destino de cada upload por você.
            </p>
        </div>

        <flux:button variant="primary" :href="route('google.redirect')" class="cursor-pointer">
            Conectar conta Google
        </flux:button>

        <span class="font-mono text-[11px] text-faint">
            somente leitura e escrita nos arquivos criados pelo ClusterDrive
        </span>
    </div>
</div>
