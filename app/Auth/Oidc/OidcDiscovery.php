<?php

namespace App\Auth\Oidc;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OidcDiscovery
{
    /**
     * Fetch and validate an OpenID Connect discovery document.
     *
     * @return array{issuer: string, authorization_endpoint: string, token_endpoint: string, jwks_uri: string, userinfo_endpoint?: string}
     */
    public function fetch(string $discoveryUrl): array
    {
        $url = trim($discoveryUrl);
        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('Enter a valid OpenID discovery URL.');
        }

        $response = Http::timeout(10)
            ->acceptJson()
            ->get($url);

        if (! $response->successful()) {
            throw new RuntimeException('Could not reach the OpenID discovery URL (HTTP '.$response->status().').');
        }

        $document = $response->json();
        if (! is_array($document)) {
            throw new RuntimeException('The discovery document was not valid JSON.');
        }

        foreach (['issuer', 'authorization_endpoint', 'token_endpoint', 'jwks_uri'] as $key) {
            if (blank($document[$key] ?? null) || ! is_string($document[$key])) {
                throw new RuntimeException("The discovery document is missing a valid \"{$key}\".");
            }
        }

        return [
            'issuer' => (string) $document['issuer'],
            'authorization_endpoint' => (string) $document['authorization_endpoint'],
            'token_endpoint' => (string) $document['token_endpoint'],
            'jwks_uri' => (string) $document['jwks_uri'],
            'userinfo_endpoint' => isset($document['userinfo_endpoint']) ? (string) $document['userinfo_endpoint'] : null,
        ];
    }

    /**
     * Suggest a discovery URL when running on Cloudron.
     */
    public function suggestedUrl(?string $apiOrigin = null, ?string $appUrl = null): string
    {
        $origin = trim((string) ($apiOrigin ?: env('CLOUDRON_API_ORIGIN')));
        if ($origin !== '') {
            return rtrim($origin, '/').'/.well-known/openid-configuration';
        }

        $app = trim((string) ($appUrl ?: config('app.url') ?: env('CLOUDRON_APP_ORIGIN')));
        if ($app !== '' && filter_var($app, FILTER_VALIDATE_URL)) {
            $host = parse_url($app, PHP_URL_HOST);
            if (is_string($host) && str_contains($host, '.')) {
                $parts = explode('.', $host);
                if (count($parts) >= 3) {
                    $parent = implode('.', array_slice($parts, -2));

                    return 'https://my.'.$parent.'/.well-known/openid-configuration';
                }
            }
        }

        return '';
    }

    public function callbackUrl(?string $appUrl = null): string
    {
        $base = rtrim((string) ($appUrl ?: env('CLOUDRON_APP_ORIGIN') ?: config('app.url')), '/');

        return $base.config('easm.oidc.redirect_path', '/auth/cloudron/callback');
    }

    public function enabled(): bool
    {
        if (! filter_var(config('easm.oidc.enabled'), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        // Local Herd stays on EASM accounts only.
        if (app()->environment('local')) {
            return false;
        }

        return filled(config('easm.oidc.discovery_url'))
            && filled(config('easm.oidc.client_id'))
            && filled(config('easm.oidc.client_secret'));
    }
}
