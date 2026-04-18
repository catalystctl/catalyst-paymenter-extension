{{-- ═════════════════════════════════════════════════════════════════════
     CATALYST OBSIDIAN — Products Index (Category View)

     Displays child categories and products within a parent category.
     Left sidebar for category navigation, main area for content.
     ═══════════════════════════════════════════════════════════════════ --}}
<div class="space-y-8">

    {{-- ── Category Header ── --}}
    <div class="text-center">
        <a href="{{ url('/') }}" wire:navigate class="mb-4 inline-flex items-center gap-1.5 text-sm text-muted hover:text-base transition-colors">
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
            {{ __('All Services') }}
        </a>
        <h1 class="font-display text-3xl font-bold tracking-tight text-base sm:text-4xl">{{ $category->name }}</h1>
        @if($category->description)
        <div class="mx-auto mt-3 max-w-2xl">
            <article class="prose prose-sm dark:prose-invert text-muted">{!! $category->description !!}</article>
        </div>
        @endif
    </div>

    <div class="flex flex-col gap-8 lg:flex-row lg:gap-10">

        {{-- ── Sidebar: Category Navigation ── --}}
        <aside class="w-full shrink-0 lg:w-56">
            <nav class="flex gap-1 overflow-x-auto pb-2 lg:flex-col lg:overflow-visible lg:pb-0 lg:sticky lg:top-24">
                @foreach ($categories as $ccategory)
                <a href="{{ route('category.show', ['category' => $ccategory->slug]) }}" wire:navigate
                   class="relative flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm font-medium whitespace-nowrap transition-colors
                       {{ $category->id == $ccategory->id ? 'bg-primary/10 text-primary' : 'text-muted hover:bg-card/60 hover:text-base' }}">
                    @if ($ccategory->image)
                    <img src="{{ Storage::url($ccategory->image) }}" alt="{{ $ccategory->name }}" class="size-5 shrink-0 rounded object-cover">
                    @endif
                    <span>{{ $ccategory->name }}</span>
                </a>
                @endforeach
            </nav>
        </aside>

        {{-- ── Main Content ── --}}
        <div class="min-w-0 flex-1 space-y-8">

            {{-- ── Child Categories ── --}}
            @if(count($childCategories) >= 1)
            <section>
                <h2 class="font-display text-lg font-semibold text-base mb-4">{{ __('Categories') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($childCategories as $childCategory)
                    <a href="{{ route('category.show', ['category' => $childCategory->slug]) }}" wire:navigate
                       class="group flex flex-col rounded-xl border border-neutral/40 bg-card/30 p-5 transition-all duration-300 hover:border-primary/30 hover:bg-card/60 hover:-translate-y-0.5">
                        @if ($childCategory->image)
                        <div class="relative mb-3 overflow-hidden rounded-lg aspect-video bg-background-secondary">
                            <img src="{{ Storage::url($childCategory->image) }}" alt="{{ $childCategory->name }}"
                                class="size-full object-cover transition-transform duration-500 group-hover:scale-105">
                        </div>
                        @endif
                        <h3 class="font-display text-base font-bold text-base group-hover:text-primary transition-colors">
                            {{ $childCategory->name }}
                        </h3>
                        @if(theme('show_category_description', true) && $childCategory->description)
                        <p class="mt-1.5 text-sm text-muted line-clamp-2">{!! $childCategory->description !!}</p>
                        @endif
                        <div class="mt-auto pt-3 flex items-center gap-1.5 text-sm font-medium text-primary opacity-0 transition-opacity group-hover:opacity-100">
                            {{ __('common.button.view') }}
                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        </div>
                    </a>
                    @endforeach
                </div>
            </section>
            @endif

            {{-- ── Products ── --}}
            @if(count($products) > 0)
            <section>
                <h2 class="font-display text-lg font-semibold text-base mb-4">{{ __('Products') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($products as $product)
                    @php
                        $pSettings = [];
                        foreach($product->settings as $s) {
                            $pSettings[$s->key] = $s->value;
                        }
                        $hasSpecs = !empty($pSettings['memory_mb']) || !empty($pSettings['cpu_cores']) || !empty($pSettings['disk_mb']);
                        $templateName = '';
                        if (!empty($pSettings['template_id']) && $product->server) {
                            try {
                                $extName = $product->server->extension;
                                $extClass = class_exists($extName) ? $extName : ('Paymenter\\Extensions\\Servers\\' . $extName . '\\' . $extName);
                                if (class_exists($extClass)) {
                                    $extObj = new $extClass();
                                    $configs = $extObj->getProductConfig($pSettings);
                                    foreach ($configs as $cfg) {
                                        if (($cfg['name'] ?? '') === 'template_id' && isset($cfg['options'][$pSettings['template_id']])) {
                                            $parts = explode(' — ', $cfg['options'][$pSettings['template_id']], 2);
                                            $templateName = $parts[0];
                                        }
                                    }
                                }
                            } catch (\Throwable $e) {}
                        }
                    @endphp
                    <a href="{{ route('products.show', ['category' => $product->category, 'product' => $product->slug]) }}" wire:navigate
                       class="group flex flex-col rounded-xl border border-neutral/40 bg-card/30 p-5 transition-all duration-300 hover:border-primary/30 hover:bg-card/60 hover:shadow-[0_4px_24px_-4px_rgb(0_0_0/0.08)] dark:hover:shadow-[0_4px_24px_-4px_rgb(0_0_0/0.4)]">

                        {{-- Product Image / Icon Placeholder --}}
                        @if ($product->image)
                        <div class="relative mb-4 overflow-hidden rounded-lg aspect-video bg-background-secondary">
                            <img src="{{ Storage::url($product->image) }}" alt="{{ $product->name }}"
                                class="size-full object-cover transition-transform duration-500 group-hover:scale-105">
                        </div>
                        @else
                        <div class="mb-4 flex size-12 items-center justify-center rounded-xl bg-primary/10 border border-primary/15">
                            <x-ri-gamepad-fill class="size-6 text-primary" />
                        </div>
                        @endif

                        {{-- Name + Price --}}
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="font-display text-base font-bold text-base group-hover:text-primary transition-colors">
                                {{ $product->name }}
                            </h3>
                            <span class="shrink-0 rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-semibold text-primary">
                                {{ $product->price()->formatted->price }}
                            </span>
                        </div>

                        {{-- Template tag --}}
                        @if(!empty($templateName))
                        <span class="mt-1.5 inline-flex items-center gap-1 rounded-md bg-background-secondary px-2 py-0.5 text-xs text-muted">
                            <x-ri-box-3-fill class="size-3" />
                            {{ $templateName }}
                        </span>
                        @endif

                        {{-- Description snippet --}}
                        @if($product->description)
                        <p class="mt-2 text-sm text-muted line-clamp-2">{!! $product->description !!}</p>
                        @endif

                        {{-- Spec badges --}}
                        @if($hasSpecs)
                        <div class="mt-auto pt-3 flex flex-wrap gap-2">
                            @if(!empty($pSettings['memory_mb']))
                            <span class="inline-flex items-center gap-1 rounded-md border border-neutral/30 px-2 py-1 text-xs text-muted">
                                <x-ri-sticky-note-fill class="size-3 text-primary/60" />
                                {{ number_format((int)$pSettings['memory_mb']) }} MB RAM
                            </span>
                            @endif
                            @if(!empty($pSettings['cpu_cores']))
                            <span class="inline-flex items-center gap-1 rounded-md border border-neutral/30 px-2 py-1 text-xs text-muted">
                                <x-ri-cpu-fill class="size-3 text-primary/60" />
                                {{ $pSettings['cpu_cores'] }} Core{{ $pSettings['cpu_cores'] > 1 ? 's' : '' }}
                            </span>
                            @endif
                            @if(!empty($pSettings['disk_mb']))
                            <span class="inline-flex items-center gap-1 rounded-md border border-neutral/30 px-2 py-1 text-xs text-muted">
                                <x-ri-hard-drive-3-fill class="size-3 text-primary/60" />
                                {{ number_format((int)$pSettings['disk_mb']) }} MB Disk
                            </span>
                            @endif
                        </div>
                        @endif

                        {{-- Out of stock badge --}}
                        @if($product->stock === 0)
                        <div class="mt-3">
                            <span class="inline-flex items-center gap-1 rounded-full bg-error/10 px-2.5 py-1 text-xs font-medium text-error">
                                <x-ri-close-circle-fill class="size-3" />
                                {{ __('product.out_of_stock', ['product' => '']) }}
                            </span>
                        </div>
                        @endif

                        {{-- View link --}}
                        <div class="mt-3 flex items-center gap-1.5 text-sm font-medium text-primary opacity-0 transition-opacity group-hover:opacity-100">
                            {{ __('common.button.view') }}
                            <svg class="size-3.5 transition-transform group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                        </div>
                    </a>
                    @endforeach
                </div>
            </section>
            @endif

        </div>
    </div>
</div>
