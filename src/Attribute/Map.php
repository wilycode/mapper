<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Attribute;

use Attribute;
use WilyCode\Mapper\NamingConvention;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Map
{
    public function __construct(public NamingConvention $naming = NamingConvention::SnakeCase)
    {
    }
}
