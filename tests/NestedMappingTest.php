<?php

declare(strict_types=1);

namespace WilyCode\Mapper\Tests;

use PHPUnit\Framework\TestCase;
use WilyCode\Mapper\Mapper;
use WilyCode\Mapper\Tests\Fixture\Tree;

final class NestedMappingTest extends TestCase
{
    public function testCycle(): void
    {
        $data = new \stdClass();
        $data->next = $data;
        $this->expectExceptionMessage('cycle');
        new Mapper()->map($data, Tree::class);
    }

    public function testArrayDepth(): void
    {
        $data = [];
        $data['next'] = &$data;
        $this->expectExceptionMessage('maximum nesting');
        new Mapper()->map($data, Tree::class);
    }

    public function testNestedSelf(): void
    {
        self::assertEquals(new Tree(new Tree()), new Mapper()->map(['next' => []], Tree::class));
    }

    public function testSeveralLevelsOfMixedSources(): void
    {
        $source = ['next' => (object) ['next' => ['next' => []]]];
        $tree = new Mapper()->map($source, Tree::class);
        self::assertEquals(new Tree(new Tree(new Tree(new Tree()))), $tree);
    }

    public function testExactly64LevelsAreAllowed(): void
    {
        $row = [];
        for ($i = 1; $i < 64; ++$i) {
            $row = ['next' => $row];
        }
        $tree = new Mapper()->map($row, Tree::class);
        $levels = 0;
        while ($tree !== null) {
            ++$levels;
            $tree = $tree->next;
        }
        self::assertSame(64, $levels);
    }
}
