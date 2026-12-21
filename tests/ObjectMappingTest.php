<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests;

use PHPUnit\Framework\TestCase;
use WilyCode\Mapper\Mapper;
use WilyCode\Mapper\Tests\Fixture\Contact;
use WilyCode\Mapper\Tests\Fixture\User;

final class ObjectMappingTest extends TestCase
{
    public function testGetters(): void
    {
        $input = new class {
            public string $id = '1';
            private string $firstName = 'hidden';

            public function getFirstName(): string
            {
                return 'Ada';
            }

            public function isActive(): bool
            {
                return false;
            }
        };
        self::assertEquals(new User(1, 'Ada', false), new Mapper()->map($input, User::class));
    }

    public function testInaccessibleStaticAndParameterizedGettersAreSkipped(): void
    {
        $source = new class {
            public int $id = 4;
            public string $firstName = 'Max';

            private function isActive(): bool
            {
                return false;
            }

            public static function getEmail(): string
            {
                return 'hidden';
            }

            public function getIsActive(int $id): bool
            {
                return false;
            }
        };

        self::assertEquals(new User(4, 'Max'), new Mapper()->map($source, User::class));
    }

    public function testPublicPropertyWinsOverGetterEvenWhenNull(): void
    {
        $source = new class {
            public ?string $email = null;

            public function getEmail(): string
            {
                return 'fallback';
            }
        };
        self::assertNull(new Mapper()->map($source, Contact::class)->email);
    }
}
