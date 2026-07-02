<?php

declare(strict_types=1);

namespace OpenSwag\CodeIgniter\Auth;

/**
 * Framework-free docs auth decision: HTTP basic auth or a `?key=` API key,
 * mirroring the docs_auth behavior of the other adapters.
 *
 * The filter feeds it credentials from the request; a null result means allow.
 */
class DocsAuthGate
{
    public function __construct(
        private array $config,
    ) {
    }

    /**
     * @return array{status: int, headers: array<string, string>, body: string}|null Denial response, or null to allow
     */
    public function check(?string $username, ?string $password, ?string $apiKey): ?array
    {
        if (!$this->isAuthEnabled()) {
            return null;
        }

        $configUser = $this->config['username'] ?? '';
        $configPass = $this->config['password'] ?? '';
        $configKey = $this->config['api_key'] ?? '';

        if ($configUser !== '' && $configPass !== '') {
            if ($username !== null && $password !== null
                && hash_equals($configUser, $username)
                && hash_equals($configPass, $password)) {
                return null;
            }

            return $this->unauthorized();
        }

        if ($configKey !== '') {
            if (is_string($apiKey) && $apiKey !== '' && hash_equals($configKey, $apiKey)) {
                return null;
            }

            return $this->unauthorized();
        }

        // Auth enabled but no credentials configured — treat as disabled
        return null;
    }

    private function isAuthEnabled(): bool
    {
        if (empty($this->config['enabled'])) {
            return false;
        }

        $username = $this->config['username'] ?? '';
        $password = $this->config['password'] ?? '';
        $apiKey = $this->config['api_key'] ?? '';

        return $username !== '' || $password !== '' || $apiKey !== '';
    }

    private function unauthorized(): array
    {
        $realm = $this->config['realm'] ?? 'API Documentation';

        return [
            'status' => 401,
            'headers' => ['WWW-Authenticate' => sprintf('Basic realm="%s"', $realm)],
            'body' => 'Unauthorized',
        ];
    }
}
