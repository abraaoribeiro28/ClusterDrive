<?php

use App\Models\User;
use App\Support\SetupToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Mechanisms\HandleRequests\HandleRequests;

uses(RefreshDatabase::class);

beforeEach(fn () => Storage::fake('local'));

it('cria o administrador pelo endpoint do Livewire, como o navegador faz', function () {
    $token = SetupToken::issue();

    $html = $this->get(route('setup'))->assertOk()->getContent();

    preg_match('/wire:snapshot="([^"]+)"/', $html, $matches);

    $response = $this->withHeader('X-Livewire', '1')->postJson(
        app(HandleRequests::class)->getUpdateUri(),
        [
            'components' => [[
                'snapshot' => html_entity_decode($matches[1], ENT_QUOTES),
                'updates' => [
                    'token' => $token,
                    'name' => 'Dono',
                    'email' => 'dono@exemplo.com',
                    'password' => 'senha-bem-longa-1',
                    'password_confirmation' => 'senha-bem-longa-1',
                ],
                'calls' => [['method' => 'create', 'params' => [], 'path' => '']],
            ]],
        ],
    );

    $response->assertOk();

    expect($response->json('components.0.effects.redirect'))->toBe(route('dashboard.overview'));

    expect(User::where('email', 'dono@exemplo.com')->exists())->toBeTrue()
        ->and(SetupToken::current())->toBeNull();

    $this->assertAuthenticated();
});

it('devolve o erro de token errado em vez de recarregar a página', function () {
    SetupToken::issue();

    $html = $this->get(route('setup'))->assertOk()->getContent();

    preg_match('/wire:snapshot="([^"]+)"/', $html, $matches);

    $response = $this->withHeader('X-Livewire', '1')->postJson(
        app(HandleRequests::class)->getUpdateUri(),
        [
            'components' => [[
                'snapshot' => html_entity_decode($matches[1], ENT_QUOTES),
                'updates' => [
                    'token' => 'token-errado',
                    'name' => 'Dono',
                    'email' => 'dono@exemplo.com',
                    'password' => 'senha-bem-longa-1',
                    'password_confirmation' => 'senha-bem-longa-1',
                ],
                'calls' => [['method' => 'create', 'params' => [], 'path' => '']],
            ]],
        ],
    );

    $response->assertOk();

    expect($response->json('components.0.effects.redirect'))->toBeNull()
        ->and($response->json('components.0.effects.html'))->toContain('Token inválido')
        ->and($response->json('components.0.snapshot'))->toContain('dono@exemplo.com');

    expect(User::count())->toBe(0);
});
