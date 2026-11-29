<?php

namespace Easm\Recovery;

/**
 * Standalone admin-access recovery token (OIDC provider down, or lost local admin).
 * Lives at storage/app/admin-recovery.token — not in git. Operators copy the value
 * from the APES Vault item "EASM Admin Recovery Token".
 * Plain PHP — no Laravel.
 */
class AdminRecoveryToken
{
    public const FILENAME = 'admin-recovery.token';

    /** @var string */
    private $storageApp;

    public function __construct(string $storageApp)
    {
        $this->storageApp = rtrim(str_replace('\\', '/', $storageApp), '/');
    }

    public function path(): string
    {
        return $this->storageApp.'/'.self::FILENAME;
    }

    public function issue(): string
    {
        if (! is_dir($this->storageApp) && ! mkdir($this->storageApp, 0750, true) && ! is_dir($this->storageApp)) {
            throw new \RuntimeException('Could not create storage/app for the admin recovery token.');
        }

        $token = bin2hex(random_bytes(32));
        if (file_put_contents($this->path(), $token.PHP_EOL, LOCK_EX) === false) {
            throw new \RuntimeException('Could not write the admin recovery token.');
        }

        return $token;
    }

    public function read(): ?string
    {
        $path = $this->path();
        if (! is_file($path)) {
            return null;
        }

        $value = trim((string) file_get_contents($path));

        return $value !== '' ? $value : null;
    }

    public function matches(?string $provided): bool
    {
        $expected = $this->read();
        if ($expected === null || $provided === null || $provided === '') {
            return false;
        }

        return hash_equals($expected, $provided);
    }

    public function clear(): void
    {
        $path = $this->path();
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
