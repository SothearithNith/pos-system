<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithAlerts;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth as AuthFacade;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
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
        if ($this->isRateLimited()) {
            return;
        }

        $user = User::with('client.plan')
            ->where('username', $this->username)
            ->first();

        if (! $user || ! Hash::check($this->password, $user->password)) {
            RateLimiter::hit($this->throttleKey());
            $this->reset('password');
            $this->alert('error', __('Login failed'), __('Wrong username or password.'));

            return;
        }

        if ($message = $this->accountError($user)) {
            $this->reset('password');
            $this->alert('warning', __('Login restricted'), $message);

            return;
        }

        RateLimiter::clear($this->throttleKey());

        AuthFacade::login($user, $this->remember);
        session()->regenerate();

        $this->toast('success', __('Login successful.'));

        return $this->redirectIntended('/admin/dashboard', navigate: true);
    }

    /** Returns why this user may not sign in, or null if they may. */
    private function accountError(User $user): ?string
    {
        if (! $user->is_active) {
            return __('Your account is inactive.');
        }

        // Platform admin has no client, so there is no plan to check.
        if (! $user->client_id) {
            return null;
        }

        $client = $user->client;

        if (! $client || ! $client->is_active) {
            return __('Your shop account is inactive.');
        }

        if (! $client->plan || ! $client->plan->is_active) {
            return __('Your shop has no active plan.');
        }

        // Valid through the whole expiry day. Empty means no expiry.
        if ($client->plan_expires_at
            && Carbon::parse($client->plan_expires_at)->endOfDay()->isPast()) {
            return __('Your subscription has expired.');
        }

        return null;
    }

    protected function isRateLimited(): bool
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return false;
        }

        $this->alert('error', __('Too many attempts'), __('Try again in :seconds seconds.', [
            'seconds' => RateLimiter::availableIn($this->throttleKey()),
        ]));

        return true;
    }

    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->username).'|'.request()->ip());
    }

    public function render()
    {
        return view('livewire.auth');
    }
}
