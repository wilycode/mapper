<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Attribute;

use Attribute;

#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class MapCollection
{
    public function __construct(public string $class)
    {
    }
}
