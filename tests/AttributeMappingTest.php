<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests;

use PHPUnit\Framework\TestCase;
use WilyCode\Mapper\Mapper;
use WilyCode\Mapper\Tests\Fixture\AliasDto;
use WilyCode\Mapper\Tests\Fixture\OrderDto;
use WilyCode\Mapper\Tests\Fixture\Profile;

final class AttributeMappingTest extends TestCase
{
    private const ROW = ['id' => 1, 'first_name' => 'Ada'];

    public function testPaths(): void
    {
        $input = ['lastName' => 'D', 'user' => (object) self::ROW];
        self::assertEquals(new AliasDto('D', 'Ada'), new Mapper()->map($input, AliasDto::class));
    }

    public function testExplicitPathOverridesSnakeCaseOnlyForItsParameter(): void
    {
        $profile = new Mapper()->map([
            'account' => ['display' => 'Ada'],
            'display_name' => 'Ignored',
            'last_name' => 'Nowak',
        ], Profile::class);
        self::assertEquals(new Profile('Ada', 'Nowak'), $profile);
    }

    public function testPathCanTraverseChainedGettersOnAnObject(): void
    {
        $order = new class {
            public function getUser(): object
            {
                return new class {
                    public function getFirstName(): string
                    {
                        return 'Ada';
                    }
                };
            }
        };

        $dto = new Mapper()->map($order, OrderDto::class);

        self::assertSame('Ada', $dto->userFirstName);
    }

    public function testMissingExplicitPathDoesNotFallBackToInferredKey(): void
    {
        $this->expectExceptionMessage('account.display is missing');
        new Mapper()->map(['display_name' => 'Ada', 'last_name' => 'Nowak'], Profile::class);
    }
}
