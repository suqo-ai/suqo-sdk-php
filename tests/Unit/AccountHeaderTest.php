<?php

declare(strict_types=1);

namespace Suqo\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Suqo\Exception\SuqoConfigError;
use Suqo\SuqoClient;
use Suqo\Tests\Support\MockHttpClient;

/**
 * Acting as a sub-seller — the `Suqo-Account` header.
 */
final class AccountHeaderTest extends TestCase
{
    private const KEY = 'su_test_key_abc';

    public function testNoAccountSendsNoHeader(): void
    {
        $http = (new MockHttpClient())->pushJson(200, self::emptyPage());

        (new SuqoClient(apiKey: self::KEY, httpClient: $http))->customers->list();

        self::assertArrayNotHasKey('Suqo-Account', $http->lastRequest()->headers);
    }

    public function testTheAccountOptionSendsTheHeader(): void
    {
        $http = (new MockHttpClient())->pushJson(200, self::emptyPage());

        (new SuqoClient(apiKey: self::KEY, httpClient: $http, account: 'usr_8c1d2e3f4'))->customers->list();

        self::assertSame('usr_8c1d2e3f4', $http->lastRequest()->headers['Suqo-Account']);
    }

    public function testWithAccountSendsTheHeader(): void
    {
        $http = (new MockHttpClient())->pushJson(200, self::emptyPage());

        (new SuqoClient(apiKey: self::KEY, httpClient: $http))->withAccount('usr_8c1d2e3f4')->customers->list();

        self::assertSame('usr_8c1d2e3f4', $http->lastRequest()->headers['Suqo-Account']);
    }

    public function testWithAccountLeavesTheOriginalClientAlone(): void
    {
        $http = (new MockHttpClient())->pushJson(200, self::emptyPage());
        $suqo = new SuqoClient(apiKey: self::KEY, httpClient: $http);

        $suqo->withAccount('usr_8c1d2e3f4');
        $suqo->customers->list();

        self::assertArrayNotHasKey('Suqo-Account', $http->lastRequest()->headers);
    }

    public function testWithAccountNullActsAsTheKeysOwnAccount(): void
    {
        $http = (new MockHttpClient())->pushJson(200, self::emptyPage());

        (new SuqoClient(apiKey: self::KEY, httpClient: $http, account: 'usr_8c1d2e3f4'))->withAccount(null)->customers->list();

        self::assertArrayNotHasKey('Suqo-Account', $http->lastRequest()->headers);
    }

    public function testNextPageLinksCarryTheHeaderToo(): void
    {
        $http = (new MockHttpClient())
            ->pushJson(200, ['count' => 2, 'next' => 'https://test-be.suqo.ai/api/v1/customers/?page=2', 'previous' => null, 'results' => [['id' => 'cus_1']]])
            ->pushJson(200, ['count' => 2, 'next' => null, 'previous' => null, 'results' => [['id' => 'cus_2']]]);

        iterator_to_array((new SuqoClient(apiKey: self::KEY, httpClient: $http, account: 'usr_8c1d2e3f4'))->customers->autoPaging(), false);

        self::assertSame('usr_8c1d2e3f4', $http->lastRequest()->headers['Suqo-Account']);
    }

    public function testABlankAccountIsRefused(): void
    {
        $this->expectException(SuqoConfigError::class);

        new SuqoClient(apiKey: self::KEY, httpClient: new MockHttpClient(), account: '  ');
    }

    public function testALineBreakInTheAccountIsRefused(): void
    {
        $this->expectException(SuqoConfigError::class);

        (new SuqoClient(apiKey: self::KEY, httpClient: new MockHttpClient()))->withAccount("usr_1\r\nX-Evil: 1");
    }

    /** @return array<string, mixed> */
    private static function emptyPage(): array
    {
        return ['count' => 0, 'next' => null, 'previous' => null, 'results' => []];
    }
}
