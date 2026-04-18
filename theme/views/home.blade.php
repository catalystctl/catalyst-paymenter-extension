{{-- ═════════════════════════════════════════════════════════════════════
     CATALYST OBSIDIAN — Home Page
     ═══════════════════════════════════════════════════════════════════ --}}
<div class="relative overflow-hidden">

    {{-- ── Atmospheric Background ── --}}
    <div class="pointer-events-none fixed inset-0 -z-10">
        <div class="absolute -top-40 -right-40 h-96 w-96 rounded-full bg-primary/[0.04] blur-[100px]"></div>
        <div class="absolute top-1/3 -left-40 h-96 w-96 rounded-full bg-primary/[0.03] blur-[100px]"></div>
        <div class="absolute -bottom-40 right-1/4 h-96 w-96 rounded-full bg-primary/[0.02] blur-[100px]"></div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════
         SECTION 1 — HERO BANNER
         ═══════════════════════════════════════════════════════════════ --}}
    @php
        $hero_badge = theme('hero_badge') ?: '';
        $hero_icon = theme('hero_icon') ?: 'server-fill';
        $hero_title = theme('hero_title') ?: config('app.name');
        $hero_subtitle = theme('hero_subtitle') ?: 'Premium game server hosting with enterprise-grade infrastructure.';
        $hero_cta = theme('hero_cta_text') ?: 'Get Started';
        $hero_cta_link = theme('hero_cta_link') ?: '';
        $hero_cta2 = theme('hero_cta2_text') ?: 'View Services';
        $hero_cta2_link = theme('hero_cta2_link') ?: '';
    @endphp

    @if(theme('hero_enabled', true))
    <section class="relative py-16 sm:py-20 lg:py-28 text-center">
        <div class="mx-auto max-w-3xl px-4">
            @if(!empty($hero_badge))
            <div class="inline-flex items-center gap-2 rounded-full border border-neutral/60 bg-card/50 px-4 py-1.5 text-xs font-medium text-muted backdrop-blur-sm mb-6">
                {{ $hero_badge }}
            </div>
            @endif

            @if(!empty($hero_icon))
            <div class="mx-auto mb-6 flex size-16 items-center justify-center rounded-2xl bg-primary/10 border border-primary/20">
                <x-ri-{{ $hero_icon }} class="size-8 text-primary" />
            </div>
            @endif

            <h1 class="font-display text-4xl font-extrabold tracking-tight text-base sm:text-5xl lg:text-6xl">
                {{ $hero_title }}
            </h1>

            <p class="mx-auto mt-6 max-w-xl text-lg text-muted leading-relaxed sm:text-xl">
                {!! nl2br(e($hero_subtitle)) !!}
            </p>

            @if(!empty($hero_cta))
            <div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="{{ $hero_cta_link ?: url('/') }}" wire:navigate>
                    <button class="inline-flex items-center gap-2 rounded-lg bg-primary px-6 py-3 text-sm font-semibold text-inverted shadow-sm transition-all duration-200 hover:bg-primary/90 active:scale-[0.98]">
                        {{ $hero_cta }}
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                    </button>
                </a>
                @if(!empty($hero_cta2))
                <a href="{{ $hero_cta2_link ?: route('services') }}" wire:navigate>
                    <button class="inline-flex items-center gap-2 rounded-lg border border-neutral bg-transparent px-6 py-3 text-sm font-semibold text-base transition-all duration-200 hover:bg-background-secondary">
                        {{ $hero_cta2 }}
                    </button>
                </a>
                @endif
            </div>
            @endif
        </div>
    </section>
    @endif


    {{-- ═══════════════════════════════════════════════════════════════
         SECTION 2 — CUSTOM HTML BLOCK
         ═══════════════════════════════════════════════════════════════ --}}
    @php
        $custom_content = theme('custom_block_content') ?: '';
    @endphp
    @if(theme('custom_block_enabled', false) && !empty($custom_content))
    <section class="py-8">
        <div class="mx-auto max-w-4xl px-4">
            <div class="rounded-xl border border-neutral/50 bg-card/40 p-8 sm:p-10 backdrop-blur-sm text-center">
                {!! Str::markdown($custom_content, [
                    'allow_unsafe_links' => false,
                    'renderer' => ['soft_break' => "<br>"]
                ]) !!}
            </div>
        </div>
    </section>
    @endif


    {{-- ═══════════════════════════════════════════════════════════════
         SECTION 3 — FEATURES GRID
         ═══════════════════════════════════════════════════════════════ --}}
    @php
        $feature_defaults = [
            1 => ['icon' => 'cpu-fill', 'title' => 'High Performance', 'desc' => 'Enterprise-grade hardware with NVMe storage and DDR5 memory.'],
            2 => ['icon' => 'global-fill', 'title' => 'Global Network', 'desc' => 'Multiple locations worldwide for optimal latency.'],
            3 => ['icon' => 'flashlight-fill', 'title' => 'Instant Setup', 'desc' => 'Automated provisioning with your server ready in seconds.'],
            4 => ['icon' => 'shield-check-fill', 'title' => 'DDoS Protection', 'desc' => 'Enterprise DDoS mitigation included with every plan.'],
            5 => ['icon' => 'customer-service-2-fill', 'title' => '24/7 Support', 'desc' => 'Expert support team available around the clock.'],
            6 => ['icon' => 'dashboard-3-fill', 'title' => 'Easy Management', 'desc' => 'Intuitive control panel to manage all your services.'],
        ];
        $features = [];
        for ($i = 1; $i <= 6; $i++) {
            $icon = theme("feature_{$i}_icon") ?: ($feature_defaults[$i]['icon'] ?? '');
            if (empty($icon)) continue;
            $features[] = [
                'icon' => $icon,
                'title' => theme("feature_{$i}_title") ?: ($feature_defaults[$i]['title'] ?? ''),
                'desc'  => theme("feature_{$i}_desc") ?: ($feature_defaults[$i]['desc'] ?? ''),
            ];
        }
        $feat_heading = theme('features_heading') ?: 'Why Choose Us';
        $feat_sub = theme('features_subheading') ?: '';
    @endphp

    @if(theme('features_enabled', true) && count($features) > 0)
    <section class="py-12 sm:py-16">
        <div class="mx-auto max-w-6xl px-4">
            @if(!empty($feat_heading))
            <div class="text-center mb-10">
                <h2 class="font-display text-2xl font-bold tracking-tight text-base sm:text-3xl">{{ $feat_heading }}</h2>
                @if(!empty($feat_sub))
                <p class="mt-3 text-muted">{{ $feat_sub }}</p>
                @endif
            </div>
            @endif
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($features as $feature)
                <div class="group relative rounded-xl border border-neutral/40 bg-card/30 p-6 transition-all duration-300 hover:border-primary/30 hover:bg-card/60 hover:shadow-[0_4px_24px_-4px_rgb(0_0_0/0.08)] dark:hover:shadow-[0_4px_24px_-4px_rgb(0_0_0/0.4)]">
                    <div class="mb-4 flex size-11 items-center justify-center rounded-xl bg-primary/10 border border-primary/15 text-primary transition-colors group-hover:bg-primary/15">
                        <x-ri-{{ $feature['icon'] }} class="size-5" />
                    </div>
                    <h3 class="font-display text-base font-bold text-base">{{ $feature['title'] }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-muted">{{ $feature['desc'] }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif


    {{-- ═══════════════════════════════════════════════════════════════
         SECTION 4 — PRODUCT CATEGORIES
         ═══════════════════════════════════════════════════════════════ --}}
    @php
        $cat_heading = theme('categories_heading') ?: 'Services';
        $cat_sub = theme('categories_subheading') ?: '';
    @endphp

    @if(theme('categories_enabled', true) && $categories->count() > 0)
    <section class="py-12 sm:py-16">
        <div class="mx-auto max-w-6xl px-4">
            <div class="text-center mb-10">
                <h2 class="font-display text-2xl font-bold tracking-tight text-base sm:text-3xl">{{ $cat_heading }}</h2>
                @if(!empty($cat_sub))
                <p class="mt-3 text-muted">{{ $cat_sub }}</p>
                @endif
            </div>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($categories as $category)
                <a href="{{ route('category.show', ['category' => $category->slug]) }}" wire:navigate
                   class="group flex flex-col rounded-xl border border-neutral/40 bg-card/30 p-5 transition-all duration-300 hover:border-primary/30 hover:bg-card/60 hover:shadow-[0_4px_24px_-4px_rgb(0_0_0/0.08)] dark:hover:shadow-[0_4px_24px_-4px_rgb(0_0_0/0.4)] hover:-translate-y-0.5">
                    @if ($category->image && !theme('small_images', false))
                    <div class="relative mb-4 overflow-hidden rounded-lg aspect-video bg-background-secondary">
                        <img src="{{ Storage::url($category->image) }}" alt="{{ $category->name }}"
                            class="size-full object-cover transition-transform duration-500 group-hover:scale-105">
                    </div>
                    @endif

                    <div class="flex items-start justify-between gap-3">
                        <h3 class="font-display text-base font-bold text-base group-hover:text-primary transition-colors">
                            {{ $category->name }}
                        </h3>
                        @if(theme('small_images', false) && $category->image)
                        <img src="{{ Storage::url($category->image) }}" alt="{{ $category->name }}" class="size-9 shrink-0 rounded-lg object-cover">
                        @endif
                    </div>

                    @if(theme('show_category_description', true) && $category->description)
                    <p class="mt-2 flex-1 text-sm leading-relaxed text-muted line-clamp-2">
                        {!! $category->description !!}
                    </p>
                    @endif

                    <div class="mt-4 flex items-center gap-1.5 text-sm font-medium text-primary opacity-0 transition-all duration-300 group-hover:opacity-100">
                        {{ __('common.button.view_all') }}
                        <svg class="size-3.5 transition-transform group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                    </div>
                </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif


    {{-- ═══════════════════════════════════════════════════════════════
         SECTION 5 — CTA BANNER (bottom)
         ═══════════════════════════════════════════════════════════════ --}}
    @php
        $cta_text = theme('cta_banner_text') ?: '';
        $cta_btn = theme('cta_banner_button_text') ?: '';
        $cta_btn_link = theme('cta_banner_button_link') ?: '';
    @endphp

    @if(theme('cta_banner_enabled', false) && !empty($cta_text))
    <section class="py-8">
        <div class="mx-auto max-w-4xl px-4">
            <div class="relative overflow-hidden rounded-2xl bg-primary px-8 py-10 text-center sm:px-12">
                <div class="pointer-events-none absolute -top-10 -right-10 h-40 w-40 rounded-full bg-white/10 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-10 -left-10 h-40 w-40 rounded-full bg-white/5 blur-3xl"></div>

                <h2 class="relative font-display text-2xl font-bold text-inverted sm:text-3xl">
                    {!! nl2br(e($cta_text)) !!}
                </h2>

                @if(!empty($cta_btn))
                <div class="relative mt-6">
                    <a href="{{ $cta_btn_link ?: url('/') }}" wire:navigate>
                        <button class="inline-flex items-center gap-2 rounded-lg bg-inverted px-6 py-3 text-sm font-semibold text-primary shadow-sm transition-all duration-200 hover:opacity-90 active:scale-[0.98]">
                            {{ $cta_btn }}
                        </button>
                    </a>
                </div>
                @endif
            </div>
        </div>
    </section>
    @endif


    <div class="h-8"></div>
    {!! hook('pages.home') !!}
</div>
