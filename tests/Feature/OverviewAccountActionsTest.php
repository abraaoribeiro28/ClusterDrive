<?php

use App\Livewire\Overview;
use App\Models\ConnectedDrive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::put('storageTotals', [
        'totalAccounts' => 1,
        'totals' => ['limit' => 1000, 'usage' => 300, 'free' => 700],
        'drivesQuotas' => [],
    ]);

    Cache::put('driveFiles', []);
});

it('sincronizar descarta o cache e recalcula os totais', function () {
    Livewire::test(Overview::class)
        ->assertSet('totalStorageUsage', 300)
        ->call('sync')
        ->assertSet('totalStorageUsage', 0)
        ->assertSet('totalStorageQuota', 0);

    expect(Cache::get('storageTotals')['totalAccounts'])->toBe(0);
});

it('desconectar remove a conta, revoga o acesso e limpa o cache', function () {
    Http::fake();

    $drive = ConnectedDrive::create([
        'email' => 'teste@gmail.com',
        'access_token' => 'at',
        'refresh_token' => 'rt',
        'expires_in' => '3600',
        'color' => '#abcdef',
    ]);

    Cache::put("drive_token_{$drive->id}", 'at');

    Livewire::test(Overview::class)
        ->call('confirmDisconnect', $drive->id, $drive->email)
        ->assertSet('pendingDisconnect.email', 'teste@gmail.com')
        ->call('disconnect')
        ->assertSet('pendingDisconnect', null)
        ->assertDispatched('disconnect-done');

    expect(ConnectedDrive::count())->toBe(0)
        ->and(Cache::has("drive_token_{$drive->id}"))->toBeFalse();

    Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/revoke'
        && $request['token'] === 'rt');
});

it('desconectar sem confirmação não faz nada', function () {
    Http::fake();

    Livewire::test(Overview::class)->call('disconnect');

    Http::assertNothingSent();
});
