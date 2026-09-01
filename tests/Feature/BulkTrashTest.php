<?php

use App\Livewire\Files;
use App\Models\ConnectedDrive;
use App\Services\DriveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::put('storageTotals', ['drivesQuotas' => []]);

    $this->drive = ConnectedDrive::create([
        'email' => 'conta@gmail.com',
        'access_token' => 'token',
        'refresh_token' => 'refresh',
        'expires_in' => 3600,
        'color' => 'hsl(0, 70%, 50%)',
    ]);

    Cache::put('driveFiles', collect(['a', 'b', 'c'])->map(fn ($id) => [
        'id' => $id, 'name' => "arquivo-{$id}.pdf", 'ext' => 'PDF', 'size' => '1 MB', 'size_bytes' => 1048576,
        'modified' => '15 ago 2026', 'modified_at' => now()->getTimestamp(), 'link' => '#',
        'thumb' => null, 'mime' => 'application/pdf',
        'drive_id' => $this->drive->id, 'email' => 'conta@gmail.com', 'color' => 'hsl(0, 70%, 50%)',
    ])->all());
});

it('exclui todos os arquivos selecionados', function () {
    $trashed = [];

    $this->mock(DriveService::class, function ($mock) use (&$trashed) {
        $mock->shouldReceive('listFiles')->andReturn(Cache::get('driveFiles'));
        $mock->shouldReceive('getStorageTotals')->andReturn(['drivesQuotas' => []]);
        $mock->shouldReceive('trashFiles')->andReturnUsing(function ($files) use (&$trashed) {
            $trashed = array_keys($files);

            return [];
        });
    });

    Livewire::test(Files::class)
        ->call('toggleSelect', 'a', $this->drive->id)
        ->call('toggleSelect', 'b', $this->drive->id)
        ->assertCount('selected', 2)
        ->call('confirmTrashSelected')
        ->call('trash')
        ->assertSet('selected', [])
        ->assertSet('trashError', '');

    expect($trashed)->toBe(['a', 'b']);
});

it('mantém selecionado o arquivo que falhou e avisa', function () {
    $this->mock(DriveService::class, function ($mock) {
        $mock->shouldReceive('listFiles')->andReturn(Cache::get('driveFiles'));
        $mock->shouldReceive('getStorageTotals')->andReturn(['drivesQuotas' => []]);
        $mock->shouldReceive('trashFiles')->andReturn(['b']);
    });

    Livewire::test(Files::class)
        ->call('toggleSelect', 'a', $this->drive->id)
        ->call('toggleSelect', 'b', $this->drive->id)
        ->call('confirmTrashSelected')
        ->call('trash')
        ->assertSet('selected', ['b' => $this->drive->id])
        ->assertSet('trashError', '1 arquivo não pôde ser excluído.');
});

it('segundo clique tira o arquivo da seleção', function () {
    Livewire::test(Files::class)
        ->call('toggleSelect', 'a', $this->drive->id)
        ->call('toggleSelect', 'a', $this->drive->id)
        ->assertSet('selected', []);
});

it('exclui em paralelo, em lotes de 20', function () {
    Cache::put("drive_token_{$this->drive->id}", 'token-valido');

    Http::fake([
        'www.googleapis.com/drive/v3/files/arquivo-9' => Http::response(['error' => 'nao encontrado'], 404),
        'www.googleapis.com/drive/v3/files/*' => Http::response(['id' => 'ok']),
    ]);

    $files = collect(range(0, 24))->mapWithKeys(fn ($i) => ["arquivo-{$i}" => $this->drive])->all();

    $failed = app(DriveService::class)->trashFiles($files);

    expect($failed)->toBe(['arquivo-9']);
    Http::assertSentCount(25);
});

it('shift+clique marca o intervalo na ordem exibida', function () {
    $this->mock(DriveService::class, function ($mock) {
        $mock->shouldReceive('listFiles')->andReturn(Cache::get('driveFiles'));
        $mock->shouldReceive('getStorageTotals')->andReturn(['drivesQuotas' => []]);
    });

    Livewire::test(Files::class)
        ->set('sort', 'name')
        ->set('direction', 'asc')
        ->call('toggleSelect', 'a', $this->drive->id)
        ->call('toggleSelect', 'c', $this->drive->id, true)
        ->assertSet('selected', [
            'a' => $this->drive->id,
            'b' => $this->drive->id,
            'c' => $this->drive->id,
        ]);
});

it('shift sem clique anterior só marca o arquivo clicado', function () {
    $this->mock(DriveService::class, function ($mock) {
        $mock->shouldReceive('listFiles')->andReturn(Cache::get('driveFiles'));
        $mock->shouldReceive('getStorageTotals')->andReturn(['drivesQuotas' => []]);
    });

    Livewire::test(Files::class)
        ->call('toggleSelect', 'b', $this->drive->id, true)
        ->assertSet('selected', ['b' => $this->drive->id]);
});
