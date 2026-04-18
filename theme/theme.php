<?php

return [
    'name' => 'Catalyst',
    'author' => 'Catalyst Integration',
    'url' => 'https://catalyst.host',
    'description' => 'Dark-first industrial control panel theme matching Catalyst\'s Obsidian design system. Features a fully customizable homepage builder and auto-syncs colors from your Catalyst panel.',

    'settings' => [

        // ═══════════════════════════════════════════════════════════
        //  GENERAL
        // ═══════════════════════════════════════════════════════════
        [
            'name' => 'direct_checkout',
            'label' => 'Direct Checkout',
            'type' => 'checkbox',
            'default' => true,
            'database_type' => 'boolean',
            'description' => 'Skip product overview, go directly to checkout',
        ],
        [
            'name' => 'small_images',
            'label' => 'Small Category Images',
            'type' => 'checkbox',
            'default' => false,
            'database_type' => 'boolean',
            'description' => 'Show compact inline images instead of large cards',
        ],
        [
            'name' => 'show_category_description',
            'label' => 'Show Category Descriptions',
            'type' => 'checkbox',
            'default' => true,
            'database_type' => 'boolean',
            'description' => 'Show category descriptions on the homepage',
        ],
        [
            'name' => 'logo_display',
            'label' => 'Logo Display',
            'type' => 'select',
            'options' => [
                'logo-only' => 'Logo only',
                'logo-and-name' => 'Logo and Name',
            ],
            'default' => 'logo-and-name',
        ],

        // ═══════════════════════════════════════════════════════════
        //  HOMEPAGE BUILDER — HERO BANNER
        // ═══════════════════════════════════════════════════════════
        [
            'name' => 'hero_enabled',
            'label' => '🏠 Hero Banner',
            'type' => 'checkbox',
            'default' => true,
            'database_type' => 'boolean',
            'description' => 'Show the large hero section at the top of the homepage',
        ],
        [
            'name' => 'hero_badge',
            'label' => 'Hero Badge Text',
            'type' => 'text',
            'default' => '',
            'description' => 'Small pill badge above the title, e.g. "Now with DDoS protection"',
        ],
        [
            'name' => 'hero_icon',
            'label' => 'Hero Icon',
            'type' => 'text',
            'default' => 'server-fill',
            'description' => 'Icon name from Remix Icon (without ri- prefix), e.g. server-fill, gamepad-fill, cloud-fill, shield-check-fill, rocket-2-fill, terminal-box-fill. Leave empty to hide.',
        ],
        [
            'name' => 'hero_title',
            'label' => 'Hero Title',
            'type' => 'text',
            'default' => '',
            'description' => 'Main headline. Leave empty to use your site name.',
        ],
        [
            'name' => 'hero_subtitle',
            'label' => 'Hero Subtitle',
            'type' => 'text',
            'default' => 'Premium game server hosting with enterprise-grade infrastructure.',
            'description' => 'Description text below the title',
        ],
        [
            'name' => 'hero_cta_text',
            'label' => 'Primary CTA Button Text',
            'type' => 'text',
            'default' => 'Get Started',
            'description' => 'Text for the main call-to-action button. Leave empty to hide.',
        ],
        [
            'name' => 'hero_cta_link',
            'label' => 'Primary CTA Link',
            'type' => 'text',
            'default' => '',
            'description' => 'URL for the primary CTA button. Leave empty to link to the product catalog.',
        ],
        [
            'name' => 'hero_cta2_text',
            'label' => 'Secondary CTA Button Text',
            'type' => 'text',
            'default' => 'View Services',
            'description' => 'Text for the secondary (outline) button. Leave empty to hide.',
        ],
        [
            'name' => 'hero_cta2_link',
            'label' => 'Secondary CTA Link',
            'type' => 'text',
            'default' => '',
            'description' => 'URL for the secondary CTA button.',
        ],

        // ═══════════════════════════════════════════════════════════
        //  HOMEPAGE BUILDER — CUSTOM HTML BLOCK
        // ═══════════════════════════════════════════════════════════
        [
            'name' => 'custom_block_enabled',
            'label' => '📝 Custom Content Block',
            'type' => 'checkbox',
            'default' => false,
            'database_type' => 'boolean',
            'description' => 'Show a custom content section (supports Markdown)',
        ],
        [
            'name' => 'custom_block_content',
            'label' => 'Custom Content',
            'type' => 'markdown',
            'default' => '',
            'description' => 'Free-form content displayed in a card. Supports full Markdown with **bold**, *italic*, [links](url), images, and HTML.',
        ],

        // ═══════════════════════════════════════════════════════════
        //  HOMEPAGE BUILDER — FEATURES GRID
        // ═══════════════════════════════════════════════════════════
        [
            'name' => 'features_enabled',
            'label' => '⚡ Features Grid',
            'type' => 'checkbox',
            'default' => true,
            'database_type' => 'boolean',
            'description' => 'Show a grid of feature highlights below the hero',
        ],
        [
            'name' => 'features_heading',
            'label' => 'Features Section Heading',
            'type' => 'text',
            'default' => 'Why Choose Us',
            'description' => 'Section title. Leave empty to hide.',
        ],
        [
            'name' => 'features_subheading',
            'label' => 'Features Subheading',
            'type' => 'text',
            'default' => 'Everything you need to run your game servers',
            'description' => 'Short description below the heading',
        ],
        // Feature 1
        [
            'name' => 'feature_1_icon',
            'label' => 'Feature 1 Icon',
            'type' => 'text',
            'default' => 'cpu-fill',
            'description' => 'Remix Icon name, e.g. cpu-fill, global-fill, flashlight-fill, shield-check-fill, customer-service-2-fill, dashboard-3-fill. Leave empty to hide this feature.',
        ],
        [
            'name' => 'feature_1_title',
            'label' => 'Feature 1 Title',
            'type' => 'text',
            'default' => 'High Performance',
        ],
        [
            'name' => 'feature_1_desc',
            'label' => 'Feature 1 Description',
            'type' => 'text',
            'default' => 'Enterprise-grade hardware with NVMe storage and DDR5 memory.',
        ],
        // Feature 2
        [
            'name' => 'feature_2_icon',
            'label' => 'Feature 2 Icon',
            'type' => 'text',
            'default' => 'global-fill',
        ],
        [
            'name' => 'feature_2_title',
            'label' => 'Feature 2 Title',
            'type' => 'text',
            'default' => 'Global Network',
        ],
        [
            'name' => 'feature_2_desc',
            'label' => 'Feature 2 Description',
            'type' => 'text',
            'default' => 'Multiple locations worldwide for optimal latency.',
        ],
        // Feature 3
        [
            'name' => 'feature_3_icon',
            'label' => 'Feature 3 Icon',
            'type' => 'text',
            'default' => 'flashlight-fill',
        ],
        [
            'name' => 'feature_3_title',
            'label' => 'Feature 3 Title',
            'type' => 'text',
            'default' => 'Instant Setup',
        ],
        [
            'name' => 'feature_3_desc',
            'label' => 'Feature 3 Description',
            'type' => 'text',
            'default' => 'Automated provisioning with your server ready in seconds.',
        ],
        // Feature 4
        [
            'name' => 'feature_4_icon',
            'label' => 'Feature 4 Icon',
            'type' => 'text',
            'default' => 'shield-check-fill',
        ],
        [
            'name' => 'feature_4_title',
            'label' => 'Feature 4 Title',
            'type' => 'text',
            'default' => 'DDoS Protection',
        ],
        [
            'name' => 'feature_4_desc',
            'label' => 'Feature 4 Description',
            'type' => 'text',
            'default' => 'Enterprise DDoS mitigation included with every plan.',
        ],
        // Feature 5
        [
            'name' => 'feature_5_icon',
            'label' => 'Feature 5 Icon',
            'type' => 'text',
            'default' => 'customer-service-2-fill',
        ],
        [
            'name' => 'feature_5_title',
            'label' => 'Feature 5 Title',
            'type' => 'text',
            'default' => '24/7 Support',
        ],
        [
            'name' => 'feature_5_desc',
            'label' => 'Feature 5 Description',
            'type' => 'text',
            'default' => 'Expert support team available around the clock.',
        ],
        // Feature 6
        [
            'name' => 'feature_6_icon',
            'label' => 'Feature 6 Icon',
            'type' => 'text',
            'default' => 'dashboard-3-fill',
        ],
        [
            'name' => 'feature_6_title',
            'label' => 'Feature 6 Title',
            'type' => 'text',
            'default' => 'Easy Management',
        ],
        [
            'name' => 'feature_6_desc',
            'label' => 'Feature 6 Description',
            'type' => 'text',
            'default' => 'Intuitive control panel to manage all your services.',
        ],

        // ═══════════════════════════════════════════════════════════
        //  HOMEPAGE BUILDER — PRODUCT CATEGORIES
        // ═══════════════════════════════════════════════════════════
        [
            'name' => 'categories_enabled',
            'label' => '📦 Product Categories',
            'type' => 'checkbox',
            'default' => true,
            'database_type' => 'boolean',
            'description' => 'Show the product category cards',
        ],
        [
            'name' => 'categories_heading',
            'label' => 'Categories Heading',
            'type' => 'text',
            'default' => 'Services',
            'description' => 'Section title for the categories grid',
        ],
        [
            'name' => 'categories_subheading',
            'label' => 'Categories Subheading',
            'type' => 'text',
            'default' => '',
            'description' => 'Short description. Leave empty to hide.',
        ],

        // ═══════════════════════════════════════════════════════════
        //  HOMEPAGE BUILDER — CTA BANNER (bottom)
        // ═══════════════════════════════════════════════════════════
        [
            'name' => 'cta_banner_enabled',
            'label' => '🚀 Bottom CTA Banner',
            'type' => 'checkbox',
            'default' => false,
            'database_type' => 'boolean',
            'description' => 'Show a bold call-to-action banner at the bottom of the homepage',
        ],
        [
            'name' => 'cta_banner_text',
            'label' => 'CTA Banner Text',
            'type' => 'text',
            'default' => '',
            'description' => 'Large text for the banner, e.g. "Ready to get started?"',
        ],
        [
            'name' => 'cta_banner_button_text',
            'label' => 'CTA Button Text',
            'type' => 'text',
            'default' => 'Order Now',
            'description' => 'Button text inside the banner. Leave empty to hide.',
        ],
        [
            'name' => 'cta_banner_button_link',
            'label' => 'CTA Button Link',
            'type' => 'text',
            'default' => '',
            'description' => 'URL for the CTA button',
        ],

        // ═══════════════════════════════════════════════════════════
        //  CATALYST COLOR SYNC
        // ═══════════════════════════════════════════════════════════
        [
            'name' => 'sync_catalyst_colors',
            'label' => '🎨 Auto-sync Colors from Catalyst',
            'type' => 'checkbox',
            'default' => true,
            'database_type' => 'boolean',
            'description' => 'Automatically fetch and apply colors from your Catalyst panel',
        ],
        [
            'name' => 'catalyst_panel_url',
            'label' => 'Catalyst Panel URL',
            'type' => 'text',
            'default' => '',
            'description' => 'Your Catalyst panel URL for color sync (e.g. https://panel.example.com)',
        ],

        // ═══════════════════════════════════════════════════════════
        //  MANUAL COLOR OVERRIDES (fallback when sync is disabled)
        // ═══════════════════════════════════════════════════════════
        [
            'name' => 'primary',
            'label' => 'Primary Brand Color (Light)',
            'type' => 'color',
            'default' => 'hsl(174, 80%, 46%)',
            'description' => 'Main accent color',
        ],
        [
            'name' => 'secondary',
            'label' => 'Secondary Brand Color (Light)',
            'type' => 'color',
            'default' => 'hsl(240, 4.8%, 95.9%)',
        ],
        [
            'name' => 'neutral',
            'label' => 'Border Color (Light)',
            'type' => 'color',
            'default' => 'hsl(240, 5.9%, 90%)',
        ],
        [
            'name' => 'base',
            'label' => 'Text Color (Light)',
            'type' => 'color',
            'default' => 'hsl(240, 10%, 3.9%)',
        ],
        [
            'name' => 'muted',
            'label' => 'Muted Text (Light)',
            'type' => 'color',
            'default' => 'hsl(240, 5%, 64.9%)',
        ],
        [
            'name' => 'inverted',
            'label' => 'Inverted Text (Light)',
            'type' => 'color',
            'default' => 'hsl(0, 0%, 100%)',
        ],
        [
            'name' => 'background',
            'label' => 'Background (Light)',
            'type' => 'color',
            'default' => 'hsl(0, 0%, 100%)',
        ],
        [
            'name' => 'background-secondary',
            'label' => 'Card/Nav Background (Light)',
            'type' => 'color',
            'default' => 'hsl(240, 4.8%, 95.9%)',
        ],
        [
            'name' => 'dark-primary',
            'label' => 'Primary Brand Color (Dark)',
            'type' => 'color',
            'default' => 'hsl(174, 80%, 46%)',
        ],
        [
            'name' => 'dark-secondary',
            'label' => 'Secondary Brand Color (Dark)',
            'type' => 'color',
            'default' => 'hsl(240, 3.7%, 15.9%)',
        ],
        [
            'name' => 'dark-neutral',
            'label' => 'Border Color (Dark)',
            'type' => 'color',
            'default' => 'hsl(240, 3.7%, 15.9%)',
        ],
        [
            'name' => 'dark-base',
            'label' => 'Text Color (Dark)',
            'type' => 'color',
            'default' => 'hsl(0, 0%, 98%)',
        ],
        [
            'name' => 'dark-muted',
            'label' => 'Muted Text (Dark)',
            'type' => 'color',
            'default' => 'hsl(240, 5%, 64.9%)',
        ],
        [
            'name' => 'dark-inverted',
            'label' => 'Inverted Text (Dark)',
            'type' => 'color',
            'default' => 'hsl(240, 10%, 3.9%)',
        ],
        [
            'name' => 'dark-background',
            'label' => 'Background (Dark)',
            'type' => 'color',
            'default' => 'hsl(240, 10%, 3.9%)',
        ],
        [
            'name' => 'dark-background-secondary',
            'label' => 'Card/Nav Background (Dark)',
            'type' => 'color',
            'default' => 'hsl(240, 10%, 5.9%)',
        ],
    ],
];
