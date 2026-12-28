@php
    $img = app(\App\Services\ImageUploadService::class);
    $logoUrl = fn($path) => $path ? $img->url($path) : null;
    $isPlatform = !$this->scopedClientId;
    $me = auth()->id();

    $input = 'w-full rounded-xl border-0 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 ring-1 ring-slate-200 placeholder:text-slate-400 transition
              focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500
              dark:bg-slate-800/60 dark:text-white dark:ring-white/10 dark:placeholder:text-slate-500 dark:focus:bg-slate-800';
    $label = 'mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300';
    $card = 'rounded-2xl p-4 ring-1 ring-slate-200/70 dark:ring-white/10 sm:p-5';
    $heading = 'mb-4 text-sm font-bold text-slate-900 dark:text-white';
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300',
        'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
        'slate' => 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
    ];
    $tiles = [
        [
            'key' => '',
            'label' => __('All users'),
            'value' => $stats['total'],
            'icon' => 'bi-people',
            'tone' => 'indigo',
        ],
        [
            'key' => '1',
            'label' => __('Active'),
            'value' => $stats['active'],
            'icon' => 'bi-check2-circle',
            'tone' => 'emerald',
        ],
        [
            'key' => '0',
            'label' => __('Inactive'),
            'value' => $stats['inactive'],
            'icon' => 'bi-pause-circle',
            'tone' => 'slate',
        ],
        [
            'key' => null,
            'label' => __('Master users'),
            'value' => $stats['masters'],
            'icon' => 'bi-shield-check',
            'tone' => 'amber',
        ],
    ];
    $initial = fn($u) => mb_strtoupper(mb_substr($u->name_en ?: $u->username, 0, 1));
    $avatar = fn($u, $size) => ($u->client_id === null
        ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900'
        : 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white') .
        ' ' .
        $size;
@endphp

<div class="space-y-5" x-data="{ toast: null, t: null, preview: null }"
    @notify.window="toast = $event.detail; clearTimeout(t); t = setTimeout(() => toast = null, 3500)">
    @include('livewire.admin.setting.users.partials.header')
    @include('livewire.admin.setting.users.partials.stats')

    {{-- Table card: search lives in the same card as the list --}}
    <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-slate-200/70 dark:bg-slate-900 dark:ring-white/10"
        x-data="{ closed: {} }">
        @include('livewire.admin.setting.users.partials.toolbar')

        @if ($users->isEmpty())
            @include('livewire.admin.setting.users.partials.empty')
        @else
            @if ($mode === 'client')
                @include('livewire.admin.setting.users.partials.by-client')
            @else
                @include('livewire.admin.setting.users.partials.table')
                @include('livewire.admin.setting.users.partials.mobile-cards')
            @endif

            <div class="border-t border-slate-100 bg-slate-50/40 p-4 dark:border-white/10 dark:bg-white/[0.01]">
                <x-pill-pagination :paginator="$users" />
            </div>
        @endif
    </div>

    @if ($showForm)
        @include('livewire.admin.setting.users.partials.form-modal')
    @endif

    @if ($confirmingDeleteId)
        @include('livewire.admin.setting.users.partials.delete-modal')
    @endif

    @include('livewire.admin.setting.users.partials.logo-preview')
</div>
