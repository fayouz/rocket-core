<?php

namespace Rocket\Core\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Rocket\Core\Update\ReleaseChecker;
use Rocket\Core\Update\UpdateException;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/** A private repository: a read-only token, sent to GitHub only when there is one. */
final class ReleaseCheckerTest extends TestCase
{
    /** @var list<array<string, mixed>> */
    private array $requests = [];

    private function checker(string $token, int $status = 200): ReleaseChecker
    {
        $client = new MockHttpClient(function (string $method, string $url, array $options) use ($status) {
            $this->requests[] = $options['normalized_headers'] ?? [];

            return new MockResponse(200 === $status ? '[{"tag_name": "v1.2.0", "html_url": "https://github.com/acme/private/releases/tag/v1.2.0"}]' : '{}', ['http_code' => $status, 'response_headers' => ['content-type' => 'application/json']]);
        });

        return new ReleaseChecker($client, new ArrayAdapter(), 'acme/private', '1.0.0', '/nowhere', $token);
    }

    public function testTheTokenIsSentWhenThereIsOne(): void
    {
        self::assertSame('1.2.0', $this->checker(" secret-value\n")->latest()?->version);
        self::assertSame(['Authorization: Bearer secret-value'], $this->requests[0]['authorization']);

        $this->requests = [];
        $this->checker('')->latest();
        self::assertArrayNotHasKey('authorization', $this->requests[0]);
    }

    /** @return iterable<string, array{string, int, string}> */
    public static function errors(): iterable
    {
        yield 'private, no token' => ['', 404, 'S’il est privé, donnez un jeton en lecture dans UPDATE_GITHUB_TOKEN.'];
        yield 'token without access' => ['secret-value', 404, 'le jeton UPDATE_GITHUB_TOKEN n’y donne pas accès'];
        yield 'expired token' => ['secret-value', 401, 'expiré, révoqué ou mal recopié'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('errors')]
    public function testClearErrorsWithoutTheToken(string $token, int $status, string $message): void
    {
        try {
            $this->checker($token, $status)->latest();
            self::fail('An error was expected.');
        } catch (UpdateException $e) {
            self::assertStringContainsString($message, $e->getMessage());
            self::assertStringNotContainsString('secret-value', $e->getMessage());
        }
    }
}
