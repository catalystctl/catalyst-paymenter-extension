{{--
    CATALYST OBSIDIAN — Services Index (Server Dashboard)
    Uses CSS custom properties from the theme so colors sync with Catalyst.
--}}
<div style="display:flex;flex-direction:column;gap:2rem">

    {{-- ── Breadcrumb ── --}}
    <nav style="display:flex;align-items:center;gap:0.5rem;font-size:0.875rem;color:hsl(var(--color-muted))">
        <a href="{{ url('/') }}" wire:navigate style="color:inherit;text-decoration:none" onmouseover="this.style.color='hsl(var(--color-base))'" onmouseout="this.style.color='inherit'">{{ __('Home') }}</a>
        <svg style="width:0.875rem;height:0.875rem" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
        <span style="color:hsl(var(--color-base))">{{ __('Services') }}</span>
    </nav>

    {{-- ── Page Header ── --}}
    <div>
        <h1 style="font-size:1.75rem;font-weight:700;color:hsl(var(--color-base));margin:0 0 0.25rem 0">{{ __('Services') }}</h1>
        <p style="font-size:0.875rem;color:hsl(var(--color-muted));margin:0">{{ __('Manage your active services and subscriptions') }}</p>
    </div>

    {{-- ── Stats Row ── --}}
    @php
        $allServices = $services->getCollection();
        $total = $services->total();
        $active = $allServices->where('status', 'active')->count();
        $suspended = $allServices->where('status', 'suspended')->count();
        $other = $total - $active - $suspended;
    @endphp
    <div class="stats-grid" style="display:grid;grid-template-columns:repeat(2,1fr);gap:0.75rem">
        <div style="display:flex;align-items:center;gap:0.75rem;border:1px solid hsl(var(--color-neutral) / 0.5);border-radius:0.75rem;background:hsl(var(--color-card));padding:1rem">
            <div style="width:2.5rem;height:2.5rem;flex-shrink:0;display:flex;align-items:center;justify-content:center;border-radius:0.5rem;background:hsl(var(--color-primary) / 0.1)">
                <svg style="width:1.25rem;height:1.25rem;color:hsl(var(--color-primary))" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.737 5.1a3.375 3.375 0 012.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 01.9 2.7m0 0a3 3 0 01-3 3m0 3h.008v.008h-.008v-.008zm0-6h.008v.008h-.008v-.008zm-3 6h.008v.008h-.008v-.008zm0-6h.008v.008h-.008v-.008z"/></svg>
            </div>
            <div>
                <p style="font-size:0.75rem;color:hsl(var(--color-muted));margin:0">{{ __('Total') }}</p>
                <p style="font-size:1.25rem;font-weight:700;color:hsl(var(--color-base));margin:0;font-variant-numeric:tabular-nums">{{ $total }}</p>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:0.75rem;border:1px solid hsl(var(--color-neutral) / 0.5);border-radius:0.75rem;background:hsl(var(--color-card));padding:1rem">
            <div style="width:2.5rem;height:2.5rem;flex-shrink:0;display:flex;align-items:center;justify-content:center;border-radius:0.5rem;background:hsl(var(--color-success) / 0.1)">
                <svg style="width:1.25rem;height:1.25rem;color:hsl(var(--color-success))" viewBox="0 0 24 24" fill="currentColor"><path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22ZM17.4571 9.45711L11 15.9142L6.79289 11.7071L8.20711 10.2929L11 13.0858L16.0429 8.04289L17.4571 9.45711Z"/></svg>
            </div>
            <div>
                <p style="font-size:0.75rem;color:hsl(var(--color-muted));margin:0">{{ __('Active') }}</p>
                <p style="font-size:1.25rem;font-weight:700;color:hsl(var(--color-base));margin:0;font-variant-numeric:tabular-nums">{{ $active }}</p>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:0.75rem;border:1px solid hsl(var(--color-neutral) / 0.5);border-radius:0.75rem;background:hsl(var(--color-card));padding:1rem">
            <div style="width:2.5rem;height:2.5rem;flex-shrink:0;display:flex;align-items:center;justify-content:center;border-radius:0.5rem;background:hsl(var(--color-warning) / 0.1)">
                <svg style="width:1.25rem;height:1.25rem;color:hsl(var(--color-warning))" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
            </div>
            <div>
                <p style="font-size:0.75rem;color:hsl(var(--color-muted));margin:0">{{ __('Suspended') }}</p>
                <p style="font-size:1.25rem;font-weight:700;color:hsl(var(--color-base));margin:0;font-variant-numeric:tabular-nums">{{ $suspended }}</p>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:0.75rem;border:1px solid hsl(var(--color-neutral) / 0.5);border-radius:0.75rem;background:hsl(var(--color-card));padding:1rem">
            <div style="width:2.5rem;height:2.5rem;flex-shrink:0;display:flex;align-items:center;justify-content:center;border-radius:0.5rem;background:hsl(var(--color-info) / 0.1)">
                <svg style="width:1.25rem;height:1.25rem;color:hsl(var(--color-info))" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <p style="font-size:0.75rem;color:hsl(var(--color-muted));margin:0">{{ __('Other') }}</p>
                <p style="font-size:1.25rem;font-weight:700;color:hsl(var(--color-base));margin:0;font-variant-numeric:tabular-nums">{{ $other }}</p>
            </div>
        </div>
    </div>

    {{-- ── Service Cards ── --}}
    <div style="display:flex;flex-direction:column;gap:0.75rem">

        @forelse ($services as $service)
        @php
            $serverFields = [];
            try {
                $actions = \App\Helpers\ExtensionHelper::getActions($service);
                foreach ($actions as $action) {
                    if ($action['type'] === 'text') {
                        $serverFields[strtolower(str_replace(' ', '_', $action['label']))] = $action['text'];
                    }
                }
            } catch (\Throwable $e) {}
            $statusColor = $service->status == 'active' ? 'var(--color-success)' : (($service->status == 'suspended' || $service->status == 'cancelled') ? 'var(--color-error)' : 'var(--color-warning)');
        @endphp

        <a href="{{ route('services.show', $service) }}" wire:navigate style="text-decoration:none;color:inherit;display:block">
            <div class="service-card" style="border:1px solid hsl(var(--color-neutral) / 0.5);border-radius:0.75rem;background:hsl(var(--color-card));padding:1.25rem;transition:border-color 0.2s,box-shadow 0.2s;cursor:pointer">

                {{-- Top row --}}
                <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:1rem">
                    <div style="width:2.5rem;height:2.5rem;flex-shrink:0;display:flex;align-items:center;justify-content:center;border-radius:0.625rem;background:hsl({{ $statusColor }} / 0.1)">
                        @if ($service->status == 'active')
                        <svg style="width:1.25rem;height:1.25rem;color:hsl({{ $statusColor }})" viewBox="0 0 24 24" fill="currentColor"><path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22ZM17.4571 9.45711L11 15.9142L6.79289 11.7071L8.20711 10.2929L11 13.0858L16.0429 8.04289L17.4571 9.45711Z"/></svg>
                        @elseif($service->status == 'suspended' || $service->status == 'cancelled')
                        <svg style="width:1.25rem;height:1.25rem;color:hsl({{ $statusColor }})" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.47 2 2 6.47 2 12s4.47 10 10 10 10-4.47 10-10S17.53 2 12 2zm5 13.59L15.59 17 12 13.41 8.41 17 7 15.59 10.59 12 7 8.41 8.41 7 12 10.59 15.59 7 17 8.41 13.41 12 17 15.59z"/></svg>
                        @else
                        <svg style="width:1.25rem;height:1.25rem;color:hsl({{ $statusColor }})" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                        @endif
                    </div>

                    <div style="flex:1;min-width:0">
                        <h3 style="font-size:1rem;font-weight:600;color:hsl(var(--color-base));margin:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $service->product->name }}</h3>
                        <p style="font-size:0.8125rem;color:hsl(var(--color-muted));margin:0.125rem 0 0 0">
                            {{ $service->product->category->name }}
                            @if(in_array($service->plan->type, ['recurring']))
                             · {{ __('services.every_period', ['period' => $service->plan->billing_period > 1 ? $service->plan->billing_period : '', 'unit' => trans_choice(__('services.billing_cycles.' . $service->plan->billing_unit), $service->plan->billing_period)]) }}
                            @endif
                        </p>
                    </div>

                    <span style="display:inline-flex;align-items:center;gap:0.375rem;padding:0.25rem 0.75rem;border-radius:9999px;font-size:0.75rem;font-weight:500;white-space:nowrap;background:hsl({{ $statusColor }} / 0.1);color:hsl({{ $statusColor }})">
                        <span style="width:0.375rem;height:0.375rem;border-radius:50%;background:hsl({{ $statusColor }});flex-shrink:0"></span>
                        {{ ucfirst($service->status) }}
                    </span>
                </div>

                {{-- Server details (active only) --}}
                @if($service->status == 'active' && count($serverFields) > 0)
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:0.5rem 1rem;padding:0.875rem;background:hsl(var(--color-surface2) / 0.5);border-radius:0.5rem;border:1px solid hsl(var(--color-neutral) / 0.3)">
                    @if(!empty($serverFields['server_address']))
                    <div style="display:flex;flex-direction:column;gap:0.125rem">
                        <span style="font-size:0.6875rem;color:hsl(var(--color-muted));text-transform:uppercase;letter-spacing:0.04em">Address</span>
                        <span style="font-size:0.8125rem;font-weight:600;color:hsl(var(--color-base));font-variant-numeric:tabular-nums;font-family:monospace,monospace">{{ $serverFields['server_address'] }}</span>
                    </div>
                    @endif
                    @if(!empty($serverFields['resources']))
                    <div style="display:flex;flex-direction:column;gap:0.125rem">
                        <span style="font-size:0.6875rem;color:hsl(var(--color-muted));text-transform:uppercase;letter-spacing:0.04em">Resources</span>
                        <span style="font-size:0.8125rem;font-weight:600;color:hsl(var(--color-base))">{{ $serverFields['resources'] }}</span>
                    </div>
                    @endif
                    @if(!empty($serverFields['node']))
                    <div style="display:flex;flex-direction:column;gap:0.125rem">
                        <span style="font-size:0.6875rem;color:hsl(var(--color-muted));text-transform:uppercase;letter-spacing:0.04em">Node</span>
                        <span style="font-size:0.8125rem;font-weight:600;color:hsl(var(--color-base))">{{ $serverFields['node'] }}</span>
                    </div>
                    @endif
                    @if(!empty($serverFields['template']))
                    <div style="display:flex;flex-direction:column;gap:0.125rem">
                        <span style="font-size:0.6875rem;color:hsl(var(--color-muted));text-transform:uppercase;letter-spacing:0.04em">Template</span>
                        <span style="font-size:0.8125rem;font-weight:600;color:hsl(var(--color-base))">{{ $serverFields['template'] }}</span>
                    </div>
                    @endif
                    @if(!empty($serverFields['server_name']))
                    <div style="display:flex;flex-direction:column;gap:0.125rem">
                        <span style="font-size:0.6875rem;color:hsl(var(--color-muted));text-transform:uppercase;letter-spacing:0.04em">Server</span>
                        <span style="font-size:0.8125rem;font-weight:600;color:hsl(var(--color-base))">{{ $serverFields['server_name'] }}</span>
                    </div>
                    @endif
                </div>
                @endif

                {{-- Bottom row --}}
                <div style="display:flex;align-items:center;justify-content:space-between;margin-top:1rem">
                    <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
                        <span style="font-size:0.9375rem;font-weight:700;color:hsl(var(--color-primary))">{{ $service->formattedPrice }}</span>
                        @if($service->expires_at)
                        <span style="font-size:0.75rem;color:hsl(var(--color-muted))">Expires {{ $service->expires_at->format('M d, Y') }}</span>
                        @endif
                    </div>
                    <svg style="width:1rem;height:1rem;color:hsl(var(--color-muted));flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </div>

            </div>
        </a>

        @empty
        <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;border:1px dashed hsl(var(--color-neutral) / 0.5);border-radius:0.75rem;padding:4rem 2rem;text-align:center">
            <div style="width:4rem;height:4rem;display:flex;align-items:center;justify-content:center;border-radius:1rem;background:hsl(var(--color-surface2));margin-bottom:1rem">
                <svg style="width:2rem;height:2rem;color:hsl(var(--color-muted))" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
            </div>
            <p style="font-size:1.125rem;font-weight:600;color:hsl(var(--color-base));margin:0 0 0.25rem 0">{{ __('services.no_services') }}</p>
            <p style="font-size:0.875rem;color:hsl(var(--color-muted));margin:0 0 1.5rem 0">Your services will appear here once you make a purchase.</p>
            <a href="{{ url('/') }}" wire:navigate style="display:inline-flex;align-items:center;gap:0.5rem;border-radius:0.5rem;background:hsl(var(--color-primary));padding:0.625rem 1.25rem;font-size:0.875rem;font-weight:600;color:hsl(var(--color-inverted));text-decoration:none;transition:opacity 0.15s" onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                Browse Services
                <svg style="width:1rem;height:1rem" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
            </a>
        </div>
        @endforelse

        {{ $services->links() }}
    </div>
</div>

<style>
    .service-card:hover {
        border-color: hsl(var(--color-primary) / 0.3);
        box-shadow: 0 4px 24px -4px hsl(var(--color-background-secondary) / 0.5);
    }
    @media (min-width: 1024px) {
        .stats-grid { grid-template-columns: repeat(4, 1fr); }
    }
</style>
