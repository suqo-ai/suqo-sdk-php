<?php

declare(strict_types=1);

namespace Suqo\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Suqo\ProrationMode;

/**
 * `ProrationMode::parse()` — a known wire value as a case, anything else kept.
 */
final class ProrationModeTest extends TestCase
{
    public function testAKnownValueParsesToItsCase(): void
    {
        self::assertSame(ProrationMode::NextBillingDate, ProrationMode::parse('next_billing_date'));
    }

    public function testAnUnknownValueStaysItsString(): void
    {
        self::assertSame('end_of_term', ProrationMode::parse('end_of_term'));
    }

    public function testANonStringIsNull(): void
    {
        self::assertNull(ProrationMode::parse(3));
    }
}
