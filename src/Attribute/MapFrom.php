<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Attribute;

use Attribute;

#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class MapFrom
{
    public function __construct(public string $path)
    {
    }
}
