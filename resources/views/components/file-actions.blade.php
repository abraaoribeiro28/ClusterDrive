@props(['file', 'buttonClass' => ''])

@php
    $triggerClass = trim('cursor-pointer '.$buttonClass);
@endphp

<flux:dropdown position="bottom" align="end">
    <flux:button size="xs" variant="ghost" square icon="ellipsis-horizontal" :class="$triggerClass" />

    <flux:menu>
        <flux:menu.item icon="arrow-down-tray" href="{{ route('files.download', [$file['drive_id'], $file['id']]) }}">
            Baixar
        </flux:menu.item>
        <flux:menu.item icon="arrow-top-right-on-square" href="{{ $file['link'] }}" target="_blank">
            Abrir no Drive
        </flux:menu.item>

        <flux:menu.separator />

        <flux:menu.item
            icon="trash"
            variant="danger"
            wire:click="confirmTrash({{ $file['drive_id'] }}, {{ Js::from($file['id']) }}, {{ Js::from($file['name']) }})"
        >
            Excluir
        </flux:menu.item>
    </flux:menu>
</flux:dropdown>
