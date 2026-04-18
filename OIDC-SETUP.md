# Catalyst ↔ Paymenter SSO (Zero-Config)

The Catalyst extension includes a fully self-contained OAuth2/OIDC provider. **No Passport, no external packages** — just Laravel Cache + HS256 JWTs.

## What Happens Automatically

On extension install (`installed()` lifecycle):
- **OAuth client credentials** are generated and stored in server settings
- **4 OIDC endpoints** are registered in Paymenter's routes
- **Discovery document** is available at `/.well-known/openid-configuration`

## Setup Steps

### Step 1: Install & Configure the Catalyst Extension

In Paymenter admin:
1. Go to **Extensions → Servers**
2. Install **Catalyst** (this auto-generates SSO credentials)
3. Set **Catalyst Backend URL** (e.g. `http://localhost:3000`)
4. Set **Catalyst Frontend URL** (e.g. `http://localhost:5173`)
5. Set **Admin API Key**
6. Save

### Step 2: Copy SSO Credentials

Scroll down in the extension settings to the **Single Sign-On (SSO)** section. Three read-only fields appear:

| Field | Catalyst Setting |
|-------|-----------------|
| `PAYMENTER_OIDC_CLIENT_ID` | Client ID |
| `PAYMENTER_OIDC_CLIENT_SECRET` | Client Secret |
| `PAYMENTER_OIDC_DISCOVERY_URL` | Discovery endpoint URL |

### Step 3: Configure Catalyst

Add those 3 values to Catalyst's admin panel under **OIDC/SSO Settings**. They are stored in Catalyst's database as `ThemeSettings.metadata.oidcProviders.paymenter`.

Restart Catalyst so it loads the OIDC provider from the database.

The **"Login with Paymenter"** button will appear on Catalyst's login page.

## How It Works

```
User → "Login with Paymenter" on Catalyst
  ↓
Catalyst fetches /.well-known/openid-configuration from Paymenter
  ↓
Browser redirects to Paymenter /sso/authorize
  ↓
User logs into Paymenter (if not already)
  ↓
Paymenter auto-approves authorization (no consent screen)
  ↓
Browser redirects back to Catalyst with authorization code
  ↓
Catalyst exchanges code for tokens at Paymenter /sso/token
  ↓
Catalyst parses id_token (HS256 JWT) → gets sub, email, name
  ↓
Catalyst creates/links user account → starts session
```

## Endpoints

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `/.well-known/openid-configuration` | GET | OIDC discovery document |
| `/sso/authorize` | GET | Authorization endpoint |
| `/sso/token` | POST | Token exchange (code → tokens) |
| `/sso/userinfo` | GET | User profile lookup |

## Implementation Details

- **No Passport dependency** — uses `SsoService.php` (115 lines) with Laravel Cache
- **HS256 JWT signing** — `id_token` signed with client secret as HMAC key
- **Auth codes** — stored in cache, expire after 10 minutes
- **Access tokens** — opaque strings in cache, expire after 1 hour
- **Livewire CORS** — detects XHR via `Sec-Fetch-Mode` header, returns HTML with JS redirect

## Cleanup

When the extension is uninstalled (`uninstalled()` lifecycle), the SSO credentials are automatically cleaned up.
