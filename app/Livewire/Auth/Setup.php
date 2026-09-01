<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Support\SetupToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::auth')]
class Setup extends Component
{
    public string $token = '';

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function create(): void
    {
        abort_if(User::exists(), 403);

        $this->validate([
            'token' => ['required', 'string'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Password::min(12)->letters()->numbers()],
        ]);

        if (! SetupToken::matches($this->token)) {
            $this->reset('token');

            throw ValidationException::withMessages([
                'token' => 'Token inválido. Rode `php artisan app:setup-token` para ver o atual.',
            ]);
        }

        $user = DB::transaction(function () {
            abort_if(User::lockForUpdate()->exists(), 403);

            return User::create([
                'name' => $this->name,
                'email' => $this->email,
                'password' => $this->password,
            ]);
        });

        SetupToken::clear();

        Auth::login($user);

        session()->regenerate();

        $this->redirect(route('dashboard.overview'));
    }

    public function render(): View
    {
        return view('livewire.auth.setup');
    }
}
