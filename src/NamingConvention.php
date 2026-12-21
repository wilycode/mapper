<?php

declare(strict_types=1);

namespace WilyCode\Mapper;

enum NamingConvention
{
    case SnakeCase;
    case CamelCase;

    public function key(string $name): string
    {
        if ($this === self::CamelCase) {
            return lcfirst($name);
        }

        return strtolower(preg_replace('/(?<=[a-z0-9])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/', '_', $name));
    }
}
