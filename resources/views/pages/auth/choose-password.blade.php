<x-layouts::auth :title="__('Choose your password')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Choose your password')" :description="__('Welcome! Replace the password from our email with one only you know.')" />

        <form method="POST" action="{{ route('password.choose.store') }}" class="flex flex-col gap-6" onsubmit="if (this.dataset.sent) return false; this.dataset.sent = '1'; setTimeout(() => delete this.dataset.sent, 8000)">
            @csrf

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <!-- Confirm Password -->
            <flux:input
                name="password_confirmation"
                :label="__('Confirm password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Confirm password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <flux:text class="text-sm">{{ __('Use at least 12 characters, with a capital letter, a small letter, a number and a symbol.') }}</flux:text>

            <flux:button type="submit" variant="primary" class="w-full" data-test="choose-password-button">
                {{ __('Save and continue') }}
            </flux:button>
        </form>
    </div>
</x-layouts::auth>
