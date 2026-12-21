<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests\Fixture;

use WilyCode\Mapper\Attribute\MapFrom;

final readonly class Profile
{
    public function __construct(
        #[MapFrom('account.display')] public string $displayName,
        public string $lastName,
    ) {
    }
}
