<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests;

use PHPUnit\Framework\TestCase;
use WilyCode\Mapper\Mapper;
use WilyCode\Mapper\MappingException;
use WilyCode\Mapper\Tests\Fixture\AliasDto;
use WilyCode\Mapper\Tests\Fixture\User;

final class MapperTest extends TestCase
{
    private const ROW = ['id' => 1, 'first_name' => 'Ada'];

    public function testExistingInstancePassesThrough(): void
    {
        $user = new User(1, 'Ada');
        self::assertSame($user, new Mapper()->map($user, User::class));
    }

    public function testReusedMapperKeepsPlansSeparateAcrossSourcesAndTargets(): void
    {
        $mapper = new Mapper();
        self::assertSame('Ada', $mapper->map(self::ROW, User::class)->firstName);
        self::assertSame('Lin', $mapper->map(['lastName' => 'Lin', 'user' => self::ROW], AliasDto::class)->lastName);
        $source = (object) ['id' => 2, 'firstName' => 'Eva'];
        self::assertEquals(new User(2, 'Eva'), $mapper->map($source, User::class));
        self::assertSame('Max', $mapper->map(['first_name' => 'Max'] + self::ROW, User::class)->firstName);
    }

    public function testFailedMappingDoesNotPoisonNextCall(): void
    {
        $mapper = new Mapper();
        try {
            $mapper->map([], User::class);
            self::fail('Missing ID should fail.');
        } catch (MappingException $error) {
            self::assertStringContainsString('User.id', $error->getMessage());
        }

        self::assertEquals(new User(1, 'Ada'), $mapper->map(self::ROW, User::class));
    }
}
