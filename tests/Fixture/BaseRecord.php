<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests\Fixture;

readonly class BaseRecord
{
    public function __construct(public int $recordId)
    {
    }
}
