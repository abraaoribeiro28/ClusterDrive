<flux:modal
    name="uploader"
    variant="flyout"
    :closable="false"
    class="w-113! max-w-[calc(100vw-2rem)] p-0! overflow-hidden! border-line! flex! flex-col"
>
    <div
        class="flex-1 min-h-0 flex flex-col"
        x-data="{
            drives: @js(collect($drives)->map(fn ($d) => ['free' => (int) $d['free'], 'usage' => (int) $d['usage'], 'color' => $d['color']])),
            totalLimit: @js((int) $totals['limit']),
            totalUsage: @js((int) $totals['usage']),
            files: [],
            seq: 0,
            mode: 'auto',
            over: false,

            get auto() { return this.mode === 'auto' },
            get total() { return this.files.reduce((s, f) => s + f.size, 0) },
            get emails() { return Object.keys(this.drives) },

            add(list) {
                this.files = [...this.files, ...Array.from(list).map(file => ({
                    key: ++this.seq,
                    file,
                    name: file.name,
                    size: file.size,
                    ext: (file.name.split('.').pop() || '?').toUpperCase().slice(0, 4),
                    target: '',
                }))];

                if (! this.auto) this.seedTargets();
            },

            seedTargets() {
                this.files.forEach(f => (f.target = f.target || this.autoPick[f.key]));
            },

            setMode(mode) {
                this.mode = mode;

                if (! this.auto) this.seedTargets();
            },

            get autoPick() {
                const rest = Object.fromEntries(this.emails.map(e => [e, this.drives[e].free]));
                const pick = {};

                if (! this.emails.length) return pick;

                [...this.files].sort((a, b) => b.size - a.size).forEach(f => {
                    const best = this.emails.reduce((a, b) => (rest[b] > rest[a] ? b : a));
                    pick[f.key] = best;
                    rest[best] -= f.size;
                });

                return pick;
            },

            dest(f) { return (this.auto ? null : f.target) || this.autoPick[f.key] },

            get added() {
                return this.files.reduce((acc, f) => {
                    const d = this.dest(f);
                    acc[d] = (acc[d] ?? 0) + f.size;
                    return acc;
                }, {});
            },

            get plan() {
                return Object.entries(this.added).map(([email, add]) => ({
                    email,
                    add,
                    color: this.drives[email]?.color,
                    over: add > (this.drives[email]?.free ?? 0),
                    after: Math.max((this.drives[email]?.free ?? 0) - add, 0),
                }));
            },

            get preview() {
                const segs = [];

                this.emails.forEach(email => {
                    const d = this.drives[email];
                    const used = (d.usage / this.totalLimit) * 100;
                    const inc = (Math.min(this.added[email] ?? 0, d.free) / this.totalLimit) * 100;

                    if (used > 0) segs.push({ key: email, bg: d.color, width: used, title: `${email} — ${this.fmt(d.usage)} em uso` });

                    if (inc > 0) segs.push({
                        key: email + '-add',
                        bg: `repeating-linear-gradient(45deg, ${d.color} 0 3px, oklch(0.97 0.01 262) 3px 6px)`,
                        width: inc,
                        title: `+${this.fmt(this.added[email])} em ${email}`,
                    });
                });

                return segs;
            },

            get overflow() { return this.plan.find(p => p.over) },

            get poolBefore() { return this.totalLimit ? Math.round((this.totalUsage / this.totalLimit) * 100) : 0 },
            get poolAfter() { return this.totalLimit ? Math.round(((this.totalUsage + this.total) / this.totalLimit) * 100) : 0 },
            get freeAfter() { return Math.max(this.totalLimit - this.totalUsage - this.total, 0) },

            short(email) { return email.replace('@gmail.com', '') },

            fmt(b) {
                const u = ['B', 'KB', 'MB', 'GB', 'TB'];
                let i = 0;
                while (b >= 1024 && i < u.length - 1) { b /= 1024; i++ }
                return b.toFixed(1).replace('.', ',') + ' ' + u[i];
            },

            start() {
                window.dispatchEvent(new CustomEvent('clusterdrive-upload', {
                    detail: { items: this.files.map(f => ({ file: f.file, target: this.dest(f) })) },
                }));

                this.files = [];
                this.mode = 'auto';
                $flux.modal('uploader').close();
            },
        }"
    >
        <div class="shrink-0 flex items-center gap-3 px-5.5 pt-4.5 pb-4 border-b border-divider">
            <div class="flex-1 min-w-0 flex flex-col gap-0.5">
                <div class="text-base font-semibold tracking-[-0.024em]">Enviar arquivos</div>
                <div class="text-xs text-muted">
                    <span x-show="! files.length">Nenhum arquivo selecionado</span>
                    <span x-show="files.length" x-cloak>
                        <span x-text="files.length"></span>
                        <span x-text="files.length === 1 ? 'arquivo' : 'arquivos'"></span>
                        · <span x-text="fmt(total)"></span>
                    </span>
                </div>
            </div>
            <flux:modal.close>
                <flux:button variant="ghost" size="sm" square icon="x-mark" class="cursor-pointer" aria-label="Fechar" />
            </flux:modal.close>
        </div>

        <div class="flex-1 min-h-0 overflow-y-auto px-5.5 pt-4.5 pb-5.5 flex flex-col gap-4.5">

            {{-- área de soltar --}}
            <label
                class="flex items-center gap-3 px-4 py-3.5 rounded-xl border border-dashed cursor-pointer transition-colors"
                :class="over ? 'border-brand bg-brand-soft' : 'border-[oklch(0.865_0.02_262)] bg-[oklch(0.985_0.008_262)] hover:bg-accent-soft'"
                x-on:dragover.prevent="over = true"
                x-on:dragleave.prevent="over = false"
                x-on:drop.prevent="over = false; add($event.dataTransfer.files)"
            >
                <input type="file" multiple class="sr-only" x-on:change="add($event.target.files); $event.target.value = ''">
                <span class="size-7.5 shrink-0 rounded-[9px] bg-white border border-[oklch(0.9_0.02_262)] flex items-center justify-center text-brand">
                    <flux:icon.arrow-up-tray variant="micro" />
                </span>
                <span class="flex flex-col gap-px min-w-0">
                    <span class="text-[12.5px] font-semibold">Arraste arquivos aqui</span>
                    <span class="text-[11.5px] text-muted">ou selecione do computador</span>
                </span>
            </label>

            {{-- destino --}}
            <div class="flex flex-col gap-2.5">
                <div class="flex items-center gap-3">
                    <span class="text-[10.5px] font-semibold uppercase tracking-[0.07em] text-muted">Destino</span>
                    <div class="ml-auto flex gap-0.5 p-0.75 rounded-[9px] bg-[oklch(0.962_0.004_258)]">
                        <template x-for="tab in [{ id: 'auto', label: 'Automático' }, { id: 'manual', label: 'Manual' }]" :key="tab.id">
                            <button
                                type="button"
                                class="h-7 px-3 rounded-[7px] text-xs font-semibold whitespace-nowrap cursor-pointer transition-colors"
                                :class="mode === tab.id ? 'bg-white text-brand shadow-[0_1px_2px_oklch(0.3_0.02_262/0.12)]' : 'text-muted hover:text-ink'"
                                x-on:click="setMode(tab.id)"
                                x-text="tab.label"
                            ></button>
                        </template>
                    </div>
                </div>

                <p class="text-[12.5px] text-subtle leading-relaxed" x-show="auto">
                    Cada arquivo vai para a conta com mais espaço livre no momento do envio<span x-show="files.length" x-cloak> —
                        <span x-text="fmt(total)"></span> serão divididos entre
                        <span x-text="plan.length"></span><span x-text="plan.length === 1 ? ' conta' : ' contas'"></span></span>.
                </p>

                <p class="text-[12.5px] text-subtle leading-relaxed" x-show="! auto" x-cloak>
                    Escolha a conta de destino de cada arquivo. Partimos da sugestão automática — altere o que precisar.
                </p>
            </div>

            {{-- arquivos selecionados --}}
            <div class="flex flex-col gap-2" x-show="files.length" x-cloak>
                <template x-for="(f, i) in files" :key="f.key">
                    <div class="flex flex-col gap-2.25 px-3.25 py-3 border border-line rounded-xl">
                        <div class="flex items-center gap-2.75">
                            <span class="size-7.5 shrink-0 rounded-lg bg-hover flex items-center justify-center font-mono text-[8.5px] font-bold text-ink-soft" x-text="f.ext"></span>
                            <div class="flex-1 min-w-0 flex flex-col gap-px">
                                <span class="truncate text-[13px] font-medium" x-text="f.name"></span>
                                <span class="font-mono text-[11px] text-faint" x-text="fmt(f.size)"></span>
                            </div>
                            <flux:button variant="subtle" size="xs" square icon="x-mark" class="cursor-pointer" x-on:click="files.splice(i, 1)" aria-label="Remover" />
                        </div>

                        <div class="flex items-center gap-2.25 pt-2 border-t border-divider">
                            <span class="size-2 shrink-0 rounded-sm" :style="`background: ${drives[dest(f)]?.color ?? 'transparent'}`"></span>

                            <span
                                class="flex-1 min-w-0 truncate text-xs text-ink-soft"
                                x-show="auto"
                                x-text="`${dest(f)} · ${fmt(drives[dest(f)]?.free ?? 0)} livres`"
                            ></span>

                            <select
                                x-show="! auto"
                                x-cloak
                                x-model="f.target"
                                class="flex-1 min-w-0 h-7.5 px-2 rounded-lg border border-line bg-white text-xs cursor-pointer outline-none focus:border-brand"
                            >
                                @foreach ($drives as $email => $drive)
                                    <option value="{{ $email }}">{{ $email }} — {{ $drive['formated']['free'] }} livres</option>
                                @endforeach
                            </select>

                            <span
                                class="shrink-0 px-2 py-0.75 rounded-full text-[10px] font-semibold uppercase tracking-[0.03em]"
                                :class="auto
                                    ? 'bg-accent-soft text-brand'
                                    : (f.size <= (drives[dest(f)]?.free ?? 0) ? 'bg-[oklch(0.955_0.035_158)] text-[oklch(0.44_0.12_158)]' : 'bg-[oklch(0.955_0.035_28)] text-warn')"
                                x-text="auto ? 'automático' : (f.size <= (drives[dest(f)]?.free ?? 0) ? 'cabe' : 'sem espaço')"
                            ></span>
                        </div>
                    </div>
                </template>
            </div>

            {{-- projeção do armazenamento --}}
            <div class="flex flex-col gap-2.75 px-4 py-3.75 rounded-xl border border-line bg-[oklch(0.982_0.003_258)]" x-show="files.length" x-cloak>
                <div class="flex items-baseline justify-between gap-2.5">
                    <span class="text-[12.5px] font-semibold">Armazenamento depois do envio</span>
                    <span class="font-mono text-[11.5px] text-subtle">
                        <span x-text="poolBefore + '%'"></span> → <span class="font-medium text-ink" x-text="poolAfter + '%'"></span>
                    </span>
                </div>

                <div class="flex gap-0.5 h-3 rounded-[4px] bg-track overflow-hidden">
                    <template x-for="seg in preview" :key="seg.key">
                        <div class="h-full" :title="seg.title" :style="`background: ${seg.bg}; width: ${seg.width}%`"></div>
                    </template>
                </div>

                <div class="flex flex-col gap-1.75">
                    <template x-for="p in plan" :key="p.email">
                        <div class="flex items-center gap-2.25">
                            <span class="size-2 shrink-0 rounded-sm" :style="`background: ${p.color}`"></span>
                            <span class="flex-1 min-w-0 truncate text-xs" x-text="short(p.email)"></span>
                            <span class="font-mono text-[11.5px]" :class="p.over ? 'text-warn' : 'text-[oklch(0.46_0.13_155)]'" x-text="'+' + fmt(p.add)"></span>
                            <span class="font-mono text-[11px] text-faint w-24 text-right" x-text="fmt(p.after) + ' livres'"></span>
                        </div>
                    </template>
                </div>
            </div>

            {{-- conta sem espaço para o que foi atribuído --}}
            <template x-if="overflow">
                <div class="flex items-center gap-2.5 px-3.5 py-3 rounded-[11px] bg-[oklch(0.965_0.035_28)] border border-[oklch(0.9_0.06_28)]">
                    <span class="size-1.75 shrink-0 rounded-full bg-[oklch(0.6_0.19_28)]"></span>
                    <span class="text-xs text-[oklch(0.44_0.13_28)] leading-snug">
                        <span x-text="short(overflow.email)"></span> não tem espaço para tudo que foi atribuído — faltam
                        <span x-text="fmt(overflow.add - (drives[overflow.email]?.free ?? 0))"></span>.
                        Troque o destino ou conecte outra conta.
                    </span>
                </div>
            </template>
        </div>

        <div class="shrink-0 flex items-center gap-3 px-5.5 py-3.5 border-t border-divider bg-[oklch(0.982_0.003_258)]">
            <span class="flex-1 min-w-0 text-xs text-subtle truncate">
                Armazenamento ficará em <span x-text="poolAfter + '%'"></span> · <span x-text="fmt(freeAfter)"></span> livres
            </span>
            <flux:button
                size="sm"
                variant="primary"
                class="cursor-pointer"
                x-on:click="start()"
                ::disabled="! files.length"
                x-text="files.length ? `Enviar ${files.length} ${files.length === 1 ? 'arquivo' : 'arquivos'}` : 'Enviar arquivos'"
            >
                Enviar arquivos
            </flux:button>
        </div>
    </div>
</flux:modal>
