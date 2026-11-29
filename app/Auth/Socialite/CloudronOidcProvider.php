<?php

namespace App\Auth\Socialite;

use App\Auth\Oidc\OidcDiscovery;
use Illuminate\Support\Arr;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\ProviderInterface;
use Laravel\Socialite\Two\User;
use RuntimeException;

class CloudronOidcProvider extends AbstractProvider implements ProviderInterface
{
    /**
     * @var list<string>
     */
    protected $scopes = ['openid', 'profile', 'email', 'groups'];

    protected $scopeSeparator = ' ';

    protected ?array $discovery = null;

    protected function getAuthMethod(): string
    {
        return 'openid';
    }

    /**
     * @return array{issuer: string, authorization_endpoint: string, token_endpoint: string, jwks_uri: string, userinfo_endpoint?: string|null}
     */
    protected function discovery(): array
    {
        if ($this->discovery !== null) {
            return $this->discovery;
        }

        $url = (string) config('easm.oidc.discovery_url');
        $this->discovery = app(OidcDiscovery::class)->fetch($url);

        return $this->discovery;
    }

    protected function getAuthUrl($state): string
    {
        return $this->buildAuthUrlFromBase($this->discovery()['authorization_endpoint'], $state);
    }

    protected function getTokenUrl(): string
    {
        return $this->discovery()['token_endpoint'];
    }

    /**
     * @param  string  $token
     * @return array<string, mixed>
     */
    protected function getUserByToken($token): array
    {
        $userinfo = $this->discovery()['userinfo_endpoint'] ?? null;
        if (blank($userinfo)) {
            throw new RuntimeException('The OpenID provider does not advertise a userinfo endpoint.');
        }

        $response = $this->getHttpClient()->get($userinfo, [
            'headers' => [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer '.$token,
            ],
        ]);

        return json_decode((string) $response->getBody(), true) ?: [];
    }

    /**
     * @param  array<string, mixed>  $user
     */
    protected function mapUserToObject(array $user): User
    {
        return (new User)->setRaw($user)->map([
            'id' => Arr::get($user, 'sub'),
            'nickname' => Arr::get($user, 'preferred_username'),
            'name' => Arr::get($user, 'name') ?: Arr::get($user, 'preferred_username'),
            'email' => Arr::get($user, 'email'),
            'avatar' => Arr::get($user, 'picture'),
        ]);
    }

    /**
     * @param  string  $code
     * @return array<string, mixed>
     */
    protected function getTokenFields($code): array
    {
        return array_merge(parent::getTokenFields($code), [
            'grant_type' => 'authorization_code',
        ]);
    }
}
