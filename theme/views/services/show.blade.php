{{--
    CATALYST OBSIDIAN — Service Detail Page
    Uses CSS custom properties from the theme so colors sync with Catalyst.
--}}
<div style="display:flex;flex-direction:column;gap:2rem">

    {{-- ── Breadcrumb ── --}}
    <nav style="display:flex;align-items:center;gap:0.5rem;font-size:0.875rem;color:hsl(var(--color-muted))">
        <a href="{{ url('/') }}" wire:navigate style="color:inherit;text-decoration:none" onmouseover="this.style.color='hsl(var(--color-base))'" onmouseout="this.style.color='inherit'">{{ __('Home') }}</a>
        <svg style="width:0.875rem;height:0.875rem" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
        <a href="{{ route('services') }}" wire:navigate style="color:inherit;text-decoration:none" onmouseover="this.style.color='hsl(var(--color-base))'" onmouseout="this.style.color='inherit'">{{ __('Services') }}</a>
        <svg style="width:0.875rem;height:0.875rem" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
        <span style="color:hsl(var(--color-base))">{{ $service->product->name }}</span>
    </nav>

    {{-- ── Outstanding Invoice Banner ── --}}
    @php
        $invoice = $service->invoices()->where('status', 'pending')->first();
    @endphp
    @if($invoice)
    <div style="display:flex;align-items:center;gap:0.75rem;padding:1rem 1.25rem;border-radius:0.75rem;border:1px solid hsl(var(--color-warning) / 0.3);background:hsl(var(--color-warning) / 0.08)">
        <svg style="width:1.25rem;height:1.25rem;color:hsl(var(--color-warning));flex-shrink:0" viewBox="0 0 24 24" fill="currentColor"><path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/></svg>
        <p style="font-size:0.875rem;color:hsl(var(--color-base));margin:0">
            {{ __('services.outstanding_invoice') }}
            <a href="{{ route('invoices.show', $invoice) }}" style="color:hsl(var(--color-warning));text-decoration:underline;text-underline-offset:2px">{{ __('services.view_and_pay') }}</a>.
        </p>
    </div>
    @endif

    {{-- ── Product Header ── --}}
    <div style="display:flex;flex-direction:column;gap:0.5rem">
        <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap">
            <h1 style="font-size:1.75rem;font-weight:700;color:hsl(var(--color-base));margin:0">{{ $service->product->name }}</h1>
            @php
                $statusColor = $service->status == 'active' ? 'var(--color-success)' : (($service->status == 'suspended' || $service->status == 'cancelled') ? 'var(--color-error)' : 'var(--color-warning)');
                $statusLabel = ($service->cancellation && $service->status == 'active') ? __('services.statuses.cancellation_pending') : __('services.statuses.' . $service->status);
            @endphp
            <span style="display:inline-flex;align-items:center;gap:0.375rem;padding:0.25rem 0.75rem;border-radius:9999px;font-size:0.75rem;font-weight:500;background:hsl({{ $statusColor }} / 0.1);color:hsl({{ $statusColor }})">
                <span style="width:0.375rem;height:0.375rem;border-radius:50%;background:hsl({{ $statusColor }});flex-shrink:0"></span>
                {{ $statusLabel }}
            </span>
        </div>
        <p style="font-size:0.875rem;color:hsl(var(--color-muted));margin:0">
            {{ $service->product->category->name }}
            @if(in_array($service->plan->type, ['recurring']))
             · {{ __('services.every_period', [
                'period' => $service->plan->billing_period > 1 ? $service->plan->billing_period : '',
                'unit' => trans_choice(__('services.billing_cycles.' . $service->plan->billing_unit), $service->plan->billing_period)
            ]) }}
            @endif
        </p>
    </div>

    {{-- ── Server Info Card (extension fields) ── --}}
    @if(count($fields) > 0)
    <div class="theme-card" style="border:1px solid hsl(var(--color-neutral) / 0.5);border-radius:0.75rem;background:hsl(var(--color-card));overflow:hidden">
        <div style="padding:1.25rem 1.5rem;border-bottom:1px solid hsl(var(--color-neutral) / 0.5)">
            <h2 style="font-size:0.875rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:hsl(var(--color-muted));margin:0">{{ __('Server Details') }}</h2>
        </div>
        <div style="padding:1.25rem 1.5rem">
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:1.25rem">
                @foreach ($fields as $field)
                <div style="display:flex;flex-direction:column;gap:0.25rem">
                    <span style="font-size:0.75rem;color:hsl(var(--color-muted));text-transform:uppercase;letter-spacing:0.04em">{{ $field['label'] }}</span>
                    <span style="font-size:0.9375rem;font-weight:600;color:hsl(var(--color-base));{{ strtolower(str_replace(' ', '_', $field['label'])) == 'server_address' ? 'font-family:monospace,monospace;font-variant-numeric:tabular-nums' : '' }}">{{ $field['text'] }}</span>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    {{-- ── Billing & Product Info ── --}}
    <div class="theme-card" style="border:1px solid hsl(var(--color-neutral) / 0.5);border-radius:0.75rem;background:hsl(var(--color-card));overflow:hidden">
        <div style="padding:1.25rem 1.5rem;border-bottom:1px solid hsl(var(--color-neutral) / 0.5)">
            <h2 style="font-size:0.875rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:hsl(var(--color-muted));margin:0">{{ __('services.product_details') }}</h2>
        </div>
        <div style="padding:1.25rem 1.5rem">
            <div style="display:flex;flex-direction:column;gap:0.875rem">
                <div style="display:flex;align-items:center;justify-content:space-between">
                    <span style="font-size:0.875rem;color:hsl(var(--color-muted))">{{ __('Product') }}</span>
                    <span style="font-size:0.875rem;font-weight:600;color:hsl(var(--color-base))">{{ $service->product->name }}</span>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between">
                    <span style="font-size:0.875rem;color:hsl(var(--color-muted))">{{ __('Plan') }}</span>
                    <span style="font-size:0.875rem;font-weight:600;color:hsl(var(--color-base))">{{ $service->plan->name }}</span>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between">
                    <span style="font-size:0.875rem;color:hsl(var(--color-muted))">{{ __('Price') }}</span>
                    <span style="font-size:0.9375rem;font-weight:700;color:hsl(var(--color-primary))">{{ $service->formattedPrice }}</span>
                </div>
                @if($service->plan->type == 'recurring')
                <div style="display:flex;align-items:center;justify-content:space-between">
                    <span style="font-size:0.875rem;color:hsl(var(--color-muted))">{{ __('Billing Cycle') }}</span>
                    <span style="font-size:0.875rem;font-weight:600;color:hsl(var(--color-base))">{{ __('services.every_period', [
                        'period' => $service->plan->billing_period > 1 ? $service->plan->billing_period : '',
                        'unit' => trans_choice(__('services.billing_cycles.' . $service->plan->billing_unit), $service->plan->billing_period)
                    ]) }}</span>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between">
                    <span style="font-size:0.875rem;color:hsl(var(--color-muted))">{{ __('Next Due') }}</span>
                    <span style="font-size:0.875rem;font-weight:600;color:hsl(var(--color-base))">{{ $service->expires_at ? $service->expires_at->format('M d, Y') : 'N/A' }}</span>
                </div>
                @endif
                <div style="display:flex;align-items:center;justify-content:space-between">
                    <span style="font-size:0.875rem;color:hsl(var(--color-muted))">{{ __('Status') }}</span>
                    <span style="font-size:0.875rem;font-weight:600;color:hsl({{ $statusColor }})">{{ $statusLabel }}</span>
                </div>
                @include('services.partials.billing-agreement')
            </div>
        </div>
    </div>

    {{-- ── Actions ── --}}
    @if($service->cancellable || $service->upgradable || count($buttons) > 0)
    <div class="theme-card" style="border:1px solid hsl(var(--color-neutral) / 0.5);border-radius:0.75rem;background:hsl(var(--color-card));overflow:hidden">
        <div style="padding:1.25rem 1.5rem;border-bottom:1px solid hsl(var(--color-neutral) / 0.5)">
            <h2 style="font-size:0.875rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:hsl(var(--color-muted));margin:0">{{ __('Actions') }}</h2>
        </div>
        <div style="padding:1.25rem 1.5rem">
            <div style="display:flex;flex-wrap:wrap;gap:0.625rem">

                {{-- Extension buttons (Open Panel, etc.) --}}
                @foreach ($buttons as $button)
                @if (isset($button['function']))
                <button wire:click="goto('{{ $button['function'] }}')"
                    class="theme-btn-primary"
                    style="display:inline-flex;align-items:center;gap:0.5rem;border-radius:0.5rem;background:hsl(var(--color-primary));padding:0.625rem 1.25rem;font-size:0.8125rem;font-weight:600;color:hsl(var(--color-inverted));border:none;cursor:pointer;transition:opacity 0.15s"
                    onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                    <svg style="width:1rem;height:1rem" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                    {{ $button['label'] }}
                </button>
                @else
                <a href="{{ $button['url'] }}" @if(!empty($button['target'])) target="{{ $button['target'] }}" @endif @if(($button['target'] ?? null) === '_blank') rel="noopener noreferrer" @endif
                    class="theme-btn-primary"
                    style="display:inline-flex;align-items:center;gap:0.5rem;border-radius:0.5rem;background:hsl(var(--color-primary));padding:0.625rem 1.25rem;font-size:0.8125rem;font-weight:600;color:hsl(var(--color-inverted));text-decoration:none;transition:opacity 0.15s"
                    onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                    <svg style="width:1rem;height:1rem" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                    {{ $button['label'] }}
                </a>
                @endif
                @endforeach

                {{-- Upgrade --}}
                @if($service->upgradable)
                <a href="{{ route('services.upgrade', $service->id) }}"
                    class="theme-btn-outline"
                    style="display:inline-flex;align-items:center;gap:0.5rem;border-radius:0.5rem;border:1px solid hsl(var(--color-neutral) / 0.5);padding:0.625rem 1.25rem;font-size:0.8125rem;font-weight:600;color:hsl(var(--color-base));text-decoration:none;background:transparent;transition:background 0.15s"
                    onmouseover="this.style.background='hsl(var(--color-surface2) / 0.5)'" onmouseout="this.style.background='transparent'">
                    <svg style="width:1rem;height:1rem" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18"/></svg>
                    {{ __('services.upgrade') }}
                </a>
                @endif
                @if($service->upgrade()->where('status', 'pending')->exists())
                <span style="display:inline-flex;align-items:center;gap:0.5rem;border-radius:0.5rem;border:1px solid hsl(var(--color-neutral) / 0.5);padding:0.625rem 1.25rem;font-size:0.8125rem;font-weight:600;color:hsl(var(--color-muted));cursor:not-allowed">
                    <svg style="width:1rem;height:1rem" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ __('services.upgrade_pending') }}
                </span>
                @endif

                {{-- Cancel --}}
                @if($service->cancellable)
                <button wire:click="$set('showCancel', true)"
                    class="theme-btn-danger"
                    style="display:inline-flex;align-items:center;gap:0.5rem;border-radius:0.5rem;border:1px solid hsl(var(--color-error) / 0.3);padding:0.625rem 1.25rem;font-size:0.8125rem;font-weight:600;color:hsl(var(--color-error));background:transparent;cursor:pointer;transition:background 0.15s"
                    onmouseover="this.style.background='hsl(var(--color-error) / 0.08)'" onmouseout="this.style.background='transparent'">
                    <svg style="width:1rem;height:1rem" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                    {{ __('services.cancel') }}
                </button>
                @endif

                @if($showCancel)
                <x-modal open="true"
                    title="{{ __('services.cancellation', ['service' => $service->product->name]) }}"
                    width="max-w-3xl">
                    <livewire:services.cancel :service="$service" />
                    <x-slot name="closeTrigger">
                        <div style="display:flex;gap:1rem">
                            <button wire:click="$set('showCancel', false)" @click="open = false"
                                style="background:none;border:none;cursor:pointer;padding:0.25rem">
                                <svg style="width:1.5rem;height:1.5rem;color:hsl(var(--color-muted))" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.47 2 2 6.47 2 12s4.47 10 10 10 10-4.47 10-10S17.53 2 12 2zm5 13.59L15.59 17 12 13.41 8.41 17 7 15.59 10.59 12 7 8.41 8.41 7 12 10.59 15.59 7 17 8.41 13.41 12 17 15.59z"/></svg>
                            </button>
                        </div>
                    </x-slot>
                </x-modal>
                @endif
            </div>
        </div>
    </div>
    @endif

    {{-- ── Extension Views (Server Status, etc.) ── --}}
    @if (count($views) > 0)
    <div class="theme-card" style="border:1px solid hsl(var(--color-neutral) / 0.5);border-radius:0.75rem;background:hsl(var(--color-card));overflow:hidden">

        {{-- Tab bar --}}
        @if (count($views) > 1)
        <div style="display:flex;border-bottom:1px solid hsl(var(--color-neutral) / 0.5);overflow-x:auto">
            @foreach ($views as $view)
            <button wire:click="changeView('{{ $view['name'] }}')"
                class="theme-tab"
                style="padding:0.875rem 1.25rem;font-size:0.8125rem;font-weight:500;border:none;background:none;cursor:pointer;white-space:nowrap;position:relative;color:{{ $view['name'] == $currentView ? 'hsl(var(--color-base))' : 'hsl(var(--color-muted))' }};transition:color 0.15s"
                onmouseover="this.style.color='hsl(var(--color-base))'" onmouseout="this.style.color='{{ $view['name'] == $currentView ? 'hsl(var(--color-base))' : 'hsl(var(--color-muted))' }}'">
                {{ $view['label'] }}
                @if($view['name'] == $currentView)
                <span class="theme-tab-active" style="position:absolute;bottom:0;left:0.75rem;right:0.75rem;height:2px;background:hsl(var(--color-primary));border-radius:1px"></span>
                @endif
            </button>
            @endforeach
        </div>
        @endif

        {{-- View content --}}
        <div style="padding:1.5rem">
            <x-loading target="changeView" />
            <div wire:loading.remove wire:target="changeView">
                {!! $extensionView !!}
            </div>
        </div>
    </div>
    @endif

</div>
