<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Setup;
use App\Models\User;
use App\Support\SetupToken;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => Storage::fake('local'));

it('manda para o setup enquanto não existe usuário', function () {
    $this->get('/dashboard')->assertRedirect(route('setup'));
    $this->get(route('login'))->assertRedirect(route('setup'));
    $this->get(route('setup'))->assertOk();
});

it('renderiza a tela de login quando já existe usuário', function () {
    User::factory()->create();

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Entrar')
        ->assertSee('Manter conectado');
});

it('recusa o setup sem o token correto', function () {
    SetupToken::issue();

    Livewire::test(Setup::class)
        ->set('token', 'token-errado')
        ->set('name', 'Dono')
        ->set('email', 'dono@exemplo.com')
        ->set('password', 'senha-bem-longa-1')
        ->set('password_confirmation', 'senha-bem-longa-1')
        ->call('create')
        ->assertHasErrors('token');

    expect(User::count())->toBe(0);
});

it('exige senha de 12 caracteres com letras e números', function () {
    SetupToken::issue();

    Livewire::test(Setup::class)
        ->set('token', SetupToken::current())
        ->set('name', 'Dono')
        ->set('email', 'dono@exemplo.com')
        ->set('password', 'curta1')
        ->set('password_confirmation', 'curta1')
        ->call('create')
        ->assertHasErrors('password');

    expect(User::count())->toBe(0);
});

it('cria o administrador, consome o token e fecha o setup', function () {
    $token = SetupToken::issue();

    Livewire::test(Setup::class)
        ->set('token', $token)
        ->set('name', 'Dono')
        ->set('email', 'dono@exemplo.com')
        ->set('password', 'senha-bem-longa-1')
        ->set('password_confirmation', 'senha-bem-longa-1')
        ->call('create')
        ->assertRedirect(route('dashboard.overview'));

    expect(User::count())->toBe(1)
        ->and(SetupToken::current())->toBeNull();

    $this->assertAuthenticated();

    // com o admin criado, a rota de setup some
    auth()->logout();
    $this->get(route('setup'))->assertRedirect(route('login'));
});

it('barra um segundo setup mesmo com token válido em mãos', function () {
    $token = SetupToken::issue();
    User::factory()->create();

    Livewire::test(Setup::class)
        ->set('token', $token)
        ->set('name', 'Invasor')
        ->set('email', 'invasor@exemplo.com')
        ->set('password', 'senha-bem-longa-1')
        ->set('password_confirmation', 'senha-bem-longa-1')
        ->call('create')
        ->assertForbidden();

    expect(User::count())->toBe(1);
});

it('entra com credenciais válidas', function () {
    User::factory()->create(['email' => 'dono@exemplo.com', 'password' => 'senha-bem-longa-1']);

    Livewire::test(Login::class)
        ->set('email', 'dono@exemplo.com')
        ->set('password', 'senha-bem-longa-1')
        ->call('login')
        ->assertRedirect(route('dashboard.overview'));

    $this->assertAuthenticated();
});

it('não revela se o e-mail existe e limpa a senha digitada', function () {
    User::factory()->create(['email' => 'dono@exemplo.com', 'password' => 'senha-bem-longa-1']);

    $inexistente = Livewire::test(Login::class)
        ->set('email', 'ninguem@exemplo.com')
        ->set('password', 'chute')
        ->call('login')
        ->assertHasErrors('email')
        ->assertSet('password', '');

    $senhaErrada = Livewire::test(Login::class)
        ->set('email', 'dono@exemplo.com')
        ->set('password', 'chute')
        ->call('login')
        ->assertHasErrors('email');

    expect($inexistente->errors()->first('email'))
        ->toBe($senhaErrada->errors()->first('email'));

    $this->assertGuest();
});

it('trava depois de 5 tentativas erradas', function () {
    Event::fake([Lockout::class]);

    User::factory()->create(['email' => 'dono@exemplo.com', 'password' => 'senha-bem-longa-1']);

    $component = Livewire::test(Login::class)->set('email', 'dono@exemplo.com');

    foreach (range(1, 5) as $i) {
        $component->set('password', 'chute')->call('login');
    }

    $component->set('password', 'senha-bem-longa-1')->call('login');

    expect($component->errors()->first('email'))->toContain('Muitas tentativas');

    $this->assertGuest();
    Event::assertDispatched(Lockout::class);
});

it('protege todas as rotas do painel', function () {
    User::factory()->create();

    collect([
        route('dashboard.overview'),
        route('dashboard.files'),
        route('files.download', [1, 'abc']),
        route('google.redirect'),
        route('google.callback'),
        '/',
        '/dashboard',
    ])->each(fn ($url) => $this->get($url)->assertRedirect(route('login')));

    $this->post(route('logout'))->assertRedirect(route('login'));
});

it('sai e invalida a sessão', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('envia os cabeçalhos de segurança', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('login'))
        ->assertRedirect(); // já logado, mas os headers vão junto

    $response = $this->actingAs(User::factory()->create())->get('/dashboard');

    expect($response->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Referrer-Policy'))->toBe('same-origin');
});

it('não cria usuário pelo seeder', function () {
    // trava contra alguém reintroduzir admin de credencial conhecida no seeder
    $this->artisan('db:seed')->assertSuccessful();

    expect(User::count())->toBe(0);
});
