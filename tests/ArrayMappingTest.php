<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests;

use PHPUnit\Framework\TestCase;
use WilyCode\Mapper\Mapper;
use WilyCode\Mapper\MappingException;
use WilyCode\Mapper\Tests\Fixture\Contact;
use WilyCode\Mapper\Tests\Fixture\Record;
use WilyCode\Mapper\Tests\Fixture\Tree;
use WilyCode\Mapper\Tests\Fixture\User;

final class ArrayMappingTest extends TestCase
{
    private const ROW = ['id' => 1, 'first_name' => 'Ada'];

    public function testDefaultsAndNull(): void
    {
        $mapper = new Mapper();
        self::assertEquals(new User(1, 'Ada'), $mapper->map(self::ROW + ['unused' => 2], User::class));
        self::assertNull($mapper->map(self::ROW + ['email' => null], User::class)->email);
    }

    public function testEmptyArrayUsesConstructorDefaults(): void
    {
        self::assertEquals(new Tree(), new Mapper()->map([], Tree::class));
    }

    public function testExtraKeysAreIgnoredForReadonlyObjects(): void
    {
        $user = new Mapper()->map(self::ROW + ['admin' => true], User::class);
        self::assertFalse(property_exists($user, 'admin'));
        self::assertEquals(new User(1, 'Ada'), $user);
    }

    public function testInheritedConstructorWithoutMapAttribute(): void
    {
        $record = new Mapper()->map(['record_id' => 42], Record::class);
        self::assertSame(42, $record->recordId);
    }

    public function testRequiredNullableParameterAcceptsExplicitNull(): void
    {
        self::assertNull(new Mapper()->map(['email' => null], Contact::class)->email);
    }

    public function testRequiredNullableParameterStillNeedsAKey(): void
    {
        $this->expectException(MappingException::class);
        $this->expectExceptionMessage('Contact.email is missing');
        new Mapper()->map([], Contact::class);
    }
}
