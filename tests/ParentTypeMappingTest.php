<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests;

use PHPUnit\Framework\TestCase;
use WilyCode\Mapper\Mapper;
use WilyCode\Mapper\Tests\Fixture\ParentTypeBase;
use WilyCode\Mapper\Tests\Fixture\ParentTypeChild;

final class ParentTypeMappingTest extends TestCase
{
    public function testParentTypeIsMappedToItsDeclaringClass(): void
    {
        $child = new Mapper()->map(['parent' => ['name' => 'Ada']], ParentTypeChild::class);

        self::assertInstanceOf(ParentTypeBase::class, $child->parent);
        self::assertSame('Ada', $child->parent->name);
    }
}
