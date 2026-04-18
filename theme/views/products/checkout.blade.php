{{-- ═════════════════════════════════════════════════════════════════════
     CATALYST OBSIDIAN — Product Checkout
     ═══════════════════════════════════════════════════════════════════ --}}
<div style="display:flex;flex-direction:column;gap:2rem">

    {{-- ── Breadcrumb ── --}}
    <nav style="display:flex;align-items:center;gap:0.5rem;font-size:0.875rem;color:var(--color-muted)">
        <a href="{{ url('/') }}" wire:navigate style="color:inherit;text-decoration:none" onmouseover="this.style.color='var(--color-base)'" onmouseout="this.style.color='inherit'">{{ __('Home') }}</a>
        <svg style="width:0.875rem;height:0.875rem" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
        <a href="{{ route('category.show', ['category' => $category->slug]) }}" wire:navigate style="color:inherit;text-decoration:none" onmouseover="this.style.color='var(--color-base)'" onmouseout="this.style.color='inherit'">{{ $category->name }}</a>
        <svg style="width:0.875rem;height:0.875rem" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
        <span style="color:var(--color-base)">{{ $product->name }}</span>
    </nav>

    <div style="display:flex;flex-direction:column;gap:2rem" class="checkout-layout">

        {{-- ── Left: Configuration ── --}}
        <div style="min-width:0;flex:1;display:flex;flex-direction:column;gap:1.5rem" class="checkout-main">

            {{-- Title --}}
            <h1 style="font-size:1.75rem;font-weight:700;color:var(--color-base);margin:0">{{ $product->name }}</h1>

            {{-- Product info card with resources --}}
            @php
                $pSettings = [];
                foreach($product->settings as $s) { $pSettings[$s->key] = $s->value; }
                $specs = [];
                if (!empty($pSettings['memory_mb']))  $specs[] = ['label' => 'Memory', 'value' => number_format((int)$pSettings['memory_mb']) . ' MB'];
                if (!empty($pSettings['cpu_cores']))   $specs[] = ['label' => 'CPU', 'value' => $pSettings['cpu_cores'] . ' Core' . ($pSettings['cpu_cores'] > 1 ? 's' : '')];
                if (!empty($pSettings['disk_mb']))     $specs[] = ['label' => 'Disk', 'value' => number_format((int)$pSettings['disk_mb']) . ' MB'];
            @endphp
            <div style="border:1px solid var(--color-border);border-radius:0.75rem;background:rgba(255,255,255,0.03);padding:1.25rem">
                {{-- Image + description row --}}
                <div style="display:flex;align-items:flex-start;gap:1rem">
                    @if ($product->image)
                    <img src="{{ Storage::url($product->image) }}" alt="{{ $product->name }}" style="width:3.5rem;height:3.5rem;flex-shrink:0;object-fit:cover;border-radius:0.5rem">
                    @else
                    <div style="width:3.5rem;height:3.5rem;flex-shrink:0;display:flex;align-items:center;justify-content:center;border-radius:0.5rem;background:rgba(var(--color-primary),0.1)">
                        <svg style="width:1.75rem;height:1.75rem;color:var(--color-primary)" viewBox="0 0 24 24" fill="currentColor"><path d="M20.5021 5.92225 12 1 3.49793 5.92225 12 10.8445 20.5021 5.92225ZM2.5 7.6555V17.5L11 22.4211V12.5765L2.5 7.6555ZM13 22.4211 21.5 17.5V7.6555L13 12.5765V22.4211Z"/></svg>
                    </div>
                    @endif
                    @if ($product->description)
                    <div style="min-width:0">
                        <article class="prose prose-sm dark:prose-invert" style="color:var(--color-muted);margin:0;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden">{!! $product->description !!}</article>
                    </div>
                    @endif
                </div>
                {{-- Resources --}}
                @if(count($specs) > 0)
                <div style="height:1px;background:var(--color-border);margin:1rem 0"></div>
                <div style="display:flex;flex-wrap:wrap;gap:1rem">
                    @foreach($specs as $spec)
                    <div style="display:flex;flex-direction:column;gap:0.125rem;min-width:5rem">
                        <span style="font-size:0.75rem;color:var(--color-muted);text-transform:uppercase;letter-spacing:0.05em">{{ $spec['label'] }}</span>
                        <span style="font-size:0.875rem;font-weight:600;color:var(--color-base);font-variant-numeric:tabular-nums">{{ $spec['value'] }}</span>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            {{-- Plan selector --}}
            @if ($product->availablePlans()->count() > 1)
            <x-form.select wire:model.live="plan_id" class="w-full"
                name="plan_id" label="Select a plan">
                @foreach ($product->availablePlans() as $availablePlan)
                    <option value="{{ $availablePlan->id }}">
                        {{ $availablePlan->name }} -
                        {{ $availablePlan->price()->formatted->price }}
                        @if ($availablePlan->price()->has_setup_fee)
                            + {{ $availablePlan->price()->formatted->setup_fee }} {{ __('product.setup_fee') }}
                        @endif
                    </option>
                @endforeach
            </x-form.select>
            @endif

            {{-- Config options --}}
            @foreach ($product->configOptions as $configOption)
            @php
                $showPriceTag = $configOption->children->filter(fn ($value) => !$value->price(billing_period: $plan->billing_period, billing_unit: $plan->billing_unit)->is_free)->count() > 0;
            @endphp
            <x-form.configoption :config="$configOption" :name="'configOptions.' . $configOption->id" :showPriceTag="$showPriceTag" :plan="$plan">
                @if ($configOption->type == 'select')
                    @foreach ($configOption->children as $configOptionValue)
                        <option value="{{ $configOptionValue->id }}">
                            {{ $configOptionValue->name }}
                            {{ ($showPriceTag && $configOptionValue->price(billing_period: $plan->billing_period, billing_unit: $plan->billing_unit)->available) ? ' - ' . $configOptionValue->price(billing_period: $plan->billing_period, billing_unit: $plan->billing_unit) : '' }}
                        </option>
                    @endforeach
                @elseif($configOption->type == 'radio')
                    @foreach ($configOption->children as $configOptionValue)
                        <div class="flex items-center gap-2">
                            <input type="radio" id="{{ $configOptionValue->id }}" name="{{ $configOption->id }}"
                                wire:model.live="configOptions.{{ $configOption->id }}"
                                value="{{ $configOptionValue->id }}" />
                            <label for="{{ $configOptionValue->id }}">
                                {{ $configOptionValue->name }}
                                {{ ($showPriceTag && $configOptionValue->price(billing_period: $plan->billing_period, billing_unit: $plan->billing_unit)->available) ? ' - ' . $configOptionValue->price(billing_period: $plan->billing_period, billing_unit: $plan->billing_unit) : '' }}
                            </label>
                        </div>
                    @endforeach
                @endif
            </x-form.configoption>
            @endforeach

            {{-- Extension checkout config --}}
            @foreach ($this->getCheckoutConfig() as $configOption)
            @php $configOption = (object) $configOption; @endphp
            <x-form.configoption :config="$configOption" :name="'checkoutConfig.' . $configOption->name">
                @if ($configOption->type == 'select')
                    @foreach ($configOption->options as $configOptionValue => $configOptionValueName)
                        <option value="{{ $configOptionValue }}">
                            {{ $configOptionValueName }}
                        </option>
                    @endforeach
                @elseif($configOption->type == 'radio')
                    @foreach ($configOption->options as $configOptionValue => $configOptionValueName)
                        <div class="flex items-center gap-2">
                            <input type="radio" id="{{ $configOptionValue }}" name="{{ $configOption->name }}"
                                wire:model.live="checkoutConfig.{{ $configOption->name }}"
                                value="{{ $configOptionValue }}" />
                            <label for="{{ $configOptionValue }}">
                                {{ $configOptionValueName }}
                            </label>
                        </div>
                    @endforeach
                @endif
            </x-form.configoption>
            @endforeach
        </div>

        {{-- ── Right: Order Summary ── --}}
        <div style="width:100%;flex-shrink:0" class="checkout-sidebar">
            <div style="position:sticky;top:6rem;border:1px solid var(--color-border);border-radius:0.75rem;background:rgba(255,255,255,0.04);padding:1.5rem">

                <h2 style="font-size:1.125rem;font-weight:700;color:var(--color-base);margin:0 0 1rem 0">
                    {{ __('product.order_summary') }}
                </h2>

                {{-- Line items --}}
                <div style="display:flex;flex-direction:column;gap:0.75rem;font-size:0.875rem;margin-bottom:1rem">
                    <div style="display:flex;justify-content:space-between;align-items:center">
                        <span style="color:var(--color-muted)">{{ __('Product') }}</span>
                        <span style="font-weight:500;color:var(--color-base)">{{ $product->name }}</span>
                    </div>
                    @if(isset($plan))
                    <div style="display:flex;justify-content:space-between;align-items:center">
                        <span style="color:var(--color-muted)">{{ __('Plan') }}</span>
                        <span style="font-weight:500;color:var(--color-base)">{{ $plan->name }}</span>
                    </div>
                    @endif
                    @if ($total->setup_fee && $plan->type == 'recurring')
                    <div style="display:flex;justify-content:space-between;align-items:center">
                        <span style="color:var(--color-muted)">{{ __('Setup Fee') }}</span>
                        <span style="font-weight:500;color:var(--color-base)">{{ $total->format($total->setup_fee) }}</span>
                    </div>
                    @endif
                </div>

                {{-- Divider --}}
                <div style="height:1px;background:var(--color-border);margin:0 -0.25rem"></div>

                {{-- Totals --}}
                <div style="display:flex;flex-direction:column;gap:0.5rem;font-size:0.875rem;margin-top:1rem">
                    @if ($total->total_tax > 0)
                    <div style="display:flex;justify-content:space-between;align-items:center">
                        <span style="color:var(--color-muted)">{{ __('invoices.subtotal') }}</span>
                        <span style="font-weight:500;color:var(--color-base)">{{ $total->format($total->subtotal) }}</span>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center">
                        <span style="color:var(--color-muted)">{{ \App\Classes\Settings::tax()->name }} ({{ \App\Classes\Settings::tax()->rate }}%)</span>
                        <span style="font-weight:500;color:var(--color-base)">{{ $total->formatted->total_tax }}</span>
                    </div>
                    @endif
                    <div style="display:flex;justify-content:space-between;align-items:center;font-size:1rem;margin-top:0.5rem">
                        <span style="font-weight:600;color:var(--color-base)">{{ __('product.total_today') }}</span>
                        <span style="font-weight:700;color:var(--color-primary);font-size:1.25rem">{{ $total }}</span>
                    </div>
                    @if ($total->setup_fee && $plan->type == 'recurring')
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:0.25rem">
                        <span style="font-size:0.75rem;color:var(--color-muted)">{{ __('product.then_after_x', ['time' => $plan->billing_period . ' ' . trans_choice(__('services.billing_cycles.' . $plan->billing_unit), $plan->billing_period)]) }}</span>
                        <span style="font-size:0.75rem;font-weight:500;color:var(--color-base)">{{ $total->format($total->price) }}</span>
                    </div>
                    @endif
                </div>

                {{-- Checkout button --}}
                @if (($product->stock > 0 || !$product->stock) && $product->price()->available)
                <div style="margin-top:1.25rem">
                    <button wire:click="checkout" wire:loading.attr="disabled"
                        style="display:inline-flex;width:100%;align-items:center;justify-content:center;gap:0.5rem;border-radius:0.5rem;background:var(--color-primary);padding:0.75rem 1.5rem;font-size:0.875rem;font-weight:600;color:var(--color-inverted);border:none;cursor:pointer;transition:opacity 0.15s"
                        onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                        <div role="status" wire:loading wire:target="checkout">
                            <svg aria-hidden="true" style="width:1.25rem;height:1.25rem;animation:spin 1s linear infinite;display:inline-block" viewBox="0 0 24 24" fill="currentColor"><path d="M12 3C16.9706 3 21 7.02944 21 12H19C19 8.13401 15.866 5 12 5V3Z"/></svg>
                            <span style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)">Loading...</span>
                        </div>
                        <div wire:loading.remove wire:target="checkout">
                            {{ __('product.checkout') }}
                        </div>
                    </button>
                </div>
                @endif

                {{-- Secure checkout note --}}
                <div style="display:flex;align-items:center;justify-content:center;gap:0.375rem;margin-top:0.75rem;font-size:0.75rem;color:var(--color-muted)">
                    <svg style="width:0.875rem;height:0.875rem;opacity:0.6" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z"/></svg>
                    Secure checkout
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    /* Two-column layout at lg+ */
    @media (min-width: 1024px) {
        .checkout-layout {
            flex-direction: row !important;
            gap: 2.5rem !important;
        }
        .checkout-sidebar {
            width: 20rem !important;
        }
    }
</style>
