<?php

namespace Paymenter\Extensions\Servers\Catalyst;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Self-contained OAuth2/OIDC provider for Catalyst SSO.
 * No Passport, no external packages — just cache + HMAC-SHA256 JWTs.
 */
class SsoService
{
    public function __construct(
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly string $issuerUrl,
    ) {}

    // ── Client validation ──

    public function validateClient(string $clientId, ?string $clientSecret = null): bool
    {
        if (!hash_equals($this->clientId, $clientId)) {
            return false;
        }
        if ($clientSecret !== null && !hash_equals($this->clientSecret, $clientSecret)) {
            return false;
        }
        return true;
    }

    // ── Authorization codes ──

    public function generateAuthCode(int $userId, string $redirectUri, string $state): string
    {
        $code = bin2hex(random_bytes(32));
        Cache::put("catalyst_sso:code:{$code}", [
            'user_id'      => $userId,
            'redirect_uri' => $redirectUri,
            'state'        => $state,
        ], now()->addMinutes(10));
        return $code;
    }

    public function consumeAuthCode(string $code, string $redirectUri): ?array
    {
        $key = "catalyst_sso:code:{$code}";
        $data = Cache::pull($key);
        if (!$data || $data['redirect_uri'] !== $redirectUri) {
            return null;
        }
        return $data;
    }

    // ── Access tokens ──

    public function generateAccessToken(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        Cache::put("catalyst_sso:token:{$token}", $userId, now()->addHours(1));
        return $token;
    }

    public function validateAccessToken(string $token): ?int
    {
        return Cache::get("catalyst_sso:token:{$token}");
    }

    // ── JWT (HS256) ──

    public function generateIdToken(int $userId, User $user): string
    {
        $header = $this->base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        $now    = time();
        $payload = $this->base64UrlEncode(json_encode([
            'iss'           => $this->issuerUrl,
            'sub'           => (string) $userId,
            'aud'           => $this->clientId,
            'email'         => $user->email,
            'email_verified'=> true,
            'name'          => $user->name ?? '',
            'picture'       => null,
            'iat'           => $now,
            'exp'           => $now + 3600,
        ]));
        $sig = $this->base64UrlEncode(hash_hmac('sha256', "{$header}.{$payload}", $this->clientSecret, true));
        return "{$header}.{$payload}.{$sig}";
    }

    // ── User info ──

    public function getUserInfo(int $userId): ?array
    {
        $user = User::find($userId);
        if (!$user) {
            return null;
        }
        return [
            'sub'            => (string) $user->id,
            'id'             => $user->id,
            'email'          => $user->email,
            'email_verified' => true,
            'name'           => $user->name ?? '',
            'picture'        => null,
        ];
    }

    // ── Helpers ──

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
