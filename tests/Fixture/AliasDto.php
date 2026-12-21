<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests\Fixture;

use WilyCode\Mapper\Attribute\Map;
use WilyCode\Mapper\Attribute\MapFrom;
use WilyCode\Mapper\NamingConvention;

#[Map(NamingConvention::CamelCase)]
final readonly class AliasDto
{
    public function __construct(
        public string $lastName,
        #[MapFrom('user.first_name')] public string $givenName,
    ) {
    }
}
