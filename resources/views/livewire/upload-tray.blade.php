<div
    x-data="{
        items: [],
        dismissed: false,
        colors: @js($driveColors),

        get active() { return this.items.filter(i => i.status === 'uploading' || i.status === 'queued').length },
        get failed() { return this.items.filter(i => i.status === 'failed').length },
        get visible() { return this.items.length && ! this.dismissed },

        get heading() {
            if (this.active) return 'Enviando ' + this.active + (this.active === 1 ? ' arquivo' : ' arquivos');
            if (this.failed) return this.failed + (this.failed === 1 ? ' envio falhou' : ' envios falharam');
            return this.items.length + (this.items.length === 1 ? ' arquivo enviado' : ' arquivos enviados');
        },

        short(email) { return email.replace('@gmail.com', '') },

        enqueue(items) {
            this.dismissed = false;

            const queued = items.map(({ file, target }) => ({
                key: file.name + '-' + file.size + '-' + Date.now() + Math.random(),
                file,
                name: file.name,
                target,
                pct: 0,
                status: 'queued',
            }));

            this.items = [...queued, ...this.items];

            this.run(queued.map(q => this.items.find(i => i.key === q.key)));
        },

        async run(queued) {
            for (const item of queued) {
                try {
                    await this.push(item);
                } catch (e) {
                    item.status = 'failed';
                    console.error(item.name, e);
                }
            }

            if (! this.active) {
                Livewire.dispatch('uploads-finished');
            }
        },

        async push(item) {
            item.status = 'uploading';

            const { id, uri } = await $wire.openSession(
                item.file.name,
                item.file.size,
                item.file.type || 'application/octet-stream',
                item.target
            );

            const CHUNK = 8 * 1024 * 1024;
            const size = item.file.size;
            let sent = 0;

            while (sent < size) {
                const end = Math.min(sent + CHUNK, size);

                let res;
                try {
                    res = await this.putChunk(uri, item, sent, end, size);
                } catch (e) {
                    await $wire.fail(id, e.message);
                    throw e;
                }

                if (res.status === 308) {
                    sent = end;
                    item.pct = Math.round((sent / size) * 100);
                    continue;
                }

                if (res.status === 200 || res.status === 201) {
                    item.pct = 100;
                    item.status = 'done';
                    await $wire.confirm(id, JSON.parse(res.body).id);
                    return;
                }

                await $wire.fail(id, res.body);
                throw new Error(res.body);
            }
        },

        putChunk(uri, item, sent, end, size) {
            return new Promise((resolve, reject) => {
                const xhr = new XMLHttpRequest();

                xhr.open('PUT', uri, true);
                xhr.setRequestHeader('Content-Range', `bytes ${sent}-${end - 1}/${size}`);

                xhr.upload.onprogress = e => {
                    if (e.lengthComputable) {
                        item.pct = Math.min(99, Math.round(((sent + e.loaded) / size) * 100));
                    }
                };

                xhr.onload = () => resolve({ status: xhr.status, body: xhr.responseText });
                xhr.onerror = () => reject(new Error('Falha de rede durante o envio.'));
                xhr.onabort = () => reject(new Error('Envio cancelado.'));

                xhr.send(item.file.slice(sent, end));
            });
        },
    }"
    x-on:clusterdrive-upload.window="enqueue($event.detail.items)"
    x-show="visible"
    x-cloak
    class="fixed bottom-4 right-4 sm:bottom-5 sm:right-5 z-50 w-72 max-w-[calc(100vw-2rem)] bg-white border border-line rounded-[14px] shadow-[0_16px_40px_oklch(0.2_0.02_262/0.16)] overflow-hidden"
>
    <div class="flex items-center justify-between gap-2 px-3.5 py-2.75 border-b border-divider">
        <span class="text-[13px] font-semibold tracking-[-0.012em]" x-text="heading"></span>
        <button
            type="button"
            class="shrink-0 text-faint hover:text-ink transition-colors cursor-pointer"
            x-on:click="dismissed = true"
            aria-label="Fechar"
        >
            <flux:icon.x-mark variant="micro" />
        </button>
    </div>

    <div class="max-h-64 overflow-y-auto divide-y divide-divider">
        <template x-for="item in items" :key="item.key">
            <div class="flex flex-col gap-1.5 px-3.5 py-2.75">
                <div class="flex items-baseline gap-2.5">
                    <span class="flex-1 min-w-0 truncate text-[12.5px] font-medium" x-text="item.name"></span>
                    <span
                        class="shrink-0 font-mono text-[11px]"
                        :class="item.status === 'failed' ? 'text-warn' : 'text-muted'"
                        x-text="item.status === 'failed' ? 'falhou' : item.pct + '%'"
                    ></span>
                </div>

                <div class="h-1 rounded-full bg-track overflow-hidden">
                    <div
                        class="h-full rounded-full transition-[width] duration-200"
                        :class="item.status === 'failed' ? 'bg-warn' : 'bg-[oklch(0.46_0.13_155)]'"
                        :style="`width: ${item.status === 'failed' ? 100 : item.pct}%`"
                    ></div>
                </div>

                <div class="flex items-center gap-1.5">
                    <span class="size-1.5 shrink-0 rounded-sm" :style="`background: ${colors[item.target] ?? 'oklch(0.7 0 0)'}`"></span>
                    <span
                        class="truncate text-[11px] text-faint"
                        x-text="(item.status === 'done' ? 'enviado para ' : 'enviando para ') + short(item.target)"
                    ></span>
                </div>
            </div>
        </template>
    </div>
</div>
