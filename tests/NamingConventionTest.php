<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests;

use PHPUnit\Framework\TestCase;
use WilyCode\Mapper\NamingConvention;

final class NamingConventionTest extends TestCase
{
    public function testAcronyms(): void
    {
        self::assertSame('api_url_value', NamingConvention::SnakeCase->key('apiURLValue'));
    }

    public function testSnakeCase(): void
    {
        self::assertSame('is_active', NamingConvention::SnakeCase->key('isActive'));
        self::assertSame('user2_id', NamingConvention::SnakeCase->key('user2Id'));
        self::assertSame('email', NamingConvention::SnakeCase->key('email'));
    }

    public function testCamelCase(): void
    {
        self::assertSame('firstName', NamingConvention::CamelCase->key('FirstName'));
        self::assertSame('firstName', NamingConvention::CamelCase->key('firstName'));
    }
}
