<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests\Fixture;

use WilyCode\Mapper\Attribute\MapFrom;

final readonly class OrderDto
{
    public function __construct(
        #[MapFrom('user.firstName')] public string $userFirstName,
    ) {
    }
}
