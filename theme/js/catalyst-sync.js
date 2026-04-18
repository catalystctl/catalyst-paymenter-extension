/**
 * ═══════════════════════════════════════════════════════════════════
 * CATALYST OBSIDIAN — Full Color Sync Engine
 *
 * Fetches theme settings from the Catalyst panel's public API and
 * applies EVERY color to Paymenter's CSS variable system in real-time.
 * Re-syncs on dark mode toggle to apply the correct light/dark palette.
 *
 * Color mapping:
 *   Catalyst API Key          → Paymenter CSS Var          → Catalyst CSS Var
 *   ─────────────────────────────────────────────────────────────────────────
 *   primaryColor              → --color-primary            → --primary
 *   secondaryColor            → --color-secondary          → --secondary
 *   accentColor               → --color-accent             → --accent
 *   themeColors.lightBackground   → --color-background     → --background
 *   themeColors.lightForeground   → --color-base           → --foreground
 *   themeColors.lightMuted        → --color-muted          → --muted
 *   themeColors.lightBorder       → --color-neutral        → --border
 *   themeColors.lightSurface1     → --color-background-secondary → --surface-1
 *   themeColors.lightSurface2     → --color-secondary      → --surface-2
 *   themeColors.lightSurface3     → (new: --color-surface3) → --surface-3
 *   themeColors.lightCard         → --color-card           → --card
 *   themeColors.darkBackground    → .dark --color-background  → .dark --background
 *   themeColors.darkForeground    → .dark --color-base        → .dark --foreground
 *   themeColors.darkMuted         → .dark --color-muted       → .dark --muted
 *   themeColors.darkBorder        → .dark --color-neutral     → .dark --border
 *   themeColors.darkSurface1      → .dark --color-background-secondary → .dark --surface-1
 *   themeColors.darkSurface2      → .dark --color-secondary  → .dark --surface-2
 *   themeColors.darkSurface3      → .dark --color-surface3   → .dark --surface-3
 *   themeColors.darkCard          → .dark --color-card       → .dark --card
 *   themeColors.successColor      → --color-success         → --success
 *   themeColors.warningColor      → --color-warning         → --warning
 *   themeColors.dangerColor       → --color-error           → --danger
 *   themeColors.infoColor         → --color-info            → --info
 *   themeColors.borderRadius      → --radius                → --radius
 * ═══════════════════════════════════════════════════════════════════
 */

// ─── Pure hex → HSL converter ───
function catalystHexToHSL(hex) {
    if (!hex || typeof hex !== 'string' || !hex.startsWith('#') || hex.length < 7) return null;
    hex = hex.replace('#', '');
    const r = parseInt(hex.substring(0, 2), 16) / 255;
    const g = parseInt(hex.substring(2, 4), 16) / 255;
    const b = parseInt(hex.substring(4, 6), 16) / 255;
    const max = Math.max(r, g, b), min = Math.min(r, g, b);
    let h = 0, sat = 0;
    const l = (max + min) / 2;
    if (max !== min) {
        const d = max - min;
        sat = l > 0.5 ? d / (2 - max - min) : d / (max + min);
        if (max === r) h = ((g - b) / d + (g < b ? 6 : 0)) / 6;
        else if (max === g) h = ((b - r) / d + 2) / 6;
        else h = ((r - g) / d + 4) / 6;
    }
    return `${Math.round(h * 360)} ${Math.round(sat * 100)}% ${Math.round(l * 100)}%`;
}

// ─── Generate primary color scale (50-900) ───
function catalystGenerateColorScale(baseHSL) {
    const parts = baseHSL.split(' ');
    const hue = parseInt(parts[0]);
    const sat = parseInt(parts[1]);
    const baseLightness = parseInt(parts[2]);
    return {
        '50':  `${hue} ${Math.min(sat + 10, 100)}% 95%`,
        '100': `${hue} ${Math.min(sat + 10, 100)}% 90%`,
        '200': `${hue} ${Math.min(sat + 5, 100)}% 80%`,
        '300': `${hue} ${sat}% 70%`,
        '400': `${hue} ${sat}% 60%`,
        '500': baseHSL,
        '600': `${hue} ${sat}% ${Math.max(baseLightness - 10, 20)}%`,
        '700': `${hue} ${Math.min(sat + 5, 100)}% ${Math.max(baseLightness - 20, 15)}%`,
        '800': `${hue} ${Math.min(sat + 10, 100)}% ${Math.max(baseLightness - 30, 10)}%`,
        '900': `${hue} ${Math.min(sat + 15, 100)}% ${Math.max(baseLightness - 40, 5)}%`,
    };
}

// ─── Determine if a color is "light" (for foreground contrast) ───
function catalystIsLightColor(hsl) {
    const l = parseInt(hsl.split(' ')[2]);
    return l > 55;
}

// ─── Create a <style> element for Catalyst's bare CSS vars ───
// Paymenter uses --color-* but Catalyst components may reference bare --primary, --background, etc.
// We inject both names so everything works.
let catalystStyleEl = null;

function catalystInjectStyle(css) {
    if (catalystStyleEl) {
        catalystStyleEl.textContent = css;
    } else {
        catalystStyleEl = document.createElement('style');
        catalystStyleEl.id = 'catalyst-theme-sync';
        catalystStyleEl.textContent = css;
        document.head.appendChild(catalystStyleEl);
    }
}

// ─── Build the complete CSS for both :root (light) and .dark ───
// This is the single source of truth for ALL theme variables.
function catalystBuildCSS(settings) {
    const c = settings.themeColors || {};

    // ── Convert all hex values to HSL ──
    const primaryHSL    = catalystHexToHSL(settings.primaryColor);
    const secondaryHSL  = catalystHexToHSL(settings.secondaryColor);
    const accentHSL     = catalystHexToHSL(settings.accentColor);
    const successHSL    = catalystHexToHSL(c.successColor);
    const warningHSL    = catalystHexToHSL(c.warningColor);
    const dangerHSL     = catalystHexToHSL(c.dangerColor);
    const infoHSL       = catalystHexToHSL(c.infoColor);

    const lightBgHSL    = catalystHexToHSL(c.lightBackground);
    const lightFgHSL    = catalystHexToHSL(c.lightForeground);
    const lightCardHSL  = catalystHexToHSL(c.lightCard);
    const lightMutedHSL = catalystHexToHSL(c.lightMuted);
    const lightBorderHSL= catalystHexToHSL(c.lightBorder);
    const lightS1HSL    = catalystHexToHSL(c.lightSurface1);
    const lightS2HSL    = catalystHexToHSL(c.lightSurface2);
    const lightS3HSL    = catalystHexToHSL(c.lightSurface3);

    const darkBgHSL     = catalystHexToHSL(c.darkBackground);
    const darkFgHSL     = catalystHexToHSL(c.darkForeground);
    const darkCardHSL   = catalystHexToHSL(c.darkCard);
    const darkMutedHSL  = catalystHexToHSL(c.darkMuted);
    const darkBorderHSL = catalystHexToHSL(c.darkBorder);
    const darkS1HSL     = catalystHexToHSL(c.darkSurface1);
    const darkS2HSL     = catalystHexToHSL(c.darkSurface2);
    const darkS3HSL     = catalystHexToHSL(c.darkSurface3);

    const borderRadius  = c.borderRadius || '0.5rem';

    // ── Primary color scale ──
    const primaryScale = primaryHSL ? catalystGenerateColorScale(primaryHSL) : {};
    const primaryForeground = primaryHSL
        ? (catalystIsLightColor(primaryHSL) ? '0 0% 9%' : '0 0% 100%')
        : null;

    // ── Helpers ──
    const v = (hsl) => hsl || 'unset';
    const muted = (hsl) => hsl ? `${hsl} / 0.15` : 'unset';

    let css = '';

    // ══════════════════════════════════════════
    // :root — LIGHT MODE
    // ══════════════════════════════════════════
    css += ':root {\n';

    // Paymenter --color-* variables
    if (primaryHSL)   css += `  --color-primary: ${primaryHSL};\n`;
    if (secondaryHSL) css += `  --color-secondary: ${secondaryHSL};\n`;
    if (lightBgHSL)   css += `  --color-background: ${lightBgHSL};\n`;
    if (lightFgHSL)   css += `  --color-base: ${lightFgHSL};\n`;
    if (lightMutedHSL)css += `  --color-muted: ${lightMutedHSL};\n`;
    if (lightBorderHSL) css += `  --color-neutral: ${lightBorderHSL};\n`;
    if (lightS1HSL)   css += `  --color-background-secondary: ${lightS1HSL};\n`;
    if (lightS2HSL)   css += `  --color-surface2: ${lightS2HSL};\n`;
    if (lightS3HSL)   css += `  --color-surface3: ${lightS3HSL};\n`;
    if (lightCardHSL) css += `  --color-card: ${lightCardHSL};\n`;

    // State colors
    if (successHSL) css += `  --color-success: ${successHSL};\n`;
    if (warningHSL) css += `  --color-warning: ${warningHSL};\n`;
    if (dangerHSL)  css += `  --color-error: ${dangerHSL};\n`;
    if (infoHSL)    css += `  --color-info: ${infoHSL};\n`;

    // Inverted (text on primary bg)
    const lightInverted = lightFgHSL || '0 0% 100%';
    css += `  --color-inverted: ${lightInverted};\n`;

    // ── Catalyst-compatible bare CSS vars (light) ──
    if (primaryHSL) {
        css += `  --primary: ${primaryHSL};\n`;
        for (const [shade, value] of Object.entries(primaryScale)) {
            css += `  --primary-${shade}: ${value};\n`;
        }
        if (primaryForeground) css += `  --primary-foreground: ${primaryForeground};\n`;
    }
    if (secondaryHSL) {
        css += `  --secondary: ${v(lightS2HSL)};\n`;
        css += `  --secondary-foreground: ${v(lightFgHSL)};\n`;
    }
    if (accentHSL) {
        css += `  --accent: ${accentHSL};\n`;
        css += `  --accent-foreground: ${v(lightBgHSL)};\n`;
    }
    if (lightBgHSL)   css += `  --background: ${lightBgHSL};\n`;
    if (lightFgHSL)   css += `  --foreground: ${lightFgHSL};\n`;
    if (lightCardHSL) css += `  --card: ${lightCardHSL};\n`;
    if (lightCardHSL && lightFgHSL) css += `  --card-foreground: ${lightFgHSL};\n`;
    if (lightBorderHSL) {
        css += `  --border: ${lightBorderHSL};\n`;
        css += `  --input: ${lightBorderHSL};\n`;
    }
    if (lightMutedHSL) {
        css += `  --muted: ${lightMutedHSL};\n`;
        css += `  --muted-foreground: ${lightMutedHSL};\n`;
    }
    if (lightS1HSL) css += `  --surface-0: ${lightS1HSL};\n`;
    if (lightS1HSL) css += `  --surface-1: ${lightS1HSL};\n`;
    if (lightS2HSL) css += `  --surface-2: ${lightS2HSL};\n`;
    if (lightS3HSL) css += `  --surface-3: ${lightS3HSL};\n`;
    if (lightBgHSL && lightFgHSL) css += `  --popover: ${lightBgHSL};\n`;
    if (lightFgHSL) css += `  --popover-foreground: ${lightFgHSL};\n`;
    if (primaryHSL) css += `  --ring: ${primaryHSL};\n`;
    css += `  --radius: ${borderRadius};\n`;

    // Semantic with muted variants
    if (successHSL) { css += `  --success: ${successHSL};\n  --success-muted: ${muted(successHSL)};\n`; }
    if (warningHSL) { css += `  --warning: ${warningHSL};\n  --warning-muted: ${muted(warningHSL)};\n`; }
    if (dangerHSL)  { css += `  --danger: ${dangerHSL};\n  --danger-muted: ${muted(dangerHSL)};\n  --destructive: ${dangerHSL};\n  --destructive-foreground: 0 0% 100%;\n`; }
    if (infoHSL)    { css += `  --info: ${infoHSL};\n  --info-muted: ${muted(infoHSL)};\n`; }

    // Accent-teal backward compat
    if (primaryHSL) {
        css += `  --accent-teal: ${primaryHSL};\n`;
        if (accentHSL) css += `  --accent-teal-light: ${accentHSL};\n`;
        css += `  --accent-teal-muted: ${muted(primaryHSL)};\n`;
    }

    // Scrollbar
    if (lightS1HSL) css += `  --scrollbar-track: ${lightS1HSL};\n`;
    if (lightS3HSL) css += `  --scrollbar-thumb: ${lightS3HSL};\n`;

    // Sonner
    const sonnerBg = lightCardHSL || lightS1HSL || lightBgHSL;
    if (sonnerBg) css += `  --sonner-background: hsl(${sonnerBg});\n`;

    css += '  color-scheme: light;\n';
    css += '}\n\n';

    // ══════════════════════════════════════════
    // .dark — DARK MODE
    // ══════════════════════════════════════════
    css += '.dark {\n';

    // Paymenter --color-* variables
    if (primaryHSL)   css += `  --color-primary: ${primaryHSL};\n`;
    if (secondaryHSL) css += `  --color-secondary: ${secondaryHSL};\n`;
    if (darkBgHSL)    css += `  --color-background: ${darkBgHSL};\n`;
    if (darkFgHSL)    css += `  --color-base: ${darkFgHSL};\n`;
    if (darkMutedHSL) css += `  --color-muted: ${darkMutedHSL};\n`;
    if (darkBorderHSL) css += `  --color-neutral: ${darkBorderHSL};\n`;
    if (darkS1HSL)    css += `  --color-background-secondary: ${darkS1HSL};\n`;
    if (darkS2HSL)    css += `  --color-surface2: ${darkS2HSL};\n`;
    if (darkS3HSL)    css += `  --color-surface3: ${darkS3HSL};\n`;
    if (darkCardHSL)  css += `  --color-card: ${darkCardHSL};\n`;

    // State colors (same in both modes, already set in :root)
    // Dark mode may use slightly brighter variants
    if (successHSL) css += `  --color-success: ${successHSL};\n`;
    if (warningHSL) css += `  --color-warning: ${warningHSL};\n`;
    if (dangerHSL)  css += `  --color-error: ${dangerHSL};\n`;
    if (infoHSL)    css += `  --color-info: ${infoHSL};\n`;

    // Inverted in dark mode
    const darkInverted = darkFgHSL || '0 0% 9%';
    css += `  --color-inverted: ${darkInverted};\n`;

    // ── Catalyst-compatible bare CSS vars (dark) ──
    if (primaryHSL) {
        css += `  --primary: ${primaryHSL};\n`;
        for (const [shade, value] of Object.entries(primaryScale)) {
            css += `  --primary-${shade}: ${value};\n`;
        }
        if (primaryForeground) css += `  --primary-foreground: ${darkFgHSL || '240 10% 3.9%'};\n`;
    }
    if (secondaryHSL) {
        css += `  --secondary: ${v(darkS2HSL)};\n`;
        css += `  --secondary-foreground: ${v(darkFgHSL)};\n`;
    }
    if (accentHSL) {
        css += `  --accent: ${accentHSL};\n`;
        css += `  --accent-foreground: ${v(darkBgHSL)};\n`;
    }
    if (darkBgHSL)   css += `  --background: ${darkBgHSL};\n`;
    if (darkFgHSL)   css += `  --foreground: ${darkFgHSL};\n`;
    if (darkCardHSL) css += `  --card: ${darkCardHSL};\n`;
    if (darkCardHSL && darkFgHSL) css += `  --card-foreground: ${darkFgHSL};\n`;
    if (darkBorderHSL) {
        css += `  --border: ${darkBorderHSL};\n`;
        css += `  --input: ${darkBorderHSL};\n`;
    }
    if (darkMutedHSL) {
        css += `  --muted: ${darkMutedHSL};\n`;
        css += `  --muted-foreground: ${darkMutedHSL};\n`;
    }
    if (darkBgHSL) css += `  --surface-0: ${darkBgHSL};\n`;
    if (darkS1HSL) css += `  --surface-1: ${darkS1HSL};\n`;
    if (darkS2HSL) css += `  --surface-2: ${darkS2HSL};\n`;
    if (darkS3HSL) css += `  --surface-3: ${darkS3HSL};\n`;
    if (darkCardHSL && darkFgHSL) css += `  --popover: ${darkCardHSL};\n`;
    if (darkFgHSL) css += `  --popover-foreground: ${darkFgHSL};\n`;
    if (primaryHSL) css += `  --ring: ${primaryHSL};\n`;

    // Semantic with muted variants
    if (successHSL) { css += `  --success: ${successHSL};\n  --success-muted: ${muted(successHSL)};\n`; }
    if (warningHSL) { css += `  --warning: ${warningHSL};\n  --warning-muted: ${muted(warningHSL)};\n`; }
    if (dangerHSL)  { css += `  --danger: ${dangerHSL};\n  --danger-muted: ${muted(dangerHSL)};\n  --destructive: ${dangerHSL};\n  --destructive-foreground: 0 0% 100%;\n`; }
    if (infoHSL)    { css += `  --info: ${infoHSL};\n  --info-muted: ${muted(infoHSL)};\n`; }

    // Accent-teal backward compat
    if (primaryHSL) {
        css += `  --accent-teal: ${primaryHSL};\n`;
        if (accentHSL) css += `  --accent-teal-light: ${accentHSL};\n`;
        css += `  --accent-teal-muted: ${muted(primaryHSL)};\n`;
    }

    // Scrollbar
    css += `  --scrollbar-track: transparent;\n`;
    if (darkBorderHSL) css += `  --scrollbar-thumb: ${darkBorderHSL};\n`;
    if (darkS2HSL) css += `  --scrollbar-thumb-hover: ${darkS2HSL};\n`;

    // Sonner
    const darkSonnerBg = darkCardHSL || darkS1HSL || darkBgHSL;
    if (darkSonnerBg) css += `  --sonner-background: hsl(${darkSonnerBg});\n`;
    if (darkBorderHSL) css += `  --sonner-border: hsl(${darkBorderHSL});\n`;
    if (darkFgHSL) css += `  --sonner-text: hsl(${darkFgHSL});\n`;

    css += '}\n';

    return css;
}

// ─── Apply theme data ───
function catalystApplyTheme(settings) {
    // Build and inject the complete CSS for both light and dark modes
    const css = catalystBuildCSS(settings);
    catalystInjectStyle(css);

    // ── Panel name sync ──
    if (settings.panelName) {
        const current = document.title;
        const base = current.split(' - ')[0] || current;
        const rest = current.includes(' - ') ? current.substring(current.indexOf(' - ')) : '';
        document.title = settings.panelName.trim() + rest;
    }

    // ── Favicon sync ──
    if (settings.faviconUrl) {
        let favicon = document.querySelector("link[rel~='icon']");
        if (!favicon) {
            favicon = document.createElement('link');
            favicon.rel = 'icon';
            document.head.appendChild(favicon);
        }
        favicon.href = settings.faviconUrl;
    }

    // ── Theme-color meta tag ──
    const primaryHSL = catalystHexToHSL(settings.primaryColor);
    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta && primaryHSL) {
        meta.setAttribute('content', `hsl(${primaryHSL})`);
    }
}

// ─── Fetch and apply ───
function catalystSyncTheme() {
    const url = window.__catalystThemeUrl;
    if (!url) return;

    const cleanUrl = url.replace(/\/+$/, '');

    fetch(`${cleanUrl}/api/theme-settings/public`, {
        method: 'GET',
        headers: { 'Accept': 'application/json' },
        signal: AbortSignal.timeout(8000),
    })
    .then(r => {
        if (!r.ok) throw new Error(`HTTP ${r.status}`);
        return r.json();
    })
    .then(response => {
        if (!response.success || !response.data) return;
        window.__catalystThemeData = response.data;
        catalystApplyTheme(response.data);
    })
    .catch((err) => {
        // Silent — fall back to theme.php defaults
        console.debug('[Catalyst Theme] Sync failed:', err.message);
    });
}

// ─── Initialize ───
document.addEventListener('DOMContentLoaded', () => {
    if (window.__catalystThemeUrl) {
        catalystSyncTheme();
        // No MutationObserver needed — the CSS is injected with both :root and .dark
        // rules, so Tailwind's dark mode toggle automatically picks the right vars.
    }
});
