<?php

namespace Paymenter\Extensions\Servers\Catalyst;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Server;
use App\Helpers\ExtensionHelper;
use App\Models\Product;
use App\Models\Service;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

#[ExtensionMeta(
    name: 'Catalyst',
    description: 'Provision and manage containers via Catalyst panel with auto-sync, smart node selection, and SSO-ready user management.',
    version: '1.0.0',
    author: 'Catalyst Integration',
    url: 'https://catalyst.host',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIyNCIgaGVpZ2h0PSIyNCIgdmlld0JveD0iMCAwIDI0IDI0IiBmaWxsPSJub25lIiBzdHJva2U9ImN1cnJlbnRDb2xvciIgc3Ryb2tlLXdpZHRoPSIyIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS1saW5lam9pbj0icm91bmQiPjxyZWN0IHg9IjIiIHk9IjIiIHdpZHRoPSIyMCIgaGVpZ2h0PSI4IiByeD0iMiIgcnk9IjIiLz48cmVjdCB4PSIyIiB4PSIxNCIgd2lkdGg9IjIwIiBoZWlnaHQ9IjgiIHJ4PSIyIiByeT0iMiIvPjxjaXJjbGUgY3g9IjYiIGN5PSI2IiByPSIxIiBmaWxsPSJjdXJyZW50Q29sb3IiLz48Y2lyY2xlIGN4PSIxMCIgY3k9IjYiIHI9IjEiIGZpbGw9ImN1cnJlbnRDb2xvciIvPjxjaXJjbGUgY3g9IjYiIGN5PSIxOCIgcj0iMSIgZmlsbD0iY3VycmVudENvbG9yIi8+PGNpcmNsZSBjeD0iMTAiIGN5PSIxOCIgcj0iMSIgZmlsbD0iY3VycmVudENvbG9yIi8+PC9zdmc+'
)]
class Catalyst extends Server
{
    private ?string $baseUrl = null;
    private ?string $apiKey = null;

    /**
     * Safe config accessor that returns null instead of throwing when unconfigured.
     */
    private function safeConfig(string $key, mixed $default = null): mixed
    {
        try {
            return parent::config($key) ?? $default;
        } catch (Throwable $e) {
            return $default;
        }
    }

    // ─────────────────────────────────────────────
    // API CLIENT
    // ─────────────────────────────────────────────

    private function initApi(): void
    {
        if ($this->baseUrl && $this->apiKey) {
            return;
        }

        $this->baseUrl = rtrim($this->safeConfig('host', ''), '/');
        $this->apiKey = $this->safeConfig('api_key', '');

        if (empty($this->baseUrl) || empty($this->apiKey)) {
            throw new Exception('Catalyst is not configured. Set the Panel URL and API Key in extension settings.');
        }
    }

    /**
     * Make a request without the /api prefix (for endpoints like /health).
     */
    private function rawApi(string $endpoint, string $method = 'GET', array $data = []): array
    {
        $this->initApi();

        $url = $this->baseUrl . $endpoint;
        $verifySsl = (bool) $this->safeConfig('verify_ssl', true);
        $timeout = (int) $this->safeConfig('timeout', 30);

        $http = Http::timeout($timeout);

        if (!$verifySsl) {
            $http = $http->withoutVerifying();
        }

        $response = match (strtoupper($method)) {
            'GET' => $http->get($url, $data),
            default => throw new Exception("Unsupported HTTP method for rawApi: {$method}"),
        };

        if ($response->failed()) {
            throw new Exception("Catalyst health check failed ({$response->status()}): {$response->body()}");
        }

        return $response->json() ?? [];
    }

    /**
     * Make a request to the Catalyst API.
     */
    private function api(string $endpoint, string $method = 'GET', array $data = []): array
    {
        $this->initApi();

        $url = $this->baseUrl . '/api' . $endpoint;
        $verifySsl = (bool) $this->safeConfig('verify_ssl', true);
        $timeout = (int) $this->safeConfig('timeout', 30);

        $http = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])->timeout($timeout);

        if (!$verifySsl) {
            $http = $http->withoutVerifying();
        }

        $response = match (strtoupper($method)) {
            'GET' => $http->get($url, $data),
            'POST' => $http->post($url, $data),
            'PUT' => $http->put($url, $data),
            'DELETE' => $http->delete($url, $data),
            default => throw new Exception("Unsupported HTTP method: {$method}"),
        };

        if (!$response->successful()) {
            $body = $response->body();
            Log::error("Catalyst API [{$method}] {$url}: {$response->status()} - {$body}");
            throw new Exception("Catalyst API error ({$response->status()}): " . ($response->json('error') ?? $body));
        }

        $json = $response->json() ?? [];

        // Catalyst wraps responses in {"success": true, "data": ...}
        if (is_array($json) && isset($json['success']) && isset($json['data'])) {
            return is_array($json['data']) ? $json['data'] : [$json['data']];
        }

        return $json;
    }

    // ─────────────────────────────────────────────
    // LIFECYCLE
    // ─────────────────────────────────────────────

    public function boot(): void
    {
        view()->addNamespace('catalyst', __DIR__ . '/resources/views');
        $this->registerSsoRoutes();
        $this->bootSyncSsoSettings();
    }

    // ─────────────────────────────────────────────
    // SSO — Self-contained OAuth2 provider for Catalyst
    // ─────────────────────────────────────────────

    private function sso(): SsoService
    {
        return new SsoService(
            $this->safeConfig('sso_client_id', ''),
            $this->safeConfig('sso_client_secret', ''),
            rtrim(config('app.url'), '/'),
        );
    }

    private function registerSsoRoutes(): void
    {
        // Always register routes — credentials are read from DB at request time.

        $baseUrl = rtrim(config('app.url'), '/');

        // 1. OIDC Discovery
        Route::get('/.well-known/openid-configuration', function () use ($baseUrl) {
            return response()->json([
                'issuer'                        => $baseUrl,
                'authorization_endpoint'         => $baseUrl . '/sso/authorize',
                'token_endpoint'                => $baseUrl . '/sso/token',
                'userinfo_endpoint'             => $baseUrl . '/sso/userinfo',
                'response_types_supported'      => ['code'],
                'grant_types_supported'         => ['authorization_code'],
                'id_token_signing_alg_values_supported' => ['HS256'],
                'subject_types_supported'       => ['public'],
                'token_endpoint_auth_methods_supported' => ['client_secret_post', 'client_secret_basic'],
            ])->header('Cache-Control', 'no-store');
        });

        // 2. Authorize — login gate + auto-approve
        Route::get('/sso/authorize', function (\Illuminate\Http\Request $request) {
            if (!auth()->check()) {
                // Store the full authorize URL so Paymenter's login redirects back here
                session()->put('url.intended', $request->fullUrl());
                return redirect()->route('login');
            }

            $sso = new SsoService(
                \App\Models\Server::where('extension', 'Catalyst')
                    ->first()?->settings()->where('key', 'sso_client_id')->first()?->value ?? '',
                \App\Models\Server::where('extension', 'Catalyst')
                    ->first()?->settings()->where('key', 'sso_client_secret')->first()?->value ?? '',
                rtrim(config('app.url'), '/'),
            );

            $inputClientId  = $request->query('client_id', '');
            $redirectUri    = $request->query('redirect_uri', '');
            $state          = $request->query('state', '');

            if (!$sso->validateClient($inputClientId)) {
                abort(400, 'Invalid client_id');
            }

            $code = $sso->generateAuthCode(auth()->id(), $redirectUri, $state);

            $sep = str_contains($redirectUri, '?') ? '&' : '?';
            $callbackUrl = "{$redirectUri}{$sep}code={$code}&state=" . urlencode($state);

            // Livewire's navigate:true fetches the intended URL via XHR after login.
            // A 302 to a cross-origin URL gets CORS-blocked. Detect XHR/fetch
            // (Sec-Fetch-Mode != navigate) and return HTML with a JS redirect instead.
            $fetchMode = $request->header('Sec-Fetch-Mode');
            if ($fetchMode && $fetchMode !== 'navigate') {
                return response(
                    '<!DOCTYPE html><html><head><script>window.location.href="'
                    . json_encode($callbackUrl, JSON_UNESCAPED_SLASHES) . ';</script></head>'
                    . '<body><p>Redirecting…</p></body></html>',
                    200, ['Content-Type' => 'text/html']
                );
            }

            return redirect($callbackUrl);
        })->middleware('web');

        // 3. Token exchange
        Route::post('/sso/token', function (\Illuminate\Http\Request $request) {
            $sso = new SsoService(
                \App\Models\Server::where('extension', 'Catalyst')
                    ->first()?->settings()->where('key', 'sso_client_id')->first()?->value ?? '',
                \App\Models\Server::where('extension', 'Catalyst')
                    ->first()?->settings()->where('key', 'sso_client_secret')->first()?->value ?? '',
                rtrim(config('app.url'), '/'),
            );

            $clientId     = $request->input('client_id', '');
            $clientSecret = $request->input('client_secret', '');
            $code         = $request->input('code', '');
            $redirectUri  = $request->input('redirect_uri', '');

            if (!$sso->validateClient($clientId, $clientSecret)) {
                return response()->json(['error' => 'invalid_client', 'error_description' => 'Client authentication failed'], 401);
            }

            $authCode = $sso->consumeAuthCode($code, $redirectUri);
            if (!$authCode) {
                return response()->json(['error' => 'invalid_grant', 'error_description' => 'Invalid or expired authorization code'], 400);
            }

            $user = \App\Models\User::find($authCode['user_id']);
            if (!$user) {
                return response()->json(['error' => 'invalid_grant', 'error_description' => 'User not found'], 400);
            }

            $accessToken = $sso->generateAccessToken($user->id);
            $idToken     = $sso->generateIdToken($user->id, $user);

            return response()->json([
                'access_token'  => $accessToken,
                'token_type'    => 'Bearer',
                'expires_in'    => 3600,
                'id_token'      => $idToken,
            ]);
        });

        // 4. Userinfo
        Route::get('/sso/userinfo', function (\Illuminate\Http\Request $request) {
            $sso = new SsoService(
                \App\Models\Server::where('extension', 'Catalyst')
                    ->first()?->settings()->where('key', 'sso_client_id')->first()?->value ?? '',
                \App\Models\Server::where('extension', 'Catalyst')
                    ->first()?->settings()->where('key', 'sso_client_secret')->first()?->value ?? '',
                rtrim(config('app.url'), '/'),
            );

            $userId = $sso->validateAccessToken($request->bearerToken() ?? '');
            if (!$userId) {
                return response()->json(['error' => 'invalid_token'], 401);
            }

            $info = $sso->getUserInfo($userId);
            if (!$info) {
                return response()->json(['error' => 'user_not_found'], 404);
            }

            return response()->json($info);
        });
    }

    private function bootSyncSsoSettings(): void
    {
        $server = \App\Models\Server::where('extension', 'Catalyst')->first();
        if ($server) {
            $this->syncSsoSettings($server);
        }
    }

    public function installed(): void
    {
        ExtensionHelper::runMigrations('extensions/Servers/Catalyst/database/migrations');
        $this->ensureSsoCredentials();
    }

    private function ensureSsoCredentials(): void
    {
        if ($this->safeConfig('sso_client_id')) {
            return;
        }
        // Will be saved via syncSsoSettings on next boot, but we also need
        // to write them now so the admin sees them immediately after install.
        $server = \App\Models\Server::where('extension', 'Catalyst')->first();
        if ($server) {
            $this->syncSsoSettings($server);
        }
    }

    public function updated($server): void
    {
        $this->syncSsoSettings($server);
    }

    private function syncSsoSettings($server): void
    {
        $clientId     = $this->safeConfig('sso_client_id');
        $clientSecret = $this->safeConfig('sso_client_secret');

        // Auto-generate on first call if missing
        if (empty($clientId)) {
            $clientId     = Str::random(32);
            $clientSecret = Str::random(48);
        }

        $baseUrl       = rtrim(config('app.url'), '/');
        $discoveryUrl  = $baseUrl . '/.well-known/openid-configuration';

        $values = [
            'sso_client_id'     => $clientId,
            'sso_client_secret' => $clientSecret,
            'sso_discovery_url' => $discoveryUrl,
        ];

        foreach ($values as $key => $value) {
            $server->settings()->updateOrCreate(
                ['key' => $key, 'settingable_id' => $server->id, 'settingable_type' => $server->getMorphClass()],
                ['type' => 'string', 'value' => $value, 'encrypted' => false],
            );
        }
    }

    public function uninstalled(): void
    {
        ExtensionHelper::rollbackMigrations('extensions/Servers/Catalyst/database/migrations');
    }

    public function upgraded($oldVersion = null): void
    {
        ExtensionHelper::runMigrations('extensions/Servers/Catalyst/database/migrations');
    }

    // ─────────────────────────────────────────────
    // EXTENSION CONFIG (global admin settings)
    // ─────────────────────────────────────────────

    public function getConfig($values = []): array
    {
        $fields = [
            [
                'name' => 'host',
                'label' => 'Catalyst Backend URL',
                'type' => 'text',
                'description' => 'API URL (e.g. http://localhost:3000)',
                'required' => true,
                'validation' => 'url',
            ],
            [
                'name' => 'frontend_url',
                'label' => 'Catalyst Frontend URL',
                'type' => 'text',
                'description' => 'User-facing panel URL (e.g. http://localhost:5173). Same as backend in production.',
                'required' => false,
                'validation' => 'url',
                'placeholder' => '',
            ],
            [
                'name' => 'api_key',
                'label' => 'Admin API Key',
                'type' => 'password',
                'description' => 'Catalyst admin API key with server management permissions',
                'required' => true,
                'encrypted' => true,
            ],
            [
                'name' => 'verify_ssl',
                'label' => 'Verify SSL Certificate',
                'type' => 'checkbox',
                'description' => 'Disable if using self-signed certificates',
                'default' => true,
            ],
            [
                'name' => 'timeout',
                'label' => 'API Timeout (seconds)',
                'type' => 'number',
                'description' => 'Timeout for API requests',
                'default' => 30,
                'min_value' => 5,
                'max_value' => 120,
            ],
            [
                'name' => 'auto_sync',
                'label' => 'Auto-sync Templates & Nodes',
                'type' => 'checkbox',
                'description' => 'Automatically sync templates and nodes when configuring a product',
                'default' => true,
            ],
            [
                'name' => 'default_role_id',
                'label' => 'Default User Role ID',
                'type' => 'text',
                'description' => 'Catalyst role ID assigned to newly created users. Leave empty for no role.',
            ],
            [
                'name' => 'create_user_mode',
                'label' => 'User Creation Mode',
                'type' => 'select',
                'description' => 'How to handle Catalyst user accounts for customers',
                'options' => [
                    'auto' => 'Auto-create with random password (SSO recommended)',
                    'auto_email' => 'Auto-create and email credentials',
                    'manual' => 'Manual — Admin creates accounts in Catalyst',
                ],
                'default' => 'auto',
            ],
            [
                'name' => 'start_on_completion',
                'label' => 'Auto-start after install',
                'type' => 'checkbox',
                'description' => 'Start the server automatically after installation',
                'default' => false,
            ],
        ];

        // Append SSO credential fields (auto-generated, no Passport needed)
        $ssoClientId = $this->safeConfig('sso_client_id', '');
        if ($ssoClientId) {
            $fields[] = [
                'name' => 'sso_header',
                'label' => '── Single Sign-On (SSO) ──',
                'description' => 'Copy these values into your Catalyst .env file to enable "Login with Paymenter".',
                'type' => 'placeholder',
            ];
            $fields[] = [
                'name' => 'sso_client_id',
                'label' => 'PAYMENTER_OIDC_CLIENT_ID',
                'type' => 'text',
                'description' => 'Paste this into your Catalyst .env',
                'placeholder' => '',
            ];
            $fields[] = [
                'name' => 'sso_client_secret',
                'label' => 'PAYMENTER_OIDC_CLIENT_SECRET',
                'type' => 'text',
                'description' => 'Paste this into your Catalyst .env',
                'placeholder' => '',
            ];
            $fields[] = [
                'name' => 'sso_discovery_url',
                'label' => 'PAYMENTER_OIDC_DISCOVERY_URL',
                'type' => 'text',
                'description' => 'The OIDC discovery endpoint URL',
                'placeholder' => '',
            ];
        }

        return $fields;
    }

    public function testConfig(): bool|string
    {
        // Check if configured without triggering API calls
        $host = $this->safeConfig('host', '');
        $key = $this->safeConfig('api_key', '');
        if (empty($host) || empty($key)) {
            return 'Catalyst is not configured. Please set the Panel URL and API Key first.';
        }

        try {
            $this->initApi();
        } catch (Exception $e) {
            return $e->getMessage();
        }

        try {
            $this->rawApi('/health');

            // Verify key permissions
            $checks = [];
            $resourcePaths = [
                'nodes' => '/nodes',
                'templates' => '/templates',
                'servers' => '/servers',
                'users' => '/admin/users',
                'roles' => '/roles',
            ];
            foreach ($resourcePaths as $resource => $path) {
                try {
                    $this->api($path);
                    $checks[$resource] = true;
                } catch (Exception $e) {
                    $checks[$resource] = false;
                }
            }
            $missing = array_keys(array_filter($checks, fn ($v) => !$v));
            if (!empty($missing)) {
                return 'Connection OK but missing permissions for: ' . implode(', ', $missing);
            }
            return true;
        } catch (Exception $e) {
            return $e->getMessage();
        }
    }

    // ─────────────────────────────────────────────
    // SYNC
    // ─────────────────────────────────────────────

    private function ensureTablesExist(): void
    {
        $tables = ['catalyst_templates', 'catalyst_nodes', 'catalyst_nests', 'catalyst_service_servers', 'catalyst_user_accounts', 'catalyst_sync_logs'];
        foreach ($tables as $table) {
            try {
                DB::table($table)->count();
            } catch (Exception $e) {
                ExtensionHelper::runMigrations('extensions/Servers/Catalyst/database/migrations');
                return;
            }
        }
    }

    private function fullSync(): array
    {
        $this->ensureTablesExist();
        $results = ['templates' => [], 'nodes' => [], 'nests' => [], 'status' => 'completed'];
        $startTime = microtime(true);

        try {
            // Sync templates
            $templates = $this->api('/templates');
            $remoteIds = [];
            foreach ($templates as $t) {
                $remoteIds[] = $t['id'];
                $data = [
                    'nest_id' => $t['nestId'] ?? null,
                    'name' => $t['name'] ?? 'Unknown',
                    'description' => $t['description'] ?? null,
                    'author' => $t['author'] ?? null,
                    'version' => $t['version'] ?? null,
                    'image' => $t['image'] ?? '',
                    'images' => isset($t['images']) ? json_encode($t['images']) : null,
                    'default_image' => $t['defaultImage'] ?? null,
                    'install_image' => $t['installImage'] ?? null,
                    'startup' => $t['startup'] ?? '',
                    'variables' => isset($t['variables']) ? json_encode($t['variables']) : null,
                    'features' => isset($t['features']) ? json_encode($t['features']) : null,
                    'supported_ports' => isset($t['supportedPorts']) ? json_encode($t['supportedPorts']) : null,
                    'default_memory_mb' => $t['allocatedMemoryMb'] ?? 1024,
                    'default_cpu_cores' => $t['allocatedCpuCores'] ?? 1,
                    'updated_at' => now(),
                ];
                $existing = DB::table('catalyst_templates')->where('template_id', $t['id'])->first();
                if ($existing) {
                    DB::table('catalyst_templates')->where('template_id', $t['id'])->update($data);
                    $results['templates']['updated'] = ($results['templates']['updated'] ?? 0) + 1;
                } else {
                    $data['template_id'] = $t['id'];
                    $data['created_at'] = now();
                    DB::table('catalyst_templates')->insert($data);
                    $results['templates']['created'] = ($results['templates']['created'] ?? 0) + 1;
                }
            }
            $localIds = DB::table('catalyst_templates')->pluck('template_id')->toArray();
            $removed = array_diff($localIds, $remoteIds);
            if (!empty($removed)) {
                DB::table('catalyst_templates')->whereIn('template_id', $removed)->delete();
                $results['templates']['removed'] = count($removed);
            }
            $results['templates']['total'] = count($remoteIds);

            // Sync nodes
            $nodes = $this->api('/nodes');
            $remoteNodeIds = [];
            foreach ($nodes as $n) {
                $remoteNodeIds[] = $n['id'];
                $data = [
                    'name' => $n['name'] ?? 'Unknown',
                    'description' => $n['description'] ?? null,
                    'hostname' => $n['hostname'] ?? $n['fqdn'] ?? '',
                    'public_address' => $n['publicAddress'] ?? null,
                    'location_id' => $n['locationId'] ?? null,
                    'max_memory_mb' => $n['maxMemoryMb'] ?? 0,
                    'max_cpu_cores' => $n['maxCpuCores'] ?? 0,
                    'total_disk_mb' => $n['totalDiskMb'] ?? 0,
                    'is_enabled' => $n['isOnline'] ?? true,
                    'updated_at' => now(),
                ];
                $existing = DB::table('catalyst_nodes')->where('node_id', $n['id'])->first();
                if ($existing) {
                    DB::table('catalyst_nodes')->where('node_id', $n['id'])->update($data);
                    $results['nodes']['updated'] = ($results['nodes']['updated'] ?? 0) + 1;
                } else {
                    $data['node_id'] = $n['id'];
                    $data['created_at'] = now();
                    DB::table('catalyst_nodes')->insert($data);
                    $results['nodes']['created'] = ($results['nodes']['created'] ?? 0) + 1;
                }
            }
            $localNodeIds = DB::table('catalyst_nodes')->pluck('node_id')->toArray();
            $removedNodes = array_diff($localNodeIds, $remoteNodeIds);
            if (!empty($removedNodes)) {
                DB::table('catalyst_nodes')->whereIn('node_id', $removedNodes)->delete();
                $results['nodes']['removed'] = count($removedNodes);
            }
            $results['nodes']['total'] = count($remoteNodeIds);

            // Sync nests (derived from templates)
            $nestIds = array_unique(array_filter(array_column($templates, 'nestId')));
            foreach ($nestIds as $nestId) {
                try {
                    $nest = $this->api("/nests/{$nestId}");
                    $data = [
                        'name' => $nest['name'] ?? 'Unknown',
                        'description' => $nest['description'] ?? null,
                        'updated_at' => now(),
                    ];
                    $existing = DB::table('catalyst_nests')->where('nest_id', $nestId)->first();
                    if ($existing) {
                        DB::table('catalyst_nests')->where('nest_id', $nestId)->update($data);
                    } else {
                        $data['nest_id'] = $nestId;
                        $data['created_at'] = now();
                        DB::table('catalyst_nests')->insert($data);
                    }
                } catch (Exception $e) {
                    // Skip inaccessible nests
                }
            }
        } catch (Exception $e) {
            $results['status'] = 'failed';
            $results['error'] = $e->getMessage();
            Log::error("Catalyst sync failed: {$e->getMessage()}");
        }

        $results['duration'] = round(microtime(true) - $startTime, 2);

        try {
            DB::table('catalyst_sync_logs')->insert([
                'type' => 'full',
                'status' => $results['status'],
                'items_synced' => ($results['templates']['total'] ?? 0) + ($results['nodes']['total'] ?? 0),
                'items_created' => ($results['templates']['created'] ?? 0) + ($results['nodes']['created'] ?? 0),
                'items_updated' => ($results['templates']['updated'] ?? 0) + ($results['nodes']['updated'] ?? 0),
                'items_removed' => ($results['templates']['removed'] ?? 0) + ($results['nodes']['removed'] ?? 0),
                'error_message' => $results['error'] ?? null,
                'duration_seconds' => $results['duration'],
                'created_at' => now(),
            ]);
        } catch (Exception $e) {
            // Sync log table may not exist yet
        }

        return $results;
    }

    // ─────────────────────────────────────────────
    // PRODUCT CONFIG (admin configures a product)
    // ─────────────────────────────────────────────

    public function getProductConfig($values = []): array
    {
        try {
            return $this->doGetProductConfig($values);
        } catch (Exception $e) {
            Log::warning("Catalyst getProductConfig fallback: {$e->getMessage()}");
            return $this->getBaseProductConfig();
        }
    }

    private function doGetProductConfig(?array $values): array
    {
        // Auto-sync when admin views product config (only if extension is configured)
        if (!empty($this->config)) {
            try {
                if ($this->safeConfig('auto_sync', true)) {
                    try {
                        $this->fullSync();
                    } catch (Exception $e) {
                        Log::warning("Catalyst auto-sync failed: {$e->getMessage()}");
                    }
                }
            } catch (Exception $e) {
                Log::warning("Catalyst config read failed: {$e->getMessage()}");
            }
        }

        try {
            $this->ensureTablesExist();
        } catch (Exception $e) {
            return $this->getBaseProductConfig();
        }

        // Build node list
        $nodeList = ['' => 'Auto-select (best available)'];
        try {
            $nodes = DB::table('catalyst_nodes')->orderBy('name')->get();
        } catch (Exception $e) {
            $nodes = collect([]);
        }
        foreach ($nodes as $node) {
            $memGb = round($node->max_memory_mb / 1024, 1);
            $nodeList[$node->node_id] = "{$node->name} ({$memGb} GB RAM)";
        }

        // Build template list
        $templateList = [];
        try {
            $templates = DB::table('catalyst_templates')->orderBy('name')->get();
        } catch (Exception $e) {
            $templates = collect([]);
        }
        foreach ($templates as $tpl) {
            $templateList[$tpl->template_id] = $tpl->name . ($tpl->description ? " — {$tpl->description}" : '');
        }

        // Build nest filter
        $nestList = ['' => 'All Nests'];
        try {
            $nests = DB::table('catalyst_nests')->orderBy('name')->get();
        } catch (Exception $e) {
            $nests = collect([]);
        }
        foreach ($nests as $nest) {
            $nestList[$nest->nest_id] = $nest->name;
        }

        // Build location list from nodes
        $locations = [];
        foreach ($nodes as $node) {
            $locId = $node->location_id ?? 'default';
            $locName = $node->description ?? 'Default Location';
            if (!isset($locations[$locId])) {
                $locations[$locId] = ['name' => $locName, 'count' => 0];
            }
            $locations[$locId]['count']++;
        }
        $locationList = [];
        foreach ($locations as $id => $loc) {
            $locationList[$id] = "{$loc['name']} ({$loc['count']} nodes)";
        }

        // Dynamic template variable fields
        $variableFields = [];
        if (!empty($values['template_id'])) {
            $tpl = DB::table('catalyst_templates')->where('template_id', $values['template_id'])->first();
            if ($tpl && $tpl->variables) {
                foreach (json_decode($tpl->variables, true) ?? [] as $var) {
                    $field = [
                        'name' => $var['name'],
                        'label' => $var['description'] ?? $var['name'],
                        'type' => match ($var['input'] ?? 'text') {
                            'number' => 'number',
                            'password' => 'password',
                            'checkbox' => 'checkbox',
                            'select' => 'select',
                            'textarea' => 'textarea',
                            default => 'text',
                        },
                    ];
                    if (!empty($var['rules'])) {
                        $field['validation'] = implode('|', $var['rules']);
                    }
                    if (isset($var['default'])) {
                        $field['default'] = $var['default'];
                    }
                    if (isset($var['required']) && !$var['required']) {
                        $field['required'] = false;
                    }
                    if (($var['input'] ?? '') === 'select' && !empty($var['options']) && is_array($var['options'])) {
                        $field['options'] = $var['options'];
                    }
                    $variableFields[] = $field;
                }
            }
        }

        // Docker image variant fields
        $imageFields = [];
        if (!empty($values['template_id'])) {
            $tpl = DB::table('catalyst_templates')->where('template_id', $values['template_id'])->first();
            if ($tpl && $tpl->images) {
                $images = json_decode($tpl->images, true) ?? [];
                if (!empty($images)) {
                    $imageOptions = [];
                    foreach ($images as $img) {
                        $imageOptions[$img['name'] ?? ''] = $img['label'] ?? ($img['name'] ?? '');
                    }
                    $imageFields[] = [
                        'name' => 'IMAGE_VARIANT',
                        'label' => 'Docker Image Variant',
                        'type' => 'select',
                        'description' => 'Select the Docker image variant for this server',
                        'options' => $imageOptions,
                    ];
                }
            }
        }

        return array_merge([
            [
                'name' => 'node_mode',
                'label' => 'Node Selection',
                'type' => 'select',
                'description' => 'Auto picks the node with the most free resources; Manual lets you choose',
                'options' => [
                    'auto' => 'Auto (best fit by available resources)',
                    'manual' => 'Manual (select a specific node)',
                ],
                'default' => 'auto',
                'live' => true,
            ],
            [
                'name' => 'node_id',
                'label' => 'Node',
                'type' => 'select',
                'description' => 'Specific node to deploy on (only used when Node Selection is Manual)',
                'options' => ['' => '-- Select a node --'] + $nodeList,
            ],
            [
                'name' => 'location_id',
                'label' => 'Location',
                'type' => 'select',
                'description' => 'Preferred location when node is set to auto-select',
                'options' => $locationList,
                'required' => true,
            ],
            [
                'name' => 'nest_filter',
                'label' => 'Filter by Nest',
                'type' => 'select',
                'description' => 'Filter templates by nest/category',
                'options' => $nestList,
                'live' => true,
            ],
            [
                'name' => 'template_id',
                'label' => 'Template',
                'type' => 'select',
                'description' => 'Catalyst template to use for the server',
                'options' => $templateList,
                'required' => true,
            ],
            [
                'name' => 'memory_mb',
                'label' => 'Memory',
                'type' => 'number',
                'suffix' => 'MiB',
                'required' => true,
                'default' => 1024,
                'min_value' => 512,
                'description' => 'Amount of RAM allocated to the server',
            ],
            [
                'name' => 'cpu_cores',
                'label' => 'CPU Cores',
                'type' => 'number',
                'required' => true,
                'default' => 1,
                'min_value' => 0.5,
                'description' => 'Number of CPU cores (supports 0.5 increments)',
            ],
            [
                'name' => 'disk_mb',
                'label' => 'Disk Space',
                'type' => 'number',
                'suffix' => 'MiB',
                'required' => true,
                'default' => 5120,
                'min_value' => 1024,
                'description' => 'Amount of disk space allocated',
            ],
            [
                'name' => 'backup_mb',
                'label' => 'Backup Storage',
                'type' => 'number',
                'suffix' => 'MiB',
                'description' => 'Backup storage allocation (0 = global default)',
                'default' => 0,
                'min_value' => 0,
            ],
            [
                'name' => 'database_count',
                'label' => 'Database Slots',
                'type' => 'number',
                'description' => 'Number of databases the user can create',
                'default' => 0,
                'min_value' => 0,
            ],
            [
                'name' => 'primary_port',
                'label' => 'Primary Port',
                'type' => 'number',
                'description' => 'Main server port. Set to 0 to auto-assign the next free allocation on the node.',
                'default' => 0,
                'min_value' => 0,
                'max_value' => 65535,
            ],
            [
                'name' => 'network_mode',
                'label' => 'Network Mode',
                'type' => 'select',
                'description' => 'Port Mapping uses allocations on the host IP. Direct IP gives the container its own IP on the network.',
                'options' => [
                    'bridge' => 'Port Mapping (Bridge)',
                    'mc-lan-static' => 'Direct IP (MC-VLAN)',
                ],
                'default' => 'bridge',
            ],
            [
                'name' => 'server_name_prefix',
                'label' => 'Server Name Prefix',
                'type' => 'text',
                'description' => 'Placeholders: {user}, {product}, {id}',
                'default' => '{product} - {id}',
            ],
        ], $imageFields, $variableFields);
    }

    // ─────────────────────────────────────────────
    // CHECKOUT CONFIG (customer-facing)
    // ─────────────────────────────────────────────

    public function getCheckoutConfig(Product $service, $values = [], $settings = [])
    {
        $fields = [
            [
                'name' => 'servername',
                'label' => 'Server Name',
                'type' => 'text',
                'description' => 'Custom name for your server (optional)',
                'max_length' => 64,
            ],
        ];

        // Location selection if multiple exist
        $this->ensureTablesExist();
        $nodes = DB::table('catalyst_nodes')->get();
        $locations = [];
        foreach ($nodes as $node) {
            $locId = $node->location_id ?? 'default';
            $locName = $node->description ?? 'Default Location';
            if (!isset($locations[$locId])) {
                $locations[$locId] = $locName;
            }
        }
        if (count($locations) > 1) {
            $fields[] = [
                'name' => 'location_id',
                'label' => 'Server Location',
                'type' => 'select',
                'required' => true,
                'options' => $locations,
            ];
        }

        return $fields;
    }

    // ─────────────────────────────────────────────
    // SERVER LIFECYCLE
    // ─────────────────────────────────────────────

    public function createServer(Service $service, $settings, $properties)
    {
        $config = array_merge($settings, $properties);
        $this->ensureTablesExist();

        // Note: mapping may already exist (e.g. server was deleted and we're recreating)
        // Ensure Catalyst user
        $catalystUserId = $this->ensureCatalystUser($service->user, $config);

        // 2. Get template for environment defaults
        $template = $this->api('/templates/' . $config['template_id']);
        $templateVars = $template['variables'] ?? [];
        $environment = [];
        foreach ($templateVars as $var) {
            // Skip variables with empty defaults (Catalyst requires min 1 char)
            if (isset($var['name'], $var['default']) && $var['default'] !== '' && $var['default'] !== null) {
                $environment[$var['name']] = (string) $var['default'];
            }
        }
        // Override with product config values
        foreach ($config as $key => $value) {
            if (isset($environment[$key]) || in_array($key, array_column($templateVars, 'name'))) {
                if ($value !== '' && $value !== null) {
                    $environment[$key] = (string) $value;
                }
            }
        }
        if (!empty($config['IMAGE_VARIANT'])) {
            $environment['IMAGE_VARIANT'] = $config['IMAGE_VARIANT'];
        }

        // 3. Select node
        $nodeId = $this->selectNode($config);

        // 4. Generate server name
        $serverName = $this->generateServerName($config, $service);

        // 5. Port assignment
        $portBindings = [];
        $allocationId = null;
        $primaryPort = (int) ($config['primary_port'] ?? 0);
        $networkMode = $config['network_mode'] ?? 'bridge';

        if ($primaryPort === 0) {
            // Auto-assign: grab next free allocation from the node
            $portResult = $this->autoAssignPorts($nodeId, $template);
            $primaryPort = $portResult['primaryPort'];
            $portBindings = $portResult['portBindings'];

            // allocationId only works with bridge networking
            // For host/mc-lan, just use the port + set CATALYST_NETWORK_IP from the allocation's IP
            if ($networkMode === 'bridge') {
                $allocationId = $portResult['allocationId'];
            } else {
                // Set the real IP so Catalyst doesn't fall back to node's loopback address
                $environment['CATALYST_NETWORK_IP'] = $portResult['allocationIp'];
            }
        } else {
            // Manual: use the admin-specified port
            $supportedPorts = $template['supportedPorts'] ?? [];
            if (!empty($supportedPorts)) {
                foreach ($supportedPorts as $idx => $port) {
                    $port = (int) $port;
                    $portBindings[$port] = ($idx === 0) ? $primaryPort : $primaryPort + $idx;
                }
            } else {
                $portBindings[$primaryPort] = $primaryPort;
            }
        }

        // 6. Create server
        $payload = [
            'name' => $serverName,
            'description' => "Paymenter Service #{$service->id}",
            'templateId' => $config['template_id'],
            'nodeId' => $nodeId,
            'locationId' => $config['location_id'] ?? 'default',
            'allocatedMemoryMb' => (int) ($config['memory_mb'] ?? 1024),
            'allocatedCpuCores' => (int) ($config['cpu_cores'] ?? 1),
            'allocatedDiskMb' => (int) ($config['disk_mb'] ?? 5120),
            'primaryPort' => $primaryPort,
            'environment' => $environment,
            'ownerId' => $catalystUserId,
        ];

        if (!empty($portBindings)) {
            $payload['portBindings'] = $portBindings;
        }
        if (!empty($allocationId)) {
            $payload['allocationId'] = $allocationId;
        }

        if (!empty($config['backup_mb'])) {
            $payload['backupAllocationMb'] = (int) $config['backup_mb'];
        }
        if (!empty($config['database_count'])) {
            $payload['databaseAllocation'] = (int) $config['database_count'];
        }
        if (!empty($config['network_mode'])) {
            $payload['networkMode'] = $config['network_mode'];
        }

        Log::info('Catalyst createServer payload', $payload);
        $server = $this->api('/servers', 'POST', $payload);
        $serverId = $server['id'] ?? throw new Exception('Server created but no ID returned');

        // Trigger installation
        try {
            $this->api("/servers/{$serverId}/install", 'POST');
        } catch (Exception $e) {
            Log::warning("Catalyst: Could not trigger install for server {$serverId}: {$e->getMessage()}");
        }

        // 7. Store mapping (upsert in case of recreation)
        $mappingData = [
            'server_id' => $serverId,
            'catalyst_user_id' => $catalystUserId,
            'user_was_created' => true,
            'server_name' => $serverName,
            'node_id' => $nodeId,
            'template_name' => $template['name'] ?? 'Unknown',
            'connection_info' => json_encode([
                'host' => $server['connection']['host'] ?? $server['primaryIp'] ?? null,
                'port' => $server['connection']['port'] ?? $server['primaryPort'] ?? null,
                'primary_ip' => $server['primaryIp'] ?? null,
                'primary_port' => $server['primaryPort'] ?? null,
            ]),
            'resource_allocation' => json_encode([
                'memory_mb' => $payload['allocatedMemoryMb'],
                'cpu_cores' => $payload['allocatedCpuCores'],
                'disk_mb' => $payload['allocatedDiskMb'],
            ]),
            'updated_at' => now(),
        ];
        DB::table('catalyst_service_servers')->updateOrInsert(
            ['service_id' => $service->id],
            array_merge(['created_at' => now()], $mappingData)
        );

        // Auto-start if configured
        if ($this->safeConfig('start_on_completion', false)) {
            try {
                $this->api("/servers/{$serverId}/start", 'POST');
            } catch (Exception $e) {
                Log::info("Catalyst: Could not auto-start server {$serverId}: {$e->getMessage()}");
            }
        }

        return [
            'server_id' => $serverId,
            'server_name' => $serverName,
            'catalyst_user_id' => $catalystUserId,
        ];
    }

    public function suspendServer(Service $service, $settings, $properties)
    {
        $serverId = $this->getServerId($service->id);
        try {
            $this->api("/servers/{$serverId}/stop", 'POST');
        } catch (Exception $e) {
            // Server may already be stopped
        }
        $this->api("/servers/{$serverId}/suspend", 'POST', [
            'reason' => 'Service suspended via Paymenter',
        ]);
        return true;
    }

    public function unsuspendServer(Service $service, $settings, $properties)
    {
        $serverId = $this->getServerId($service->id);
        $this->api("/servers/{$serverId}/unsuspend", 'POST');
        return true;
    }

    public function terminateServer(Service $service, $settings, $properties)
    {
        $serverId = $this->getServerId($service->id);
        $this->api("/servers/{$serverId}", 'DELETE');
        DB::table('catalyst_service_servers')->where('service_id', $service->id)->delete();
        return true;
    }

    public function upgradeServer(Service $service, $settings, $properties)
    {
        $serverId = $this->getServerId($service->id);
        $config = array_merge($settings, $properties);

        $payload = [];
        if (isset($config['memory_mb'])) {
            $payload['allocatedMemoryMb'] = (int) $config['memory_mb'];
        }
        if (isset($config['cpu_cores'])) {
            $payload['allocatedCpuCores'] = (int) $config['cpu_cores'];
        }
        if (isset($config['disk_mb'])) {
            $payload['allocatedDiskMb'] = (int) $config['disk_mb'];
        }
        if (isset($config['backup_mb'])) {
            $payload['backupAllocationMb'] = (int) $config['backup_mb'];
        }
        if (isset($config['database_count'])) {
            $payload['databaseAllocation'] = (int) $config['database_count'];
        }

        // Handle template change
        $mapping = DB::table('catalyst_service_servers')->where('service_id', $service->id)->first();
        if (isset($config['template_id']) && $mapping && $config['template_id'] !== $mapping->template_id) {
            $payload['templateId'] = $config['template_id'];
        }

        // Update environment variables
        if (!empty($config['template_id'])) {
            $template = $this->api('/templates/' . $config['template_id']);
            $env = [];
            foreach ($template['variables'] ?? [] as $var) {
                $key = $var['name'];
                if (isset($config[$key]) && $config[$key] !== '' && $config[$key] !== null) {
                    $env[$key] = (string) $config[$key];
                } elseif (!empty($var['default']) && $var['default'] !== '') {
                    $env[$key] = (string) $var['default'];
                }
            }
            if (!empty($env)) {
                $payload['environment'] = $env;
            }
        }

        if (!empty($payload)) {
            $this->api("/servers/{$serverId}", 'PUT', $payload);
        }

        // Update local mapping
        DB::table('catalyst_service_servers')->where('service_id', $service->id)->update([
            'resource_allocation' => json_encode([
                'memory_mb' => $config['memory_mb'] ?? null,
                'cpu_cores' => $config['cpu_cores'] ?? null,
                'disk_mb' => $config['disk_mb'] ?? null,
            ]),
            'updated_at' => now(),
        ]);

        return true;
    }

    // ─────────────────────────────────────────────
    // SERVICE ACTIONS (customer UI)
    // ─────────────────────────────────────────────

    public function getActions(Service $service)
    {
        $mapping = $this->getMapping($service->id, false);
        if (!$mapping) {
            return [];
        }

        $actions = [];

        // Info texts
        $actions[] = [
            'type' => 'text',
            'label' => 'Server Name',
            'text' => $mapping->server_name ?? 'Unknown',
        ];
        $actions[] = [
            'type' => 'text',
            'label' => 'Node',
            'text' => (function() use ($mapping) {
                $node = DB::table('catalyst_nodes')->where('node_id', $mapping->node_id)->first();
                return $node->name ?? $mapping->node_id ?? 'Unknown';
            })(),
        ];
        $actions[] = [
            'type' => 'text',
            'label' => 'Template',
            'text' => $mapping->template_name ?? 'Unknown',
        ];

        // Resource info
        if ($mapping->resource_allocation) {
            $res = json_decode($mapping->resource_allocation, true);
            if ($res) {
                $parts = [];
                if (isset($res['memory_mb'])) {
                    $parts[] = $res['memory_mb'] >= 1024
                        ? round($res['memory_mb'] / 1024, 1) . ' GB RAM'
                        : $res['memory_mb'] . ' MB RAM';
                }
                if (isset($res['cpu_cores'])) {
                    $parts[] = $res['cpu_cores'] . ' CPU';
                }
                if (isset($res['disk_mb'])) {
                    $parts[] = round($res['disk_mb'] / 1024, 1) . ' GB Disk';
                }
                if (!empty($parts)) {
                    $actions[] = [
                        'type' => 'text',
                        'label' => 'Resources',
                        'text' => implode(' | ', $parts),
                    ];
                }
            }
        }

        // Connection info
        if ($mapping->connection_info) {
            $conn = json_decode($mapping->connection_info, true);
            if ($conn && isset($conn['host'], $conn['primary_port'])) {
                $actions[] = [
                    'type' => 'text',
                    'label' => 'Server Address',
                    'text' => "{$conn['host']}:{$conn['primary_port']}",
                ];
            }
        }

        // Panel link
        $actions[] = [
            'type' => 'button',
            'name' => 'control_panel',
            'label' => 'Open Catalyst Panel',
            'function' => 'getControlPanelUrl',
        ];

        // Live status view
        $actions[] = [
            'type' => 'view',
            'name' => 'server_status',
            'label' => 'Server Status',
            'function' => 'getView',
        ];

        return $actions;
    }

    public function getControlPanelUrl(Service $service): string
    {
        $serverId = $this->getServerId($service->id);
        $frontendUrl = rtrim($this->safeConfig('frontend_url', ''), '/') ?: rtrim($this->safeConfig('host', ''), '/');
        return $frontendUrl . '/servers/' . $serverId;
    }

    public function getView(Service $service, $settings, $properties, $view)
    {
        $mapping = $this->getMapping($service->id, false);
        if (!$mapping) {
            return view('catalyst::server-status', ['error' => 'Server not found']);
        }

        $server = null;
        $error = null;

        try {
            $server = $this->api('/servers/' . $mapping->server_id);
        } catch (Exception $e) {
            $error = $e->getMessage();
        }

        return view('catalyst::server-status', [
            'server' => $server,
            'mapping' => $mapping,
            'panelUrl' => rtrim($this->safeConfig('frontend_url', ''), '/') ?: rtrim($this->safeConfig('host', ''), '/'),
            'error' => $error,
        ]);
    }

    // ─────────────────────────────────────────────
    // USER MANAGEMENT
    // ─────────────────────────────────────────────

    private function ensureCatalystUser($orderUser, array $config): string
    {
        // Check existing mapping
        $existing = DB::table('catalyst_user_accounts')->where('user_id', $orderUser->id)->first();

        if ($existing) {
            // Verify user still exists on Catalyst by searching the user list
            // (Catalyst has no GET /admin/users/:id endpoint)
            try {
                $users = $this->api('/admin/users');
                $userList = $users['users'] ?? $users;
                $found = false;
                foreach ($userList as $u) {
                    if (($u['id'] ?? null) === $existing->catalyst_user_id) {
                        $found = true;
                        break;
                    }
                }
                if ($found) {
                    return $existing->catalyst_user_id;
                }
                // User deleted on Catalyst, remove mapping and recreate
                DB::table('catalyst_user_accounts')->where('user_id', $orderUser->id)->delete();
            } catch (Exception $e) {
                // API error — keep existing mapping but try to continue
                return $existing->catalyst_user_id;
            }
        }

        // Search Catalyst by email
        $users = $this->api('/admin/users');
        foreach ($users['users'] ?? $users as $u) {
            if (isset($u['email']) && strtolower($u['email']) === strtolower($orderUser->email)) {
                $this->saveUserMapping($orderUser->id, $u);
                return $u['id'];
            }
        }

        // Create mode check
        $mode = $this->safeConfig('create_user_mode', 'auto');
        if ($mode === 'manual') {
            throw new Exception(
                "No Catalyst account found for {$orderUser->email}. " .
                "User creation is set to manual mode. Create the account in Catalyst first."
            );
        }

        // Create user
        $username = $this->generateUsername($orderUser);
        $password = Str::password(20);

        $payload = [
            'email' => $orderUser->email,
            'username' => $username,
            'password' => $password,
        ];

        $defaultRole = $this->safeConfig('default_role_id');
        if ($defaultRole) {
            $payload['roleIds'] = [$defaultRole];
        }

        $newUser = $this->api('/admin/users', 'POST', $payload);
        $this->saveUserMapping($orderUser->id, $newUser);

        // Email credentials if configured
        if ($mode === 'auto_email') {
            try {
                $orderUser->notify(new class(rtrim($this->safeConfig('frontend_url', ''), '/') ?: rtrim($this->safeConfig('host', ''), '/'), $username, $password, $orderUser->email) extends \Illuminate\Notifications\Notification {
                    public function __construct(public $panelUrl, public $username, public $password, public $email) {}
                    public function via($notifiable) { return ['mail']; }
                    public function toMail($notifiable) {
                        return (new \Illuminate\Notifications\Messages\MailMessage)
                            ->subject('Your Catalyst Panel Account')
                            ->greeting('Hello!')
                            ->line("A Catalyst panel account has been created for you.")
                            ->line("Panel URL: {$this->panelUrl}")
                            ->line("Email: {$this->email}")
                            ->line("Username: {$this->username}")
                            ->line("Password: {$this->password}")
                            ->line("We recommend changing your password after your first login.")
                            ->action('Go to Panel', $this->panelUrl);
                    }
                });
            } catch (Exception $e) {
                Log::warning("Catalyst: Could not email credentials to {$orderUser->email}: {$e->getMessage()}");
            }
        }

        return $newUser['id'];
    }

    private function saveUserMapping(int $paymenterUserId, array $catalystUser): void
    {
        DB::table('catalyst_user_accounts')->updateOrInsert(
            ['user_id' => $paymenterUserId],
            [
                'catalyst_user_id' => $catalystUser['id'],
                'catalyst_email' => $catalystUser['email'] ?? '',
                'catalyst_username' => $catalystUser['username'] ?? '',
                'auth_method' => 'auto',
                'updated_at' => now(),
            ]
        );
    }

    private function generateUsername($user): string
    {
        $base = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($user->name ?? $user->first_name ?? ''));
        if (strlen($base) < 3) {
            $base = 'user';
        }
        return $base . '_' . strtolower(Str::random(4));
    }

    // ─────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────

    private function selectNode(array $config): string
    {
        // Manual mode — admin explicitly picked a node
        if (($config['node_mode'] ?? 'auto') === 'manual' && !empty($config['node_id'])) {
            return $config['node_id'];
        }

        // Auto mode — pick node with most free memory after filtering
        $nodes = $this->api('/nodes');
        $locationId = $config['location_id'] ?? null;
        $requiredMem = (int) ($config['memory_mb'] ?? 1024);
        $requiredDisk = (int) ($config['disk_mb'] ?? 5120);

        $candidates = [];
        foreach ($nodes as $node) {
            if ($locationId && ($node['locationId'] ?? null) !== $locationId) {
                continue;
            }
            if (($node['isOnline'] ?? false) === false) {
                continue;
            }

            try {
                $stats = $this->api('/nodes/' . $node['id'] . '/stats');
                $resources = $stats['resources'] ?? $stats;
                $freeMem = $resources['availableMemoryMb'] ?? ($resources['maxMemoryMb'] - $resources['allocatedMemoryMb'] ?? 0);
                $maxDisk = $resources['actualDiskTotalMb'] ?? ($node['totalDiskMb'] ?? 0);
                $usedDisk = $resources['actualDiskUsageMb'] ?? 0;
                $freeDisk = $maxDisk - $usedDisk;

                if ($freeMem >= $requiredMem && $freeDisk >= $requiredDisk) {
                    $candidates[] = [
                        'id' => $node['id'],
                        'name' => $node['name'],
                        'free_memory' => $freeMem,
                    ];
                }
            } catch (Exception $e) {
                Log::warning("Catalyst: Could not get stats for node {$node['id']}");
            }
        }

        if (empty($candidates)) {
            throw new Exception('No suitable node found with enough resources for deployment.');
        }

        usort($candidates, fn ($a, $b) => $b['free_memory'] <=> $a['free_memory']);
        return $candidates[0]['id'];
    }

    /**
     * Auto-assign ports from the node's free allocations.
     * Returns the first free allocation's port + ID for use in server creation.
     */
    private function autoAssignPorts(string $nodeId, array $template): array
    {
        $supportedPorts = $template['supportedPorts'] ?? [];
        $allocations = $this->api('/nodes/' . $nodeId . '/allocations');

        // Collect free allocations
        $freeAllocs = [];
        foreach ($allocations as $alloc) {
            if ($alloc['serverId'] === null) {
                $freeAllocs[] = $alloc;
            }
        }

        if (empty($freeAllocs)) {
            throw new Exception(
                'No free port allocations available on the selected node. ' .
                'Add more allocations in Catalyst before deploying servers.'
            );
        }

        // Use the first free allocation for primary
        $primary = $freeAllocs[0];
        $primaryPort = (int) $primary['port'];
        $allocationId = $primary['id'];

        // Build portBindings for additional supported container ports
        $portBindings = [];
        if (!empty($supportedPorts)) {
            foreach ($supportedPorts as $idx => $containerPort) {
                $containerPort = (int) $containerPort;
                if ($idx === 0) {
                    $portBindings[$containerPort] = $primaryPort;
                } elseif (isset($freeAllocs[$idx])) {
                    $portBindings[$containerPort] = (int) $freeAllocs[$idx]['port'];
                }
            }
        } else {
            $portBindings[$primaryPort] = $primaryPort;
        }

        return [
            'primaryPort' => $primaryPort,
            'allocationId' => $allocationId,
            'allocationIp' => $primary['ip'] ?? null,
            'portBindings' => $portBindings,
        ];
    }

    private function generateServerName(array $config, Service $service): string
    {
        if (!empty($config['servername'])) {
            return substr($config['servername'], 0, 64);
        }

        $prefix = $config['server_name_prefix'] ?? '{product} - {id}';
        $name = str_replace(
            ['{user}', '{product}', '{id}'],
            [
                preg_replace('/[^a-zA-Z0-9]/', '', $service->user->name ?? 'user'),
                preg_replace('/[^a-zA-Z0-9\s]/', '', $service->product->name ?? 'Server'),
                $service->id,
            ],
            $prefix
        );

        return substr(trim(preg_replace('/\s+/', ' ', $name)), 0, 64) ?: "Server #{$service->id}";
    }

    private function getServerId(int $serviceId): string
    {
        $mapping = $this->getMapping($serviceId);
        return $mapping->server_id;
    }

    /**
     * Return the base product config fields without synced data (fallback).
     */
    private function getBaseProductConfig(): array
    {
        return [
            [
                'name' => 'node_id',
                'label' => 'Node',
                'type' => 'text',
                'description' => 'Specific node ID or leave empty for auto-select. Save extension settings and sync first to see a dropdown.',
            ],
            [
                'name' => 'location_id',
                'label' => 'Location',
                'type' => 'text',
                'description' => 'Deployment location ID',
                'required' => true,
            ],
            [
                'name' => 'template_id',
                'label' => 'Template',
                'type' => 'text',
                'description' => 'Catalyst template ID. Save extension settings and sync first to see available templates.',
                'required' => true,
            ],
            [
                'name' => 'memory_mb', 'label' => 'Memory', 'type' => 'number', 'suffix' => 'MiB', 'required' => true, 'default' => 1024, 'min_value' => 512,
            ],
            [
                'name' => 'cpu_cores', 'label' => 'CPU Cores', 'type' => 'number', 'required' => true, 'default' => 1, 'min_value' => 0.5,
            ],
            [
                'name' => 'disk_mb', 'label' => 'Disk Space', 'type' => 'number', 'suffix' => 'MiB', 'required' => true, 'default' => 5120, 'min_value' => 1024,
            ],
            [
                'name' => 'backup_mb', 'label' => 'Backup Storage', 'type' => 'number', 'suffix' => 'MiB', 'default' => 0, 'min_value' => 0,
            ],
            [
                'name' => 'database_count', 'label' => 'Database Slots', 'type' => 'number', 'default' => 0, 'min_value' => 0,
            ],
            [
                'name' => 'primary_port', 'label' => 'Primary Port', 'type' => 'number', 'default' => 0, 'min_value' => 0, 'max_value' => 65535,
            ],
            [
                'name' => 'port_bindings', 'label' => 'Additional Port Bindings', 'type' => 'text', 'validation' => 'nullable|json',
            ],
            [
                'name' => 'network_mode', 'label' => 'Network Mode', 'type' => 'select', 'options' => ['bridge' => 'Bridge (default)', 'host' => 'Host networking'], 'default' => 'bridge',
            ],
            [
                'name' => 'server_name_prefix', 'label' => 'Server Name Prefix', 'type' => 'text', 'default' => '{product} - {id}',
            ],
        ];
    }

    private function getMapping(int $serviceId, bool $fail = true): ?object
    {
        $mapping = DB::table('catalyst_service_servers')->where('service_id', $serviceId)->first();
        if (!$mapping && $fail) {
            throw new Exception('No Catalyst server found for this service');
        }
        if ($mapping) {
            $this->ensureServerExists($serviceId, $mapping);
        }
        return $mapping;
    }

    /**
     * Verify the mapped server still exists on Catalyst.
     * If not, check if an admin pre-created it by name (link to it).
     * If still not found, recreate it automatically.
     */
    private function ensureServerExists(int $serviceId, object $mapping): void
    {
        try {
            $this->api('/servers/' . $mapping->server_id);
            return; // Server exists, nothing to do
        } catch (Exception $e) {
            if (!str_contains($e->getMessage(), 'not found') && !str_contains($e->getMessage(), '404')) {
                return; // Network/auth error — don't try to recreate
            }
        }

        // Server is gone. Check if an admin pre-created one with the expected name.
        $expectedName = $mapping->server_name;
        try {
            $servers = $this->api('/servers');
            $serverList = $servers['data'] ?? $servers;
            foreach ($serverList as $s) {
                if (($s['name'] ?? '') === $expectedName) {
                    // Found a server with matching name — link to it
                    $this->relinkServer($serviceId, $mapping, $s);
                    Log::info("Catalyst: Linked to admin pre-created server '{$expectedName}'", ['server_id' => $s['id']]);
                    return;
                }
            }
        } catch (Exception $e) {
            Log::warning("Catalyst: Could not search for admin pre-created server: {$e->getMessage()}");
        }

        // Not found anywhere — recreate
        try {
            $service = Service::find($serviceId);
            if (!$service) {
                return;
            }
            $product = $service->product;
            $productSettings = [];
            foreach (($product->settings ?? []) as $s) {
                $productSettings[$s->key] = $s->value;
            }
            $newServer = $this->createServer($service, $productSettings, []);
            Log::info("Catalyst: Recreated missing server for service #{$serviceId}", $newServer);
        } catch (Exception $e) {
            Log::error("Catalyst: Failed to recreate missing server for service #{$serviceId}: {$e->getMessage()}");
        }
    }

    /**
     * Update the mapping to point to a different Catalyst server.
     */
    private function relinkServer(int $serviceId, object $mapping, array $server): void
    {
        $connectionInfo = json_encode([
            'host' => $server['connection']['host'] ?? $server['primaryIp'] ?? null,
            'port' => $server['connection']['port'] ?? $server['primaryPort'] ?? null,
            'primary_ip' => $server['primaryIp'] ?? null,
            'primary_port' => $server['primaryPort'] ?? null,
        ]);

        $resourceAllocation = $mapping->resource_allocation;
        if (!$resourceAllocation) {
            $resourceAllocation = json_encode([
                'memory_mb' => $server['allocatedMemoryMb'] ?? 0,
                'cpu_cores' => $server['allocatedCpuCores'] ?? 0,
                'disk_mb' => $server['allocatedDiskMb'] ?? 0,
            ]);
        }

        DB::table('catalyst_service_servers')->where('service_id', $serviceId)->update([
            'server_id' => $server['id'],
            'node_id' => $server['nodeId'] ?? $mapping->node_id,
            'server_name' => $server['name'] ?? $mapping->server_name,
            'connection_info' => $connectionInfo,
            'resource_allocation' => $resourceAllocation,
            'updated_at' => now(),
        ]);
    }
}
