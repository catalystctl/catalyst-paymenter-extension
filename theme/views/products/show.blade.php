{{-- ═════════════════════════════════════════════════════════════════════
     CATALYST OBSIDIAN — Product Show (Individual Product Page)

     Displays product details, specs from server extension config,
     description, and checkout CTA.
     ═══════════════════════════════════════════════════════════════════ --}}
<div class="space-y-8">

    {{-- ── Breadcrumb ── --}}
    <nav class="flex items-center gap-2 text-sm text-muted">
        <a href="{{ url('/') }}" wire:navigate class="hover:text-base transition-colors">{{ __('Home') }}</a>
        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
        <a href="{{ route('category.show', ['category' => $category->slug]) }}" wire:navigate class="hover:text-base transition-colors">{{ $category->name }}</a>
        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
        <span class="text-base">{{ $product->name }}</span>
    </nav>

    @php
        // Gather product settings
        $pSettings = [];
        foreach($product->settings as $s) {
            $pSettings[$s->key] = $s->value;
        }

        // Resolve human-readable values from the extension's product config
        $extConfigs = [];
        if ($product->server) {
            try {
                $extName = $product->server->extension;
                $extClass = class_exists($extName) ? $extName : ('Paymenter\\Extensions\\Servers\\' . $extName . '\\' . $extName);
                if (class_exists($extClass)) {
                    $extObj = new $extClass();
                    $extConfigs = $extObj->getProductConfig($pSettings);
                }
            } catch (\Throwable $e) {}
        }

        // Build a map: setting key -> human-readable value
        $resolvedOptions = [];
        $optionLabels = [];
        foreach($extConfigs as $cfg) {
            $name = $cfg['name'] ?? '';
            $label = $cfg['label'] ?? $name;
            $optionLabels[$name] = $label;

            if (!empty($cfg['options']) && !empty($pSettings[$name])) {
                $resolvedOptions[$name] = $cfg['options'][$pSettings[$name]] ?? null;
            }
        }

        // Key specs to display
        $specs = [];
        if (!empty($pSettings['memory_mb']))  $specs['memory_mb']  = ['label' => 'Memory', 'value' => number_format((int)$pSettings['memory_mb']) . ' MB', 'icon' => 'sticky-note-fill'];
        if (!empty($pSettings['cpu_cores']))   $specs['cpu_cores']   = ['label' => 'CPU', 'value' => $pSettings['cpu_cores'] . ' Core' . ($pSettings['cpu_cores'] > 1 ? 's' : ''), 'icon' => 'cpu-fill'];
        if (!empty($pSettings['disk_mb']))     $specs['disk_mb']     = ['label' => 'Disk', 'value' => number_format((int)$pSettings['disk_mb']) . ' MB', 'icon' => 'hard-drive-3-fill'];
        if (!empty($pSettings['backup_mb']) && $pSettings['backup_mb'] > 0) $specs['backup_mb'] = ['label' => 'Backups', 'value' => number_format((int)$pSettings['backup_mb']) . ' MB', 'icon' => 'save-3-fill'];
        if (!empty($pSettings['database_count']) && $pSettings['database_count'] > 0) $specs['database_count'] = ['label' => 'Databases', 'value' => $pSettings['database_count'], 'icon' => 'database-2-fill'];
        if (!empty($pSettings['primary_port']) && $pSettings['primary_port'] > 0) $specs['primary_port'] = ['label' => 'Port', 'value' => $pSettings['primary_port'], 'icon' => 'wifi-fill'];

        // Template name
        $templateName = '';
        $templateDesc = '';
        if (!empty($resolvedOptions['template_id'])) {
            $parts = explode(' — ', $resolvedOptions['template_id'], 2);
            $templateName = $parts[0];
            $templateDesc = $parts[1] ?? '';
        }

        // Network mode label
        $networkLabel = $resolvedOptions['network_mode'] ?? '';

        // "What's included" — extension config fields that aren't specs
        $includedItems = [];
        if (!empty($pSettings['server_name_prefix'])) {
            $includedItems[] = ['label' => 'Custom server name', 'icon' => 'price-tag-3-fill'];
        }
        if (!empty($templateName)) {
            $includedItems[] = ['label' => $templateName . ' template', 'icon' => 'box-3-fill'];
        }
        if (!empty($networkLabel)) {
            $includedItems[] = ['label' => $networkLabel . ' networking', 'icon' => 'global-fill'];
        }
        if (($pSettings['start_on_completion'] ?? null) === true || ($pSettings['start_on_completion'] ?? null) === '1') {
            $includedItems[] = ['label' => 'Auto-start after install', 'icon' => 'flashlight-fill'];
        }
        // Always include basic features
        $includedItems[] = ['label' => 'Full file access', 'icon' => 'folder-open-fill'];
        $includedItems[] = ['label' => 'Console & logs', 'icon' => 'terminal-box-fill'];

        $isAvailable = $product->stock !== 0 && $product->price()->available;
    @endphp

    {{-- ── Product Hero ── --}}
    <div class="flex flex-col gap-8 lg:flex-row lg:gap-12">
        {{-- Left: Image / Visual --}}
        <div class="w-full lg:w-1/2">
            @if ($product->image)
            <div class="overflow-hidden rounded-xl border border-neutral/40 bg-card/30">
                <img src="{{ Storage::url($product->image) }}" alt="{{ $product->name }}"
                    class="w-full max-h-96 object-contain object-center bg-background-secondary">
            </div>
            @else
            <div class="flex aspect-video items-center justify-center rounded-xl border border-neutral/40 bg-card/30">
                <div class="text-center">
                    <div class="mx-auto mb-3 flex size-20 items-center justify-center rounded-2xl bg-primary/10 border border-primary/15">
                        @if(!empty($templateName))
                            <x-ri-box-3-fill class="size-10 text-primary" />
                        @else
                            <x-ri-gamepad-fill class="size-10 text-primary" />
                        @endif
                    </div>
                    @if(!empty($templateName))
                    <p class="text-sm font-medium text-muted">{{ $templateName }}</p>
                    @endif
                </div>
            </div>
            @endif
        </div>

        {{-- Right: Info + CTA --}}
        <div class="flex w-full flex-col gap-5 lg:w-1/2">
            {{-- Stock badge --}}
            @if($product->stock === 0)
            <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-error/10 px-3 py-1 text-xs font-medium text-error">
                <x-ri-close-circle-fill class="size-3.5" />
                {{ __('product.out_of_stock', ['product' => '']) }}
            </span>
            @elseif($product->stock > 0)
            <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-success/10 px-3 py-1 text-xs font-medium text-success">
                <x-ri-checkbox-circle-fill class="size-3.5" />
                {{ __('product.in_stock') }}
            </span>
            @endif

            {{-- Title + Price --}}
            <div>
                <h1 class="font-display text-3xl font-bold tracking-tight text-base sm:text-4xl">{{ $product->name }}</h1>
                <p class="mt-1 text-2xl font-bold text-primary">{{ $product->price()->formatted->price }}</p>
            </div>

            {{-- Template description (from extension) --}}
            @if(!empty($templateDesc))
            <p class="text-sm leading-relaxed text-muted">{{ $templateDesc }}</p>
            @endif

            {{-- Product description --}}
            @if($product->description)
            <div class="rounded-xl border border-neutral/30 bg-card/20 p-4">
                <article class="prose prose-sm dark:prose-invert text-muted">{!! $product->description !!}</article>
            </div>
            @endif

            {{-- CTA Button --}}
            @if($isAvailable)
            <div class="flex flex-col gap-3 sm:flex-row">
                @if(theme('direct_checkout', true))
                <a href="{{ route('products.checkout', ['category' => $category, 'product' => $product->slug]) }}" wire:navigate class="flex-1">
                    <button class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-6 py-3 text-sm font-semibold text-inverted shadow-sm transition-all hover:bg-primary/90 active:scale-[0.98]">
                        {{ __('product.add_to_cart') }}
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
                    </button>
                </a>
                @else
                <a href="{{ route('products.checkout', ['category' => $category, 'product' => $product->slug]) }}" wire:navigate class="flex-1">
                    <button class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-6 py-3 text-sm font-semibold text-inverted shadow-sm transition-all hover:bg-primary/90 active:scale-[0.98]">
                        {{ __('product.add_to_cart') }}
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/></svg>
                    </button>
                </a>
                @endif
            </div>
            @endif
        </div>
    </div>

    {{-- ── Resources Card ── --}}
    @if(count($specs) > 0)
    <div class="rounded-xl border border-neutral/40 bg-card/30 p-6">
        <h3 class="mb-4 text-sm font-bold uppercase tracking-wider text-muted">Resources</h3>
        <div class="space-y-3">
            @foreach($specs as $spec)
            <div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem">
                <span style="color:var(--color-muted);font-size:0.875rem">{{ $spec['label'] }}</span>
                <span style="font-weight:600;font-variant-numeric:tabular-nums">{{ $spec['value'] }}</span>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- ── What's Included Card ── --}}
    @if(count($includedItems) > 0)
    <div class="rounded-xl border border-neutral/40 bg-card/30 p-6">
        <h3 class="mb-4 text-sm font-bold uppercase tracking-wider text-muted">What's Included</h3>
        <div class="space-y-3">
            @foreach($includedItems as $item)
            <div style="display:flex;align-items:center;gap:0.625rem">
                <svg style="width:1rem;height:1rem;color:var(--color-success);flex-shrink:0" viewBox="0 0 24 24" fill="currentColor"><path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22ZM17.4571 9.45711L11 15.9142L6.79289 11.7071L8.20711 10.2929L11 13.0858L16.0429 8.04289L17.4571 9.45711Z"/></svg>
                <span style="font-size:0.875rem">{{ $item['label'] }}</span>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- ── Template Info (if available) ── --}}
    @if(!empty($templateName) && !empty($templateDesc))
    <div class="rounded-xl border border-neutral/40 bg-card/30 p-6">
        <div class="flex items-start gap-4">
            <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 border border-primary/15">
                <x-ri-box-3-fill class="size-5 text-primary" />
            </div>
            <div>
                <h3 class="font-display text-base font-bold text-base">{{ $templateName }}</h3>
                <p class="mt-1 text-sm leading-relaxed text-muted">{{ $templateDesc }}</p>
            </div>
        </div>
    </div>
    @endif

</div>
