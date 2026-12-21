<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests\Fixture;

final readonly class ParentTypeChild extends ParentTypeBase
{
    public ParentTypeBase $parent;

    public function __construct(parent $parent)
    {
        $this->parent = $parent;
    }
}
