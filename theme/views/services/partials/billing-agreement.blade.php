{{-- Catalyst Obsidian — Billing Agreement Partial --}}
@if($service->plan->type == 'recurring' && $service->status == 'active' && Auth::user()->billingAgreements->count() > 0)
<div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem">
    <span style="font-size:0.875rem;color:hsl(var(--color-muted))">{{ __('services.auto_pay') }}</span>
    <div style="display:flex;align-items:center;gap:0.5rem">
        <span style="font-size:0.875rem;font-weight:600;color:hsl(var(--color-base))">{{ $service->billingAgreement ? $service->billingAgreement->name : __('services.auto_pay_not_configured') }}</span>
        <button wire:click="$set('showBillingAgreement', true)" style="background:none;border:none;cursor:pointer;padding:0.125rem;display:inline-flex">
            <svg style="width:1rem;height:1rem;color:hsl(var(--color-muted))" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/></svg>
        </button>
        @if($service->billingAgreement)
        <button x-on:click="$store.confirmation.confirm({
            title: '{{ __('services.remove_payment_method') }}',
            message: '{{ __('services.remove_payment_method_confirm', ['name' => $service->billingAgreement->name]) }}',
            confirmText: '{{ __('common.confirm') }}',
            cancelText: '{{ __('common.cancel') }}',
            callback: () => $wire.clearBillingAgreement()
        })" style="background:none;border:none;cursor:pointer;padding:0.125rem;display:inline-flex">
            <svg style="width:1rem;height:1rem;color:hsl(var(--color-muted))" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
        @endif
    </div>
</div>
@if($showBillingAgreement)
<x-modal :title="__('services.select_billing_agreement')" open="{{ $showBillingAgreement }}">
    <x-slot name="closeTrigger">
        <button wire:click="$set('showBillingAgreement', false)" @click="open = false"
            style="background:none;border:none;cursor:pointer;padding:0.25rem">
            <svg style="width:1.5rem;height:1.5rem;color:hsl(var(--color-muted))" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.47 2 2 6.47 2 12s4.47 10 10 10 10-4.47 10-10S17.53 2 12 2zm5 13.59L15.59 17 12 13.41 8.41 17 7 15.59 10.59 12 7 8.41 8.41 7 12 10.59 15.59 7 17 8.41 13.41 12 17 15.59z"/></svg>
        </button>
    </x-slot>
    <div style="display:flex;flex-direction:column;gap:1rem">
        @foreach(Auth::user()->billingAgreements as $agreement)
        <div wire:click="$set('selectedMethod', '{{ $agreement->ulid }}')"
            style="display:flex;align-items:center;justify-content:space-between;padding:1rem;border-radius:0.75rem;border:1px solid {{ $selectedMethod === $agreement->ulid ? 'hsl(var(--color-primary))' : 'hsl(var(--color-neutral) / 0.5)' }};background:hsl(var(--color-card));cursor:pointer;transition:border-color 0.15s{{ $selectedMethod === $agreement->ulid ? ';box-shadow:0 0 0 2px hsl(var(--color-primary))' : '' }}"
            wire:loading.class="opacity-50" wire:target="selectedMethod,processPayment">
            <div style="display:flex;align-items:center;gap:1rem">
                <div>
                    @switch(strtolower($agreement->type))
                    @case('visa')
                    <x-icons.visa style="width:2.25rem;height:2.25rem" /> @break
                    @case('mastercard')
                    <x-icons.mastercard style="width:2.25rem;height:2.25rem" /> @break
                    @case('amex')
                    @case('american express')
                    <x-icons.amex style="width:2.25rem;height:2.25rem" /> @break
                    @case('discover')
                    <x-icons.discover style="width:2.25rem;height:2.25rem" /> @break
                    @case('paypal')
                    <x-icons.paypal style="width:2.25rem;height:2.25rem" /> @break
                    @default
                    <svg style="width:1.5rem;height:1.5rem;color:hsl(var(--color-primary))" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/></svg>
                    @endswitch
                </div>
                <div>
                    <div style="font-weight:600;color:hsl(var(--color-base))">{{ $agreement->name }}</div>
                    @if($agreement->expiry)
                    <div style="font-size:0.8125rem;color:hsl(var(--color-muted))">
                        Expires: {{ \Carbon\Carbon::parse($agreement->expiry)->format('m/Y') }}
                    </div>
                    @endif
                </div>
            </div>
            <div style="width:1.25rem;height:1.25rem;border-radius:50%;border:1.5px solid {{ $selectedMethod === $agreement->ulid ? 'hsl(var(--color-primary))' : 'hsl(var(--color-neutral) / 0.5)' }};display:flex;align-items:center;justify-content:center;{{ $selectedMethod === $agreement->ulid ? 'background:hsl(var(--color-primary))' : '' }}">
                @if($selectedMethod === $agreement->ulid)
                <svg style="width:0.875rem;height:0.875rem;color:hsl(var(--color-inverted))" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                @endif
            </div>
        </div>
        @endforeach
        <div style="display:flex;justify-content:flex-end">
            <button wire:click="updateBillingAgreement" wire:loading.attr="disabled"
                style="display:inline-flex;align-items:center;gap:0.5rem;border-radius:0.5rem;background:hsl(var(--color-primary));padding:0.625rem 1.25rem;font-size:0.8125rem;font-weight:600;color:hsl(var(--color-inverted));border:none;cursor:pointer;transition:opacity 0.15s"
                onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                {{ __('services.update_billing_agreement') }}
            </button>
        </div>
    </div>
</x-modal>
@endif
@endif
