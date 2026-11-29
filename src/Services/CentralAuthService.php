<?php

namespace AmirBayan\Auth\Services;

use AmirBayan\Auth\Contracts\CentralAuthContract;
use AmirBayan\Auth\Exceptions\CentralApiException;
use AmirBayan\Auth\Exceptions\InvalidTokenException;
use AmirBayan\Auth\Models\CentralUser;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class CentralAuthService implements CentralAuthContract
{
    public function __construct(private array $config) {}

    public function user(string $token): CentralUser
    {
        if (($this->config['cache']['enabled'] ?? false) && ($cached = Cache::get($this->cacheKey($token)))) {
            return new CentralUser($cached);
        }

        $url = $this->endpointUrl();

        try {
            $request = Http::acceptJson()
                ->withToken($token)
                ->timeout((int) ($this->config['timeout'] ?? 5))
                ->withOptions(['allow_redirects' => false]);
            if (!($this->config['ssl_verify'] ?? true)) {
                $request = $request->withoutVerifying();
            }
            $response = $request->get($url);
        } catch (Throwable) {
            // Do not retain the transport exception: it may contain request details or credentials.
            throw new CentralApiException();
        }

        if ($response->status() === 401) {
            throw new InvalidTokenException();
        }

        if (!$response->successful()) {
            throw new CentralApiException();
        }

        $payload = $response->json();
        if (!is_array($payload)) {
            throw new CentralApiException('The central authentication service returned an invalid response.');
        }

        $attributes = [];
        foreach (($this->config['user_fields'] ?? []) as $field => $path) {
            $attributes[$field] = data_get($payload, $path);
        }

        if (!array_key_exists('id', $attributes) || $attributes['id'] === null) {
            throw new CentralApiException('The central authentication service returned an invalid user.');
        }

        if (($this->config['cache']['enabled'] ?? false) && (int) ($this->config['cache']['ttl'] ?? 0) > 0) {
            Cache::put($this->cacheKey($token), $attributes, (int) $this->config['cache']['ttl']);
        }

        return new CentralUser($attributes);
    }

    private function endpointUrl(): string
    {
        $base = rtrim((string) ($this->config['api_url'] ?? ''), '/');
        $path = (string) ($this->config['user_endpoint'] ?? '/api/current-user');
        $parts = parse_url($base);
        if (!$parts || strtolower($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            throw new CentralApiException('AMIR_CORE_URL must be a valid HTTPS URL.');
        }
        // Only relative paths are accepted, so an endpoint cannot redirect the bearer token to another host.
        if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//') || parse_url($path, PHP_URL_HOST) !== null) {
            throw new CentralApiException('The configured user endpoint must be a relative path.');
        }

        return $base.'/'.ltrim($path, '/');
    }

    private function cacheKey(string $token): string
    {
        return 'amir-auth.user.'.hash('sha256', $token);
    }
}
