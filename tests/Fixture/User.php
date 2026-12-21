<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests\Fixture;

use WilyCode\Mapper\Attribute\Map;

#[Map]
final readonly class User
{
    public function __construct(
        public int $id,
        public string $firstName,
        public bool $isActive = true,
        public ?string $email = 'default',
    ) {
    }
}
