<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth as AuthFacade;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Login')]
class Auth extends Component
{
    #[Validate('required|string')]
    public string $username = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;

    public function login()
    {
        $this->validate();
        $this->ensureIsNotRateLimited();

        $user = User::with('client')->where('username', $this->username)->first();

        if (! $user || ! Hash::check($this->password, $user->password)) {
            RateLimiter::hit($this->throttleKey());
            $this->fail('Invalid username or password.');
        }

        // same rules as AuthController::accountError()
        if ($message = $this->accountError($user)) {
            $this->fail($message);
        }

        RateLimiter::clear($this->throttleKey());

        AuthFacade::login($user, $this->remember);
        session()->regenerate();

        return $this->redirectIntended('/dashboard', navigate: true);
    }

    /** Returns a message if this user may not sign in, otherwise null. */
    private function accountError(User $user): ?string
    {
        if (! $user->is_active) {
            return 'Your account is inactive.';
        }

        // platform admin has no client; everyone else needs an active, non-expired client
        if ($user->client_id) {
            $client = $user->client;

            if (! $client || ! $client->is_active) {
                return 'Your shop account is inactive.';
            }

            if ($client->expired_at && $client->expired_at->isPast()) {
                return 'Your subscription has expired.';
            }
        }

        return null;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['username' => $message]);
    }

    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        $this->fail("Too many login attempts. Try again in {$seconds} seconds.");
    }

    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->username) . '|' . request()->ip());
    }

    public function render()
    {
        return view('livewire.auth');
    }
}
