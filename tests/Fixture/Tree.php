<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests\Fixture;

final readonly class Tree
{
    public function __construct(public ?self $next = null)
    {
    }
}
