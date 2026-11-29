<?php

namespace App\Support;

use App\Auth\Oidc\OidcDiscovery;

/**
 * Thin facade over config/easm.php oidc for Blade and controllers.
 */
class OidcConfig
{
    public function __construct(private OidcDiscovery $discovery) {}

    public function enabled(): bool
    {
        return $this->discovery->enabled();
    }

    public function callbackUrl(): string
    {
        return $this->discovery->callbackUrl();
    }
}
