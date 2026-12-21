<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests\Fixture;

use WilyCode\Mapper\Attribute\MapCollection;

final readonly class Team
{
    public function __construct(
        public User $teamLead,
        #[MapCollection(User::class)] public array $users,
        public Role $role = Role::Admin,
    ) {
    }
}
