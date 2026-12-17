<?php

namespace Rocket\Core\Suite;

use Psr\Log\LoggerInterface;
use Rocket\Core\Entity\User;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * The applications of the suite, for the application switcher: published by Rocket Auth (GET /api/suite/apps,
 * its OpenID Connect clients shown in the switcher, and the address of its own interface for "Mon compte"),
 * cached 5 minutes. Empty when Rocket Auth cannot be reached.
 *
 * For one person, only the applications they may open (GET /oauth/suite/apps). This keeps the menu tidy; the access
 * itself is refused by Rocket Auth when they sign in.
 */
final class SuiteApps
{
    public function __construct(
        private readonly SuiteSettings $suite,
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
        private readonly LoggerInterface $logger,
    ) {
    }

    /** @return list<array{id: string, name: string, url: string, icon: string|null, description: string|null}> */
    public function all(): array
    {
        return $this->load()['apps'];
    }

    /**
     * The applications this person may open, cached 1 minute. Every application for an account that does not come from
     * Rocket Auth (emergency local access), and when Rocket Auth cannot say (older version, unreachable).
     *
     * @return list<array{id: string, name: string, url: string, icon: string|null, description: string|null}>
     */
    public function forUser(User $user): array
    {
        $subject = $user->getAuthenticationServer()?->isManaged() ? $user->getExternalId() : null;
        if (!$this->suite->isSuite() || null === $subject || '' === $this->suite->clientSecret()) {
            return $this->all();
        }

        $key = 'rocket_suite_user_apps_'.hash('xxh128', $this->suite->authUrl().'|'.$this->suite->clientId().'|'.$subject);
        $apps = $this->cache->get($key, function (ItemInterface $item) use ($subject): ?array {
            $item->expiresAfter(60);
            try {
                return $this->parse($this->httpClient->request('GET', $this->base().'/oauth/suite/apps', [
                    'query' => ['user' => $subject],
                    'auth_basic' => [rawurlencode($this->suite->clientId()), rawurlencode($this->suite->clientSecret())],
                    'timeout' => 5,
                    'headers' => ['Accept' => 'application/json'],
                ])->toArray()['apps'] ?? []);
            } catch (\Throwable $e) {
                $this->logger->info('Rocket Auth: applications of a user unavailable ({message}).', ['message' => $e->getMessage()]);

                return null;
            }
        });

        return $apps ?? $this->all();
    }

    /** Interface of Rocket Auth (the accounts), null when it does not say: its address (ROCKET_AUTH_URL) is then used. */
    public function accountUrl(): ?string
    {
        return $this->load()['account'];
    }

    /** @return array{apps: list<array{id: string, name: string, url: string, icon: string|null, description: string|null}>, account: string|null} */
    private function load(): array
    {
        if (!$this->suite->isSuite()) {
            return ['apps' => [], 'account' => null];
        }

        return $this->cache->get('rocket_suite_apps_v2_'.md5($this->suite->authUrl()), function (ItemInterface $item): array {
            $item->expiresAfter(300);
            try {
                $data = $this->httpClient->request('GET', $this->base().'/api/suite/apps', ['timeout' => 5, 'headers' => ['Accept' => 'application/json']])->toArray();
            } catch (\Throwable $e) {
                $this->logger->warning('Rocket Auth: applications of the suite unavailable ({message}).', ['message' => $e->getMessage()]);
                $item->expiresAfter(30);

                return ['apps' => [], 'account' => null];
            }
            $account = $data['account'] ?? null;

            return ['apps' => $this->parse($data['apps'] ?? $data), 'account' => \is_string($account) && preg_match('#^https?://#i', $account) ? $account : null];
        });
    }

    private function base(): string
    {
        return '' !== $this->suite->authInternalUrl() ? $this->suite->authInternalUrl() : $this->suite->authUrl();
    }

    /** @return list<array{id: string, name: string, url: string, icon: string|null, description: string|null}> */
    private function parse(mixed $data): array
    {
        $apps = [];
        foreach ((array) $data as $app) {
            if (\is_array($app) && \is_string($app['name'] ?? null) && \is_string($app['url'] ?? null) && preg_match('#^https?://#i', $app['url'])) {
                $apps[] = [
                    'id' => (string) ($app['id'] ?? $app['url']),
                    'name' => $app['name'],
                    'url' => $app['url'],
                    'icon' => \is_string($app['icon'] ?? null) ? $app['icon'] : null,
                    'description' => \is_string($app['description'] ?? null) ? $app['description'] : null,
                ];
            }
        }

        return $apps;
    }
}
