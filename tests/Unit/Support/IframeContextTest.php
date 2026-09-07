<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use Bootstrap\Core\Support\IframeContext;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class IframeContextTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        unset($_SERVER['HTTP_REFERER']);
    }

    public function test_it_reads_one_parameter_from_http_referer(): void
    {
        $_SERVER['HTTP_REFERER'] = 'https://portal.example.test/marketplace/app/3/?id=15&test=Y';

        self::assertSame('15', IframeContext::getReferrerParameters('id'));
    }

    public function test_it_reads_multiple_parameters_from_http_referer(): void
    {
        $_SERVER['HTTP_REFERER'] = 'https://portal.example.test/marketplace/app/3/?id=15&test=Y';

        self::assertSame(
            ['id' => '15', 'test' => 'Y', 'missing' => null],
            IframeContext::getReferrerParameters(['id', 'test', 'missing'])
        );
    }

    #[TestWith([null])]
    #[TestWith([''])]
    #[TestWith(['https://portal.example.test/marketplace/app/3/'])]
    public function test_it_returns_empty_values_without_query_parameters(?string $referrer): void
    {
        if ($referrer !== null) {
            $_SERVER['HTTP_REFERER'] = $referrer;
        }

        self::assertNull(IframeContext::getReferrerParameters('id'));
        self::assertSame(
            ['id' => null],
            IframeContext::getReferrerParameters(['id'])
        );
    }

    public function test_it_rejects_array_parameter_as_scalar(): void
    {
        $_SERVER['HTTP_REFERER'] = 'https://portal.example.test/marketplace/app/3/?id[]=15&id[]=16';

        self::assertNull(IframeContext::getReferrerParameters('id'));
    }

    public function test_it_ignores_empty_parameter_names(): void
    {
        $_SERVER['HTTP_REFERER'] = 'https://portal.example.test/marketplace/app/3/?id=15&test=Y';

        self::assertNull(IframeContext::getReferrerParameters(''));
        self::assertSame(
            ['id' => '15', 'test' => 'Y'],
            IframeContext::getReferrerParameters(['id', '', '  ', 'test'])
        );
    }
}
