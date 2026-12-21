# WilyCode Mapper

**A collection of reusable PHP classes for mapping arrays, database rows, and
objects into typed DTOs.** Supports constructor-based hydration, nested DTOs and
collections, naming conventions, and attributes for explicit source paths.

**PHP 8.4–8.x** · **No runtime dependencies** · [MIT](LICENSE)

Install the Composer package and use the mapper classes your application needs.
PSR-4 autoloading loads each class on demand.

> ### WilyCode PHP Ecosystem
>
> Part of the **[WilyCode PHP Ecosystem](https://github.com/wilycode/wilycode)** —
> independent, reusable PHP components, each with its own repository, versions,
> and Composer package.
>
> **[Explore all WilyCode packages →](https://github.com/wilycode/wilycode)**

[Installation](#installation) · [Naming](#naming-and-source-objects) ·
[Collections](#nested-dtos-and-collections) · [Conversions](#conversion-rules) ·
[Errors](#diagnosing-errors) · [Tests](#running-tests)

## Quick start

```php
use WilyCode\Mapper\Mapper;

final readonly class User
{
    public function __construct(
        public int $id,
        public string $firstName,
        public bool $isActive = true,
    ) {
    }
}

$mapper = new Mapper();
$row = ['id' => '42', 'first_name' => 'Ada', 'is_active' => '0'];

$user = $mapper->map($row, User::class);

$user->id;        // 42
$user->firstName; // 'Ada'
$user->isActive;  // false
```

The default array convention turns `firstName` into `first_name`. No
attributes are required. Reuse the same mapper across calls to reuse the
constructor metadata it caches for each class.

## Installation

After the package is published on Packagist, install it with Composer:

```sh
composer require wilycode/mapper
```

Then load Composer's autoloader in your application:

```php
require __DIR__ . '/vendor/autoload.php';
```

For development from a source checkout, install the development dependencies
and run the examples in the package directory:

```sh
composer install
php examples/user.php
php examples/team.php
```

| Runnable example | Expected output |
| --- | --- |
| [Single row and list](examples/user.php) | `Ada Nowak #42` |
| [Nested team](examples/team.php) | `Ada leads 2 members.` |

## Naming and source objects

| Source | Parameter | Lookup |
| --- | --- | --- |
| Array with default naming or `#[Map]` | `$firstName` | `first_name` |
| Array with `#[Map(NamingConvention::CamelCase)]` | `$firstName` | `firstName` |
| Object | `$firstName` | Public property `firstName`, then `getFirstName()` or `isFirstName()` |
| Array or object with `#[MapFrom('profile.name')]` | `$firstName` | Literal path `profile` → `name` |

For an API that returns camelCase keys, set the convention once and override
only the fields with a different source path.

```php
use WilyCode\Mapper\Attribute\Map;
use WilyCode\Mapper\Attribute\MapFrom;
use WilyCode\Mapper\NamingConvention;

#[Map(NamingConvention::CamelCase)]
final readonly class Profile
{
    public function __construct(
        public string $firstName,
        #[MapFrom('contact.address')] public string $email,
    ) {
    }
}

$profile = $mapper->map([
    'firstName' => 'Ada',
    'contact' => ['address' => 'ada@example.org'],
], Profile::class);
```

An explicit path takes precedence, even if a conventional key is also present.
Each segment may cross an array or an object. A dot separates path segments.
Parameter attributes take precedence over attributes on a matching property.

Object lookup uses the original parameter name. Public properties win even
when their value is null. A getter must be public, non-static and callable
without arguments. For names such as `isActive` and `hasAccess`, the mapper
also tries the matching method directly. Use side-effect-free getters.

An explicit path can follow getters through nested objects. For example,
`user.firstName` reads `getUser()->getFirstName()` and maps that value to
`OrderDto::$userFirstName`:

```php
use WilyCode\Mapper\Attribute\MapFrom;

final readonly class OrderDto
{
    public function __construct(
        #[MapFrom('user.firstName')] public string $userFirstName,
    ) {
    }
}

$order = new class {
    public function getUser(): object
    {
        return new class {
            public function getFirstName(): string
            {
                return 'Ada';
            }
        };
    }
};

$orderDto = $mapper->map($order, OrderDto::class);
$orderDto->userFirstName; // 'Ada'
```

## Nested DTOs and collections

Use `mapMany()` for an iterable of rows. The result is a list in iteration
order, indexed from zero. Generators are consumed and the entire result is
held in memory.

```php
$users = $mapper->mapMany([$row, ['id' => 43, 'first_name' => 'Jan']], User::class);

$users[1]->isActive; // true, from the constructor default
```

A single nested DTO gets its type from the constructor. For a list, specify
the element class with `MapCollection`.

```php
use WilyCode\Mapper\Attribute\MapCollection;

final readonly class Team
{
    /** @param list<User> $members */
    public function __construct(
        public User $lead,
        #[MapCollection(User::class)] public array $members,
    ) {
    }
}

$team = $mapper->map(['lead' => $row, 'members' => [$row]], Team::class);
$team->members[0]->firstName; // 'Ada'
```

## Conversion rules

| Constructor type or input | Behavior |
| --- | --- |
| `int` | Accepts integers and canonical decimal strings in range. Rejects `'001'`, `'1.2'` and overflowing values. |
| `bool` | Accepts booleans, `0`, `1`, `'0'` and `'1'`. Strings such as `'false'` fail. |
| Backed enum | Calls `from()` on the enum for a backing value. |
| DTO | Maps recursively. An existing instance passes through unchanged. |
| Nullable single class (`?Address` or `Address|null`) | Maps a non-null array or object recursively to `Address`; passes `null` through. |
| Multi-member union or intersection | Passes the value to the constructor; PHP applies its normal type rules. The mapper does not choose a union branch. |
| Missing key | Uses the constructor default if present. A required `?string $email` still needs a key. |
| Explicit `null` | Passes null to the constructor. The parameter must accept null. |
| Extra input | Ignored. Only constructor arguments are populated. |

Choose the target class in application code. Use a public constructor without
variadic or by-reference parameters. Pass dates as constructed objects.
Mapping rejects object cycles and allows up to 64 DTO levels including the root.

## Diagnosing errors

```php
use WilyCode\Mapper\MappingException;

try {
    $mapper->mapMany([$row, ['id' => 43]], User::class);
} catch (MappingException $error) {
    echo $error->getMessage(); // User[1].first_name is missing.
}
```

The index identifies the second row in iteration order. A nested missing
field can produce a path such as `Team.members[1].first_name`. For failures
inside a getter, constructor or enum conversion, inspect `$error->getPrevious()`.
A constructor type error may identify the parameter in the underlying message.

## Running tests

Run the full suite or select one topic with PHPUnit.

```sh
composer test
vendor/bin/phpunit tests/CollectionMappingTest.php
vendor/bin/phpunit --filter testRequiredNullableParameter
```

The [test suite](tests/) groups cases by behavior. Shared DTOs and enums
live in [tests/Fixture](tests/Fixture/). The [CI workflow](.github/workflows/tests.yml)
runs on PHP 8.4 and 8.5.
