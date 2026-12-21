<?php

declare(strict_types=1);

use WilyCode\Mapper\Attribute\Map;
use WilyCode\Mapper\Mapper;

require __DIR__ . '/../vendor/autoload.php';

#[Map]
final readonly class User
{
    public function __construct(
        public int $id,
        public string $firstName,
        public string $lastName,
        public string $email,
        public bool $isActive,
    ) {
    }
}

$row = [
    'id' => '42',
    'first_name' => 'Ada',
    'last_name' => 'Nowak',
    'email' => 'ada@example.org',
    'is_active' => '1',
];

$mapper = new Mapper();
$user = $mapper->map($row, User::class);
$users = $mapper->mapMany([$row], User::class);

echo $user->firstName, ' ', $user->lastName, ' #', $user->id, PHP_EOL;
