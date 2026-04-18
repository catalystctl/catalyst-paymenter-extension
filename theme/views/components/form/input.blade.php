{{-- ── Catalyst Obsidian Form Input ── --}}
@props(['name', 'label' => null, 'required' => false, 'divClass' => null, 'class' => null, 'placeholder' => null, 'id' => null, 'type' => null, 'hideRequiredIndicator' => false, 'dirty' => false])
<fieldset class="flex flex-col w-full {{ $divClass ?? '' }}">
    @if ($label)
    <label for="{{ $name }}" class="mb-1.5 text-sm font-medium text-base">
        {{ $label }}
        @if ($required && !$hideRequiredIndicator)
            <span class="text-error">*</span>
        @endif
    </label>
    @endif
    <input type="{{ $type ?? 'text' }}" id="{{ $id ?? $name }}" name="{{ $name }}"
        class="flex h-9 w-full rounded-lg border border-neutral bg-background px-3 py-2 text-sm text-base ring-offset-background transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium file:text-base placeholder:text-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 focus-visible:ring-offset-1 focus-visible:border-primary disabled:cursor-not-allowed disabled:opacity-50 {{ $class ?? '' }}"
        placeholder="{{ $placeholder }}"
        @if ($dirty && isset($attributes['wire:model'])) wire:dirty.class="!border-warning" @endif
        {{ $attributes->except(['placeholder', 'label', 'id', 'name', 'type', 'class', 'divClass', 'required', 'hideRequiredIndicator', 'dirty']) }} @required($required) />
    @error($name)
        <p class="text-xs text-error mt-1">{{ $message }}</p>
    @enderror
</fieldset>
