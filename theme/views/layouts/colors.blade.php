{{-- ═══════════════════════════════════════════════════════════════════
     CATALYST OBSIDIAN DESIGN SYSTEM — Paymenter Color Tokens

     These are FALLBACK defaults. When "Auto-sync Colors from Catalyst"
     is enabled, the catalyst-sync.js script fetches the live theme from
     the Catalyst panel and injects a <style> block that overrides ALL
     of these variables for both :root (light) and .dark modes.

     Every Catalyst theme color is synced:
       primaryColor, secondaryColor, accentColor
       light/dark: Background, Foreground, Card, Surface1/2/3, Border, Muted
       Semantic: success, warning, danger, info
       Layout: borderRadius
     ═══════════════════════════════════════════════════════════════════ --}}
<style>
    :root {
        /* ── Branding Colors (Light Mode fallbacks) ── */
        --color-primary: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('primary', '174 80% 46%'))) }};
        --color-secondary: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('secondary', '240 4.8% 95.9%'))) }};
        --color-neutral: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('neutral', '240 5.9% 90%'))) }};

        /* ── Text Colors (Light Mode) ── */
        --color-base: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('base', '240 10% 3.9%'))) }};
        --color-muted: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('muted', '240 5% 64.9%'))) }};
        --color-inverted: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('inverted', '0 0% 100%'))) }};

        /* ── State Colors (same both modes) ── */
        --color-success: 160 84% 39%;
        --color-error: 0 84% 60%;
        --color-warning: 38 92% 50%;
        --color-inactive: 0 0% 63%;
        --color-info: 217 91% 60%;

        /* ── Background Colors (Light Mode) ── */
        --color-background: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('background', '0 0% 100%'))) }};
        --color-background-secondary: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('background-secondary', '240 4.8% 95.9%'))) }};

        /* ── Card / Surface colors (Light Mode) ── */
        --color-card: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('background', '0 0% 100%'))) }};
        --color-surface2: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('background-secondary', '240 4.8% 95.9%'))) }};
        --color-surface3: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('neutral', '240 5.9% 90%'))) }};
    }

    .dark {
        /* ── Branding Colors (Dark Mode fallbacks) ── */
        --color-primary: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-primary', '174 80% 46%'))) }};
        --color-secondary: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-secondary', '240 3.7% 15.9%'))) }};
        --color-neutral: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-neutral', '240 3.7% 15.9%'))) }};

        /* ── Text Colors (Dark Mode) ── */
        --color-base: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-base', '0 0% 98%'))) }};
        --color-muted: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-muted', '240 5% 64.9%'))) }};
        --color-inverted: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-inverted', '240 10% 3.9%'))) }};

        /* ── Background Colors (Dark Mode) ── */
        --color-background: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-background', '240 10% 3.9%'))) }};
        --color-background-secondary: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-background-secondary', '240 10% 5.9%'))) }};

        /* ── Card / Surface colors (Dark Mode) ── */
        --color-card: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-background', '240 10% 3.9%'))) }};
        --color-surface2: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-background-secondary', '240 3.7% 15.9%'))) }};
        --color-surface3: {{ str_replace(',', '', preg_replace('/^hsl\((.+)\)$/', '$1', theme('dark-neutral', '240 5.9% 24%'))) }};
    }
</style>

{{-- Auto-sync trigger — sets window.__catalystThemeUrl for catalyst-sync.js --}}
@if(theme('sync_catalyst_colors', true))
<script>
window.__catalystThemeUrl = {{ Js::from(theme('catalyst_panel_url', '')) }};
</script>
@endif
