<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(fn () => test()->actingAs(User::factory()->create()));

it('busca do header cai na tela de arquivos já filtrada', function () {
    Cache::put('storageTotals', [
        'totalAccounts' => 1,
        'totals' => ['limit' => 1000, 'usage' => 300, 'free' => 700],
        'drivesQuotas' => ['conta@gmail.com' => [
            'color' => 'hsl(0, 70%, 50%)', 'percent_used_individually' => 30, 'percent_used_total' => 30,
            'formated' => ['limit' => '1 KB', 'usage' => '300 B', 'free' => '700 B'],
        ]],
    ]);

    Cache::put('driveFiles', [
        [
            'id' => 'a', 'name' => 'contrato.pdf', 'ext' => 'PDF', 'size' => '1 MB', 'size_bytes' => 1048576,
            'modified' => '15 ago 2026', 'modified_at' => now()->getTimestamp(), 'link' => '#',
            'drive_id' => 1, 'email' => 'conta@gmail.com', 'color' => 'hsl(0, 70%, 50%)',
        ],
        [
            'id' => 'b', 'name' => 'ferias.mp4', 'ext' => 'MP4', 'size' => '2 MB', 'size_bytes' => 2097152,
            'modified' => '14 ago 2026', 'modified_at' => now()->subDay()->getTimestamp(), 'link' => '#',
            'drive_id' => 1, 'email' => 'conta@gmail.com', 'color' => 'hsl(0, 70%, 50%)',
        ],
    ]);

    $this->get(route('dashboard.files', ['q' => 'contrato']))
        ->assertOk()
        ->assertSee('contrato.pdf')
        ->assertDontSee('ferias.mp4');
});
