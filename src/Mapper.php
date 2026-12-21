<?php

declare(strict_types=1);

namespace WilyCode\Mapper;

use BackedEnum;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use Throwable;
use WilyCode\Mapper\Attribute\Map;
use WilyCode\Mapper\Attribute\MapCollection;
use WilyCode\Mapper\Attribute\MapFrom;

final class Mapper
{
    private array $plans = [];

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    public function map(array|object $source, string $class): object
    {
        return $this->build($source, $class, $class, [], 0);
    }

    /**
     * @template T of object
     * @param iterable<array|object> $sources
     * @param class-string<T> $class
     * @return list<T>
     */
    public function mapMany(iterable $sources, string $class): array
    {
        return $this->collection($sources, $class, $class, [], 0);
    }

    private function collection(iterable $rows, string $class, string $path, array $stack, int $depth): array
    {
        $items = [];
        foreach ($rows as $row) {
            $items[] = $this->build($row, $class, $path . '[' . count($items) . ']', $stack, $depth);
        }

        return $items;
    }

    private function build(mixed $source, string $class, string $path, array $stack, int $depth): object
    {
        if ($source instanceof $class) {
            return $source;
        }
        if (!is_array($source) && !is_object($source)) {
            throw new MappingException("$path requires an array or object.");
        }
        if ($depth >= 64) {
            throw new MappingException("$path exceeds maximum nesting.");
        }
        if (is_object($source)) {
            $id = spl_object_id($source) . ':' . $class;
            if (isset($stack[$id])) {
                throw new MappingException("$path contains a cycle.");
            }
            $stack[$id] = $source;
        }

        $args = [];
        $location = $path;
        try {
            [$naming, $fields] = $this->plans[$class] ??= $this->plan($class);
            foreach ($fields as [$name, $from, $type, $optional, $collection]) {
                $key = $from ?? (is_array($source) ? $naming->key($name) : $name);
                $location = "$path.$key";
                [$found, $value] = $this->read($source, $key);
                if (!$found) {
                    if ($optional) {
                        continue;
                    }
                    throw new MappingException("$location is missing.");
                }

                if ($value !== null && $collection !== null) {
                    if (!is_iterable($value)) {
                        throw new MappingException("$location requires an iterable.");
                    }
                    $value = $this->collection($value, $collection, $location, $stack, $depth + 1);
                } elseif ($value !== null && is_string($type)) {
                    $value = $this->build($value, $type, $location, $stack, $depth + 1);
                } elseif ($value !== null && $type instanceof ReflectionNamedType) {
                    $target = $type->getName();
                    if (!$type->isBuiltin() && !($value instanceof $target)) {
                        $value = is_a($target, BackedEnum::class, true)
                            ? $target::from($value)
                            : $this->build($value, $target, $location, $stack, $depth + 1);
                    } elseif ($target === 'int' && is_string($value)) {
                        $value = (string) (int) $value === $value ? (int) $value : $value;
                    } elseif ($target === 'bool' && in_array($value, [0, 1, '0', '1'], true)) {
                        $value = (bool) $value;
                    }
                }
                $args[$name] = $value;
            }

            $location = $path;
            return new $class(...$args);
        } catch (MappingException $error) {
            throw $error;
        } catch (Throwable $error) {
            throw new MappingException("$location could not be mapped. " . $error->getMessage(), 0, $error);
        }
    }

    private function plan(string $class): array
    {
        $dto = new ReflectionClass($class);
        $constructor = $dto->getConstructor();
        if (!$dto->isInstantiable() || !$constructor || $dto->isInternal()) {
            throw new MappingException("$class requires a public DTO constructor.");
        }

        $map = ($dto->getAttributes(Map::class)[0] ?? null)?->newInstance();
        $fields = [];
        foreach ($constructor->getParameters() as $parameter) {
            $name = $parameter->getName();
            if ($parameter->isVariadic() || $parameter->isPassedByReference()) {
                throw new MappingException("$class.$name requires a regular parameter.");
            }
            $property = $dto->hasProperty($name) ? $dto->getProperty($name) : null;
            $from = ($parameter->getAttributes(MapFrom::class)[0]
                ?? $property?->getAttributes(MapFrom::class)[0] ?? null)?->newInstance()?->path;
            $collection = ($parameter->getAttributes(MapCollection::class)[0]
                ?? $property?->getAttributes(MapCollection::class)[0] ?? null)?->newInstance()?->class;
            $type = $parameter->getType();
            if ($type instanceof ReflectionNamedType && in_array($type->getName(), ['self', 'parent'], true)) {
                // PHP 8.4 reports these pseudo-types literally; PHP 8.5 resolves them itself.
                $declaringClass = $constructor->getDeclaringClass();
                $typeName = $type->getName();
                $type = match ($typeName) {
                    'self' => $declaringClass->getName(),
                    'parent' => $declaringClass->getParentClass()->getName(),
                };
            }
            $fields[] = [$name, $from, $type, $parameter->isDefaultValueAvailable(), $collection];
        }

        return [$map?->naming ?? NamingConvention::SnakeCase, $fields];
    }

    private function read(mixed $value, string $path): array
    {
        foreach (explode('.', $path) as $key) {
            if (is_array($value) && array_key_exists($key, $value)) {
                $value = $value[$key];
                continue;
            }
            if (!is_object($value) || $key === '') {
                return [false, null];
            }
            if (array_key_exists($key, get_object_vars($value))) {
                $value = $value->$key;
                continue;
            }
            $methods = ['get' . ucfirst($key), 'is' . ucfirst($key)];
            if (preg_match('/^(is|has|get)[A-Z]/', $key)) {
                $methods[] = $key;
            }
            foreach ($methods as $method) {
                if (!method_exists($value, $method) || str_starts_with($method, '__')) {
                    continue;
                }
                $getter = new ReflectionMethod($value, $method);
                if ($getter->isPublic() && !$getter->isStatic() && !$getter->getNumberOfRequiredParameters()) {
                    $value = $value->$method();
                    continue 2;
                }
            }

            return [false, null];
        }

        return [true, $value];
    }
}
