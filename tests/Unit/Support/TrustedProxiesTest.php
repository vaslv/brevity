<?php

namespace Tests\Unit\Support;

use App\Support\TrustedProxies;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TrustedProxiesTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function everyProxy(): array
    {
        return [
            'asterisk' => ['*'],
            'double asterisk' => ['**'],
            'asterisk in a list' => ['10.1.2.0/28,*'],
        ];
    }

    public function test_a_comma_separated_list_is_parsed_and_trimmed(): void
    {
        $this->assertSame(
            ['10.1.2.0/28', '203.0.113.5'],
            TrustedProxies::parse(' 10.1.2.0/28 , 203.0.113.5 '),
        );
    }

    public function test_an_empty_value_trusts_no_proxy(): void
    {
        $this->assertSame([], TrustedProxies::parse(null));
        $this->assertSame([], TrustedProxies::parse(''));
        $this->assertSame([], TrustedProxies::parse('   '));
    }

    public function test_blank_entries_are_dropped(): void
    {
        $this->assertSame(['10.1.2.0/28'], TrustedProxies::parse('10.1.2.0/28,,'));
    }

    #[DataProvider('everyProxy')]
    public function test_trusting_every_proxy_is_refused(string $raw): void
    {
        $this->expectException(InvalidArgumentException::class);

        TrustedProxies::parse($raw);
    }
}
