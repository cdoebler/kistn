<flux:modal name="about" class="max-w-sm" data-test="about-modal">
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">{{ config('app.name') }}</flux:heading>
            <flux:subheading>{{ __('Software package inventory & vulnerability monitor') }}</flux:subheading>
        </div>

        <dl class="divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
            @foreach ([
                __('Version') => config('app.version'),
                __('Author') => 'Christian Doebler',
                __('License') => 'MIT',
                __('Powered by') => 'Laravel '.app()->version().' · PHP '.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION,
            ] as $label => $value)
                <div class="flex justify-between gap-6 py-2">
                    <dt class="text-zinc-500 dark:text-zinc-400">{{ $label }}</dt>
                    <dd class="text-end">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="flex justify-end">
            <flux:modal.close>
                <flux:button variant="filled">{{ __('Close') }}</flux:button>
            </flux:modal.close>
        </div>
    </div>
</flux:modal>
