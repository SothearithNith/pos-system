<?php

namespace App\Livewire;

use App\Models\User;
use App\Livewire\Concerns\WithAlerts;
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
    use WithAlerts;

    #[Validate('required|string')]
    public string $username = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;

    public function login()
    {
        $this->validate();

        $this->ensureIsNotRateLimited();

        $user = User::with('client')
            ->where('username', $this->username)
            ->first();

        // Invalid username or password
        if (! $user || ! Hash::check($this->password, $user->password)) {
            RateLimiter::hit($this->throttleKey());

            $this->alert(
                'error',
                __('Login failed'),
                __('Wrong username or password.')
            );

            return;
        }

        // Check account status
        if ($message = $this->accountError($user)) {
            $this->alert(
                'warning',
                __('Login restricted'),
                __($message)
            );

            return;
        }

        // Successful login
        RateLimiter::clear($this->throttleKey());

        AuthFacade::login($user, $this->remember);

        session()->regenerate();

        $this->toast(
            'success',
            __('Login successful.')
        );

        return $this->redirectIntended('/admin/dashboard', navigate: true);
    }

    private function accountError(User $user): ?string
    {
        if (! $user->is_active) {
            return 'Your account is inactive.';
        }

        // Platform admin has no client.
        // Other users need an active, non-expired client.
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

    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        $this->alert(
            'error',
            __('Too many attempts'),
            __("Try again in :seconds seconds.", [
                'seconds' => $seconds
            ])
        );

        // Stop login processing.
        throw ValidationException::withMessages([
            'username' => __("Try again in :seconds seconds.", [
                'seconds' => $seconds
            ])
        ]);
    }

    protected function throttleKey(): string
    {
        return Str::transliterate(
            Str::lower($this->username) . '|' . request()->ip()
        );
    }

    public function render()
    {
        return view('livewire.auth');
    }
}
