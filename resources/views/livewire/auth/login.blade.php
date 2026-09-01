<div class="w-full max-w-95">
    <form
        wire:submit="login"
        class="flex flex-col gap-4 bg-white border border-line rounded-2xl px-6 py-6.5"
    >
        <div class="flex flex-col gap-1">
            <div class="text-[17px] font-semibold tracking-[-0.024em]">Entrar</div>
            <div class="text-[12.5px] text-muted">Acesse o painel das suas contas conectadas.</div>
        </div>

        <flux:input
            wire:model="email"
            label="E-mail"
            type="email"
            name="email"
            autocomplete="username"
            autofocus
            required
        />

        <flux:input
            wire:model="password"
            label="Senha"
            type="password"
            name="password"
            autocomplete="current-password"
            viewable
            required
        />

        <flux:checkbox wire:model="remember" label="Manter conectado" />

        <flux:button
            type="submit"
            variant="primary"
            class="w-full cursor-pointer"
            wire:loading.attr="disabled"
        >
            Entrar
        </flux:button>
    </form>
</div>
