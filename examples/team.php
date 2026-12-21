<?php

declare(strict_types=1);

use WilyCode\Mapper\Attribute\MapCollection;
use WilyCode\Mapper\Attribute\MapFrom;
use WilyCode\Mapper\Mapper;

require __DIR__ . '/../vendor/autoload.php';

final readonly class Member
{
    public function __construct(public int $id, public string $firstName)
    {
    }
}

final readonly class Team
{
    /** @param list<Member> $members */
    public function __construct(
        #[MapFrom('owner.profile')] public Member $lead,
        #[MapCollection(Member::class)] public array $members,
    ) {
    }
}

$team = new Mapper()->map([
    'owner' => ['profile' => ['id' => 1, 'first_name' => 'Ada']],
    'members' => [
        ['id' => 2, 'first_name' => 'Jan'],
        ['id' => 3, 'first_name' => 'Ewa'],
    ],
], Team::class);

echo $team->lead->firstName, ' leads ', count($team->members), ' members.', PHP_EOL;
