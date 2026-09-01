<?php

use App\Livewire\Overview;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

beforeEach(function () {
    Cache::put('storageTotals', [
        'totalAccounts' => 1,
        'totals' => ['limit' => 1000, 'usage' => 300, 'free' => 700],
        'drivesQuotas' => [],
    ]);
});

it('agrupa a ocupação por tipo e lista a atividade recente', function () {
    Cache::put('driveFiles', [
        [
            'name' => 'ferias.mp4', 'ext' => 'MP4', 'size_bytes' => 3 * 1024 * 1024,
            'modified_at' => now()->subMinutes(5)->getTimestamp(), 'color' => 'hsl(0, 70%, 50%)',
        ],
        [
            'name' => 'trailer.mkv', 'ext' => 'MKV', 'size_bytes' => 1 * 1024 * 1024,
            'modified_at' => now()->subHour()->getTimestamp(), 'color' => 'hsl(120, 70%, 50%)',
        ],
        [
            'name' => 'contrato.pdf', 'ext' => 'PDF', 'size_bytes' => 1 * 1024 * 1024,
            'modified_at' => now()->subDay()->getTimestamp(), 'color' => 'hsl(240, 70%, 50%)',
        ],
        [
            'name' => 'sem-tamanho.xyz', 'ext' => 'XYZ', 'size_bytes' => 0,
            'modified_at' => now()->subDays(2)->getTimestamp(), 'color' => 'hsl(300, 70%, 50%)',
        ],
    ]);

    Livewire::test(Overview::class)
        // MP4 + MKV somam 4 MB (80%) e vêm antes de Documentos, 1 MB (20%)
        ->assertViewHas('usageByType', [
            ['label' => 'Vídeos', 'value' => '4,0 MB', 'percent' => 80.0, 'color' => 'oklch(0.55 0.16 292)'],
            ['label' => 'Documentos', 'value' => '1,0 MB', 'percent' => 20.0, 'color' => 'oklch(0.58 0.13 195)'],
        ])
        // tipos sem bytes não viram barra
        ->assertViewHas('usageByType', fn ($types) => ! collect($types)->contains('label', 'Outros'))
        // atividade mantém a ordem do listFiles (mais recente primeiro)
        ->assertViewHas('recentActivity', fn ($events) => count($events) === 4
            && $events[0]['text'] === 'ferias.mp4'
            && $events[0]['color'] === 'hsl(0, 70%, 50%)'
            && $events[0]['time'] !== '');
});

it('não quebra sem arquivos', function () {
    Cache::put('driveFiles', []);

    Livewire::test(Overview::class)
        ->assertViewHas('usageByType', [])
        ->assertViewHas('recentActivity', [])
        ->assertSee('Nenhuma atividade recente.');
});
