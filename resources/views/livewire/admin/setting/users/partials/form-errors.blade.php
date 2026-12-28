@if ($errors->any())
    <div role="alert"
        class="rounded-2xl bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">
        <p class="font-semibold"><i class="bi bi-exclamation-triangle"></i>
            {{ __('Please fix these before saving:') }}</p>
        <ul class="mt-1 list-inside list-disc text-xs">
            @foreach ($errors->all() as $message)
                <li>{{ __($message) }}</li>
            @endforeach
        </ul>
    </div>
@endif
