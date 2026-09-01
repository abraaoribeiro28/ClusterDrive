<div class="w-full max-w-108">
    <form
        wire:submit="create"
        class="flex flex-col gap-4 bg-white border border-line rounded-2xl px-6 py-6.5"
    >
        <div class="flex flex-col gap-1">
            <div class="text-[17px] font-semibold tracking-[-0.024em]">Criar administrador</div>
            <div class="text-[12.5px] text-muted">
                Esta é a única conta do painel. Depois de criada, esta página fecha para sempre.
            </div>
        </div>

        <flux:input
            wire:model="token"
            label="Token de setup"
            name="token"
            autocomplete="off"
            class="font-mono"
            autofocus
            required
        />

        <flux:separator variant="subtle" class="bg-divider!" />

        <flux:input wire:model="name" label="Nome" name="name" autocomplete="name" required />

        <flux:input
            wire:model="email"
            label="E-mail"
            type="email"
            name="email"
            autocomplete="username"
            required
        />

        <flux:input
            wire:model="password"
            label="Senha"
            type="password"
            name="password"
            autocomplete="new-password"
            description="Mínimo de 12 caracteres, com letras e números."
            viewable
            required
        />

        <flux:input
            wire:model="password_confirmation"
            label="Confirme a senha"
            type="password"
            name="password_confirmation"
            autocomplete="new-password"
            viewable
            required
        />

        <flux:button
            type="submit"
            variant="primary"
            class="w-full cursor-pointer"
            wire:loading.attr="disabled"
        >
            Criar e entrar
        </flux:button>
    </form>
</div>
