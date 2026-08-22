<flux:modal name="uploader" variant="bare" class="w-155 max-w-[calc(100vw-4rem)]">
    <div
        class="flex flex-col max-h-[86vh] bg-white rounded-[18px] overflow-hidden shadow-[0_24px_60px_oklch(0.2_0.02_262/0.3)]"
        x-data="{
                files: [],
                over: false,
                dest: 'auto',
                manual: @js($suggestedEmail),
                freeBytes: @js(collect($drives)->map(fn ($d) => $d['free'])),
                add(list) { this.files = [...this.files, ...Array.from(list)] },
                get total() { return this.files.reduce((s, f) => s + f.size, 0) },
                get target() { return this.dest === 'auto' ? @js($suggestedEmail) : this.manual },
                get leftover() { return Math.max((this.freeBytes[this.target] ?? 0) - this.total, 0) },
                fmt(b) {
                    const u = ['B', 'KB', 'MB', 'GB', 'TB'];
                    let i = 0;
                    while (b >= 1024 && i < u.length - 1) { b /= 1024; i++ }
                    return b.toFixed(1).replace('.', ',') + ' ' + u[i];
                },
                ext(name) { return (name.split('.').pop() || '?').toUpperCase().slice(0, 4) },
                start() {
                    window.dispatchEvent(new CustomEvent('clusterdrive-upload', {
                        detail: { files: this.files, target: this.target },
                    }));

                    this.files = [];
                    $flux.modal('uploader').close();
                },
            }"
    >
        <div class="flex items-start justify-between px-6 pt-5.25 pb-3.75 border-b border-divider">
            <div class="flex flex-col gap-0.75">
                <div class="text-[17px] font-semibold tracking-[-0.024em]">Enviar arquivos</div>
                <div class="text-[12.5px] text-muted">
                    <span x-show="!files.length">Nenhum arquivo selecionado</span>
                    <span x-show="files.length" x-cloak>
                            <span x-text="files.length"></span>
                            <span x-text="files.length === 1 ? 'arquivo selecionado' : 'arquivos selecionados'"></span>
                            · <span x-text="fmt(total)"></span> no total
                        </span>
                </div>
            </div>
            <flux:modal.close>
                <flux:button variant="ghost" size="sm" square icon="x-mark" class="cursor-pointer" aria-label="Fechar" />
            </flux:modal.close>
        </div>

        <div class="px-6 pt-4.5 pb-5.5 flex flex-col gap-5 overflow-y-auto">

            <div>
                uploader
                <label
                    class="flex flex-col items-center justify-center gap-2.5 px-6 py-9 rounded-xl border border-dashed cursor-pointer transition-colors text-center"
                    :class="over ? 'border-accent bg-brand-soft' : 'border-line bg-[oklch(0.981_0.003_258)] hover:bg-hover'"
                    x-on:dragover.prevent="over = true"
                    x-on:dragleave.prevent="over = false"
                    x-on:drop.prevent="over = false; add($event.dataTransfer.files)"
                >
                    <input type="file" multiple class="sr-only" x-on:change="add($event.target.files); $event.target.value = ''">
                    <span class="size-11 rounded-xl bg-white border border-line flex items-center justify-center text-subtle">
                            <flux:icon.arrow-up-tray variant="mini" />
                        </span>
                    <span class="flex flex-col gap-0.75">
                            <span class="text-[13.5px] font-semibold tracking-[-0.012em]">Arraste arquivos aqui ou clique para escolher</span>
                            <span class="text-[12.5px] text-subtle">O destino é decidido pelo espaço livre de cada conta</span>
                        </span>
                </label>
            </div>

             selecionados
            <div class="flex flex-col gap-1.75" x-show="files.length" x-cloak>
                <template x-for="(f, i) in files" :key="f.name + i">
                    <div class="flex items-center gap-3 px-3 py-2.25 border border-track rounded-[11px]">
                        <span class="size-7 shrink-0 rounded-lg bg-hover flex items-center justify-center font-mono text-[8.5px] font-bold text-ink-soft" x-text="ext(f.name)"></span>
                        <span class="flex-1 min-w-0 truncate text-[13px] font-medium" x-text="f.name"></span>
                        <span class="font-mono text-xs text-muted" x-text="fmt(f.size)"></span>
                        <flux:button variant="subtle" size="xs" square icon="x-mark" class="cursor-pointer" x-on:click="files.splice(i, 1)" aria-label="Remover" />
                    </div>
                </template>
            </div>

             destino
            <div class="flex flex-col gap-2.5">
                <div class="text-[10.5px] font-semibold uppercase tracking-[0.07em] text-muted">Destino do upload</div>

                <div
                    class="flex flex-col gap-2.5 px-3.75 py-3.5 rounded-xl border cursor-pointer transition-colors"
                    :class="dest === 'auto' ? 'bg-[oklch(0.988_0.008_262)] border-accent' : 'bg-white border-line'"
                    x-on:click="dest = 'auto'"
                >
                    <div class="flex items-center gap-2.75">
                        <span class="size-4 shrink-0 rounded-full border-[1.5px] border-[oklch(0.83_0.008_258)]" :class="dest === 'auto' && 'border-5! border-accent!'"></span>
                        <span class="text-[13.5px] font-semibold">Automático — maior espaço livre</span>
                        <flux:badge size="sm" rounded color="purple">recomendado</flux:badge>
                    </div>

                    @if ($suggested)
                        <div class="flex flex-col gap-2 w-full pl-6.75" x-show="dest === 'auto'" x-cloak>
                            <div class="text-[12.5px] text-subtle leading-relaxed">
                                Entre as {{ $drivesQuotas['totalAccounts'] }} contas conectadas,
                                {{ str_replace('@gmail.com', '', $suggestedEmail) }} é a que tem mais espaço livre
                                ({{ $suggested['formated']['free'] }}).
                            </div>
                            <div
                                class="flex items-center gap-2.75 px-3 py-2.5 rounded-[10px] bg-[oklch(0.978_0.003_258)] border border-divider border-l-[3px]"
                                style="border-left-color: {{ $suggested['color'] }}"
                            >
                                <span class="flex-1 min-w-0 truncate text-[12.5px] font-medium">{{ $suggestedEmail }}</span>
                                <span class="font-mono text-[11.5px] text-[oklch(0.46_0.13_155)]">{{ $suggested['formated']['free'] }} livres</span>
                            </div>
                        </div>
                    @endif
                </div>

                <div
                    class="flex flex-col gap-2.5 px-3.75 py-3.5 rounded-xl border cursor-pointer transition-colors"
                    :class="dest === 'manual' ? 'bg-[oklch(0.988_0.008_262)] border-accent' : 'bg-white border-line'"
                    x-on:click="dest = 'manual'"
                >
                    <div class="flex items-center gap-2.75">
                        <span class="size-4 shrink-0 rounded-full border-[1.5px] border-[oklch(0.83_0.008_258)]" :class="dest === 'manual' && 'border-5! border-accent!'"></span>
                        <span class="text-[13.5px] font-semibold">Escolher a conta manualmente</span>
                    </div>

                    <div class="flex flex-col gap-1.5 w-full pl-6.75" x-show="dest === 'manual'" x-cloak>
                        @foreach ($drives as $email => $drive)
                            <div
                                class="flex items-center gap-2.5 px-2.75 py-2.25 rounded-[9px] border cursor-pointer transition-colors"
                                :class="manual === @js($email) ? 'bg-[oklch(0.966_0.016_262)] border-accent' : 'bg-[oklch(0.981_0.003_258)] border-transparent'"
                                x-on:click.stop="dest = 'manual'; manual = @js($email)"
                            >
                                <span class="size-2 shrink-0 rounded-sm" style="background: {{ $drive['color'] }}"></span>
                                <span class="flex-1 min-w-0 truncate text-[12.5px] font-medium">{{ $email }}</span>
                                <span class="font-mono text-[11.5px] {{ $drive['percent_used_individually'] >= 75 ? 'text-attn' : 'text-[oklch(0.46_0.13_155)]' }}">
                                        {{ $drive['formated']['free'] }} livres
                                    </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3 px-6 py-3.75 border-t border-divider bg-[oklch(0.982_0.003_258)]">
                <span class="text-[12.5px] text-subtle truncate">
                    Destino: <span x-text="target"></span> · ficará com <span x-text="fmt(leftover)"></span> livres
                </span>
            <div class="ml-auto flex gap-2">
                <flux:modal.close>
                    <flux:button size="sm" class="cursor-pointer">Cancelar</flux:button>
                </flux:modal.close>
                <flux:button x-on:click="start()" ::disabled="!files.length" size="sm" variant="primary" class="cursor-pointer">
                    Iniciar envio
                </flux:button>
            </div>
        </div>
    </div>
</flux:modal>
