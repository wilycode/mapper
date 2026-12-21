<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WilyCode\Mapper\Mapper;
use WilyCode\Mapper\MappingException;
use WilyCode\Mapper\Tests\Fixture\Role;
use WilyCode\Mapper\Tests\Fixture\Team;
use WilyCode\Mapper\Tests\Fixture\User;

final class TypeConversionTest extends TestCase
{
    private const ROW = ['id' => 1, 'first_name' => 'Ada'];

    public static function flags(): iterable
    {
        foreach ([true, false, 1, 0, '1', '0'] as $value) {
            yield [$value, (bool) $value];
        }
    }

    #[DataProvider('flags')]
    public function testFlags(mixed $flag, bool $expected): void
    {
        $user = new Mapper()->map(self::ROW + ['is_active' => $flag], User::class);
        self::assertSame($expected, $user->isActive);
    }

    public function testCanonicalIntegerStrings(): void
    {
        $mapper = new Mapper();
        foreach ([PHP_INT_MIN, -1, 0, 1, PHP_INT_MAX] as $id) {
            self::assertSame($id, $mapper->map(['id' => (string) $id] + self::ROW, User::class)->id);
        }
    }

    public function testExistingEnumCase(): void
    {
        $input = ['team_lead' => self::ROW, 'users' => [], 'role' => Role::Admin];
        self::assertSame(Role::Admin, new Mapper()->map($input, Team::class)->role);
    }

    public function testUnknownEnumRetainsOriginalError(): void
    {
        try {
            new Mapper()->map(['team_lead' => self::ROW, 'users' => [], 'role' => 'invalid'], Team::class);
            self::fail('Unknown role should fail.');
        } catch (MappingException $error) {
            self::assertInstanceOf(\ValueError::class, $error->getPrevious());
            self::assertStringContainsString('Team.role', $error->getMessage());
        }
    }

    public static function invalidScalars(): iterable
    {
        foreach (['', 'yes', 'false', 2, -1, null, [], 1.0] as $v) {
            yield [['is_active' => $v] + self::ROW];
        }
        foreach (['', '1.2', '1e2', '001', '5x', '92233720368547758080', null, false, [], 1.2] as $v) {
            yield [['id' => $v] + self::ROW];
        }
    }

    #[DataProvider('invalidScalars')]
    public function testInvalidScalarIsRejected(array $input): void
    {
        $this->expectException(MappingException::class);
        new Mapper()->map($input, User::class);
    }
}
