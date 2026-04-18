{{-- ── Catalyst Obsidian Secondary Button ── --}}
<button
    {{ $attributes->merge(['class' => 'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg border border-neutral bg-transparent text-sm font-medium h-9 px-4 py-2 transition-all duration-200 hover:bg-background-secondary hover:text-base focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 focus-visible:ring-offset-2 focus-visible:ring-offset-background cursor-pointer disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:size-4 [&_svg]:shrink-0']) }}>
    @if (isset($type) && $type === 'submit')
        <div role="status" wire:loading>
            <svg class="animate-spin size-4" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="sr-only">Loading...</span>
        </div>
        <div wire:loading.remove>
            {{ $slot }}
        </div>
    @else
        {{ $slot }}
    @endif
</button>
