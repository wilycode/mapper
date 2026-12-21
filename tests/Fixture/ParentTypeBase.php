<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests\Fixture;

readonly class ParentTypeBase
{
    public function __construct(public string $name = '')
    {
    }
}
