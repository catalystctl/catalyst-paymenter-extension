{{-- ── Catalyst Obsidian Login ── --}}
<div class="app-shell relative flex min-h-[100dvh] items-center justify-center px-4 font-sans">
    <div class="w-full max-w-md">
        <div class="rounded-xl border border-neutral bg-background-secondary shadow-surface-light dark:shadow-surface-dark">
            <div class="px-5 py-7 sm:px-6 sm:py-8">
                {{-- Header --}}
                <div class="flex flex-col items-center text-center">
                    <x-logo class="h-12 w-12" />
                    <span class="mt-2 text-sm font-semibold uppercase tracking-widest text-muted">
                        {{ config('app.name') }} Panel
                    </span>
                    <h1 class="mt-6 font-display text-2xl font-bold text-base">
                        {{ __('auth.sign_in_title') }}
                    </h1>
                    <p class="mt-2 text-sm text-muted">
                        {{ __('auth.sign_in_to_your_account') }}
                    </p>
                </div>

                {{-- Form --}}
                <form class="mt-6 space-y-4" wire:submit="submit" id="login">
                    <div class="space-y-2">
                        <label for="email" class="text-sm font-medium text-base">
                            {{ __('general.input.email') }}
                        </label>
                        <input type="email" id="email" name="email" wire:model="email"
                            class="flex h-9 w-full rounded-lg border border-neutral bg-background px-3 py-2 text-sm text-base ring-offset-background transition-colors placeholder:text-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 focus-visible:ring-offset-1 focus-visible:border-primary"
                            placeholder="{{ __('general.input.email_placeholder') }}" required autocomplete="username" />
                        @error('email')
                        <p class="text-xs text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label for="password" class="text-sm font-medium text-base">
                                {{ __('general.input.password') }}
                            </label>
                            <a href="{{ route('password.request') }}"
                                class="text-xs font-medium text-primary transition-all duration-300 hover:text-primary/80 dark:text-primary-400 dark:hover:text-primary-300">
                                {{ __('auth.forgot_password') }}
                            </a>
                        </div>
                        <input type="password" id="password" name="password" wire:model="password"
                            class="flex h-9 w-full rounded-lg border border-neutral bg-background px-3 py-2 text-sm text-base ring-offset-background transition-colors placeholder:text-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 focus-visible:ring-offset-1 focus-visible:border-primary"
                            placeholder="{{ __('general.input.password_placeholder') }}" required autocomplete="current-password" />
                        @error('password')
                        <p class="text-xs text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center gap-2">
                        <x-form.checkbox name="remember" label="Remember me" wire:model="remember" />
                    </div>

                    <x-captcha :form="'login'" />

                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 w-full whitespace-nowrap rounded-lg bg-primary text-inverted text-sm font-medium h-9 px-4 py-2 shadow-sm transition-all duration-200 hover:bg-primary/80 active:bg-primary/70 cursor-pointer disabled:pointer-events-none disabled:opacity-50">
                        @if (isset($type) && $type === 'submit')
                        <div role="status" wire:loading>
                            <svg class="animate-spin size-4" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span class="sr-only">Loading...</span>
                        </div>
                        <div wire:loading.remove>
                        @endif
                        {{ __('auth.sign_in') }}
                        @if (isset($type) && $type === 'submit')
                        </div>
                        @endif
                    </button>

                    @if (config('settings.oauth_github') || config('settings.oauth_google') || config('settings.oauth_discord'))
                    <div class="flex flex-col items-center mt-4">
                        <div class="my-5 flex items-center w-full">
                            <span aria-hidden="true" class="h-px grow bg-neutral"></span>
                            <span class="rounded-full px-3 py-1 text-xs font-medium bg-background-secondary text-muted border border-neutral">
                                {{ __('auth.or_sign_in_with') }}
                            </span>
                            <span aria-hidden="true" class="h-px grow bg-neutral"></span>
                        </div>
                        <div class="flex flex-row flex-wrap justify-center mt-2 gap-4">
                            @foreach (['github', 'google', 'discord'] as $provider)
                            @if (config('settings.oauth_' . $provider))
                            <a href="{{ route('oauth.redirect', $provider) }}"
                                class="flex items-center justify-center px-4 h-10 border border-neutral rounded-lg text-base hover:border-primary/30 hover:bg-primary/5 transition-all duration-200">
                                <img src="/assets/images/{{ $provider }}-dark.svg" alt="{{ $provider }}" class="size-5 mr-2">
                                {{ __(ucfirst($provider)) }}
                            </a>
                            @endif
                            @endforeach
                        </div>
                    </div>
                    @endif

                    @if(!config('settings.registration_disabled', false))
                    <div class="text-muted text-center py-2 mt-6 text-sm">
                        {{ __('auth.dont_have_account') }}
                        <a class="text-sm text-primary hover:text-primary/80 font-medium transition-colors" href="{{ route('register') }}" wire:navigate>
                            {{ __('auth.sign_up') }}
                        </a>
                    </div>
                    @endif
                </form>
            </div>
        </div>
    </div>
</div>
