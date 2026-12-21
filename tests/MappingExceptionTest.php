<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WilyCode\Mapper\Mapper;
use WilyCode\Mapper\MappingException;
use WilyCode\Mapper\Tests\Fixture\AliasDto;
use WilyCode\Mapper\Tests\Fixture\Contact;
use WilyCode\Mapper\Tests\Fixture\Team;
use WilyCode\Mapper\Tests\Fixture\User;

final class MappingExceptionTest extends TestCase
{
    private const ROW = ['id' => 1, 'first_name' => 'Ada'];

    public static function invalid(): iterable
    {
        foreach ([[], ['id' => 1], ['first_name' => 'A'], ['first_name' => null] + self::ROW] as $row) {
            yield [$row, User::class];
        }
        foreach ([false, 'test', [1], [[]], null] as $items) {
            yield [['team_lead' => self::ROW, 'users' => $items], Team::class];
        }
        yield [['team_lead' => self::ROW, 'users' => [], 'role' => 'unknown'], Team::class];
        yield [['user' => null, 'lastName' => 'D'], AliasDto::class];
        yield [[], \stdClass::class];
        yield [[], 'UnavailableClass'];
    }

    #[DataProvider('invalid')]
    public function testInvalidInput(array $input, string $class): void
    {
        $this->expectException(MappingException::class);
        new Mapper()->map($input, $class);
    }

    public function testMissingPath(): void
    {
        $this->expectExceptionMessage('users[1].first_name');
        new Mapper()->map(['team_lead' => self::ROW, 'users' => [self::ROW, ['id' => 2]]], Team::class);
    }

    public function testRowIndexIsReported(): void
    {
        $this->expectException(MappingException::class);
        $this->expectExceptionMessage('User[1].id');
        new Mapper()->mapMany([self::ROW, []], User::class);
    }

    public function testGetterErrorRetainsCause(): void
    {
        $source = new class {
            public function getEmail(): string
            {
                throw new \LogicException('Unavailable');
            }
        };
        try {
            new Mapper()->map($source, Contact::class);
            self::fail('Getter should fail.');
        } catch (MappingException $error) {
            self::assertInstanceOf(\LogicException::class, $error->getPrevious());
            self::assertStringContainsString('Contact.email', $error->getMessage());
        }
    }
}
