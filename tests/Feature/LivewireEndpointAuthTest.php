<?php

use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use Livewire\Mechanisms\PersistentMiddleware\PersistentMiddleware;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::put('storageTotals', [
        'totalAccounts' => 0,
        'totals' => ['limit' => 0, 'usage' => 0, 'free' => 0],
        'drivesQuotas' => [],
    ]);

    Cache::put('driveFiles', []);
});

it('recusa ação de componente vinda de quem não está logado', function () {
    $user = User::factory()->create();

    $html = $this->actingAs($user)->get(route('dashboard.overview'))->assertOk()->getContent();

    expect($html)->toMatch('/wire:snapshot="/');

    preg_match('/wire:snapshot="([^"]+)"/', $html, $matches);

    $snapshot = html_entity_decode($matches[1], ENT_QUOTES);

    auth()->logout();
    session()->flush();

    $this->withHeader('X-Livewire', '1')->postJson(app(HandleRequests::class)->getUpdateUri(), [
        'components' => [[
            'snapshot' => $snapshot,
            'updates' => [],
            'calls' => [['method' => 'sync', 'params' => [], 'path' => '']],
        ]],
    ])->assertUnauthorized();
});

it('mantém o Authenticate na lista de middleware persistente do Livewire', function () {
    expect(app(PersistentMiddleware::class)->getPersistentMiddleware())
        ->toContain(Authenticate::class);
});
