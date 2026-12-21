<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests;

use PHPUnit\Framework\TestCase;
use WilyCode\Mapper\Mapper;
use WilyCode\Mapper\Tests\Fixture\Role;
use WilyCode\Mapper\Tests\Fixture\Team;
use WilyCode\Mapper\Tests\Fixture\User;

final class CollectionMappingTest extends TestCase
{
    private const ROW = ['id' => 1, 'first_name' => 'Ada'];

    public function testMany(): void
    {
        $rows = new \ArrayIterator([5 => self::ROW, 9 => (object) ['id' => 1, 'firstName' => 'Ada']]);
        $mapper = new Mapper();
        self::assertSame([], $mapper->mapMany([], User::class));
        self::assertEquals([new User(1, 'Ada'), new User(1, 'Ada')], $mapper->mapMany($rows, User::class));
    }

    public function testCollectionAndEnum(): void
    {
        $lead = new User(1, 'Ada');
        $team = new Mapper()->map([
            'team_lead' => $lead,
            'users' => [self::ROW, $lead],
            'role' => 'admin',
        ], Team::class);
        self::assertSame($lead, $team->teamLead);
        self::assertEquals([$lead, $lead], $team->users);
        self::assertSame(Role::Admin, $team->role);
    }

    public function testGeneratorPreservesOrderAndReindexesRows(): void
    {
        $rows = (static function (): \Generator {
            yield 'a' => self::ROW;
            yield 'b' => ['id' => 2, 'first_name' => 'Eva'];
        })();
        $users = new Mapper()->mapMany($rows, User::class);
        self::assertEquals([new User(1, 'Ada'), new User(2, 'Eva')], $users);
    }

    public function testNestedGenerator(): void
    {
        $rows = (static function (): \Generator {
            yield self::ROW;
        })();
        $team = new Mapper()->map(['team_lead' => self::ROW, 'users' => $rows], Team::class);
        self::assertEquals([$team->teamLead], $team->users);
    }

    public function testSharedSourceAcrossSiblingsIsNotACycle(): void
    {
        $item = (object) ['id' => 1, 'firstName' => 'Ada'];
        $team = new Mapper()->map(['team_lead' => $item, 'users' => [$item, $item]], Team::class);
        self::assertEquals([$team->teamLead, $team->teamLead], $team->users);
    }
}
