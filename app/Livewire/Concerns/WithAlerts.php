<?php

namespace App\Livewire\Concerns;

trait WithAlerts
{
    /** Small corner message. $type: success | error | warning | info */
    protected function toast(string $type, string $message): void
    {
        $this->dispatch('swal:toast', type: $type, message: $message);
    }

    /** Centered dialog with an OK button. */
    protected function alert(string $type, string $title, string $text = ''): void
    {
        $this->dispatch(
            'swal:alert',
            type: $type,
            title: $title,
            text: $text,
            confirmText: __('OK'),
        );
    }

    /**
     * Ask before doing something. If the user confirms, Livewire fires $event
     * with $params, and a method marked #[On($event)] runs.
     */
    protected function confirm(string $event, string $title, string $text = '', array $params = [], bool $danger = false): void
    {
        $this->dispatch(
            'swal:confirm',
            event: $event,
            params: $params,
            title: $title,
            text: $text,
            danger: $danger,
            confirmText: $danger ? __('Yes, delete') : __('Yes, continue'),
            cancelText: __('Cancel'),
        );
    }
}
