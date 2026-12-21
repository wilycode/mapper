# Contributing

Contributions and bug reports are welcome. For changes to the mapper, include
tests that cover the affected behavior and keep the public API compatible where
possible.

## Development setup

Requirements: PHP 8.4 or newer and Composer.

```sh
composer install
composer validate --strict
composer test
```

Run one test file with:

```sh
vendor/bin/phpunit tests/CollectionMappingTest.php
```

Keep changes focused, follow the existing code style, and describe behavior
changes in the pull request.
