<?php

/**
 * TOBENTO
 *
 * @copyright   Tobias Strub, TOBENTO
 * @license     MIT License, see LICENSE file distributed with this source code.
 * @author      Tobias Strub
 * @link        https://www.tobento.ch
 */

declare(strict_types=1);

namespace Tobento\App\Block\Test;

use PHPUnit\Framework\TestCase;
use Tobento\App\Block\BlockEntities;
use Tobento\App\Block\BlockEntitiesInterface;
use Tobento\App\Block\BlockEntity;
use Tobento\App\Block\BlockEntityInterface;

class BlockEntitiesTest extends TestCase
{
    public function testThatImplementsBlockEntitiesInterface()
    {
        $this->assertInstanceof(BlockEntitiesInterface::class, new BlockEntities());
    }

    public function testFilterMethod()
    {
        $blocks = new BlockEntities(
            new BlockEntity(['id' => 1, 'type' => 'text']),
            new BlockEntity(['id' => 2, 'type' => 'image']),
            new BlockEntity(['id' => 3, 'type' => 'text']),
        );

        $filtered = $blocks->filter(fn (BlockEntityInterface $block): bool => $block->type() === 'text');

        $this->assertFalse($blocks === $filtered);
        $this->assertSame([1, 3], $filtered->map(fn (BlockEntityInterface $block): int => $block->id()));
        $this->assertSame(3, $blocks->count());
    }

    public function testWithoutPendingMethodRemovesPendingBlocks()
    {
        $blocks = new BlockEntities(
            new BlockEntity(['id' => 1, 'status' => 'active']),
            new BlockEntity(['id' => 2, 'status' => 'pending']),
            new BlockEntity(['id' => 3, 'status' => 'active']),
        );

        $filtered = $blocks->withoutPending();

        $this->assertFalse($blocks === $filtered);
        $this->assertSame([1, 3], $filtered->map(fn (BlockEntityInterface $block): int => $block->id()));
    }

    public function testWithoutPendingMethodKeepsBlocksWithoutStatus()
    {
        $blocks = new BlockEntities(
            new BlockEntity(['id' => 1]),
            new BlockEntity(['id' => 2, 'status' => '']),
            new BlockEntity(['id' => 3, 'status' => 'pending']),
        );

        $this->assertSame([1, 2], $blocks->withoutPending()->map(fn (BlockEntityInterface $block): int => $block->id()));
    }

    public function testPositionMethodReturnsBlocksStartingWithPosition()
    {
        $blocks = new BlockEntities(
            new BlockEntity(['id' => 1, 'position' => 'resource']),
            new BlockEntity(['id' => 2, 'position' => 'resource.header']),
            new BlockEntity(['id' => 3, 'position' => 'footer']),
            new BlockEntity(['id' => 4]),
        );

        $filtered = $blocks->position('resource');

        $this->assertFalse($blocks === $filtered);
        $this->assertSame([1, 2], $filtered->map(fn (BlockEntityInterface $block): int => $block->id()));
        $this->assertSame([2], $blocks->position('resource.header')->map(fn (BlockEntityInterface $block): int => $block->id()));
    }

    public function testSortMethod()
    {
        $blocks = new BlockEntities(
            new BlockEntity(['id' => 1, 'sortorder' => 3]),
            new BlockEntity(['id' => 2, 'sortorder' => 1]),
            new BlockEntity(['id' => 3, 'sortorder' => 2]),
        );

        $sorted = $blocks->sort(
            fn (BlockEntityInterface $a, BlockEntityInterface $b): int => $a->sortorder() <=> $b->sortorder()
        );

        $this->assertFalse($blocks === $sorted);
        $this->assertSame([2, 3, 1], $sorted->map(fn (BlockEntityInterface $block): int => $block->id()));
        $this->assertSame([1, 2, 3], $blocks->map(fn (BlockEntityInterface $block): int => $block->id()));
    }

    public function testMapMethod()
    {
        $blocks = new BlockEntities(
            new BlockEntity(['id' => 1, 'type' => 'text']),
            new BlockEntity(['id' => 2, 'type' => 'image']),
        );

        $this->assertSame(['text', 'image'], $blocks->map(fn (BlockEntityInterface $block): string => $block->type()));
        $this->assertSame([], new BlockEntities()->map(fn (BlockEntityInterface $block): string => $block->type()));
    }

    public function testFirstMethod()
    {
        $block = new BlockEntity(['id' => 1]);

        $this->assertSame($block, new BlockEntities($block, new BlockEntity(['id' => 2]))->first());
    }

    public function testFirstMethodReturnsNullIfNone()
    {
        $this->assertNull(new BlockEntities()->first());
    }

    public function testAllMethod()
    {
        $blockA = new BlockEntity(['id' => 1]);
        $blockB = new BlockEntity(['id' => 2]);

        $this->assertSame([$blockA, $blockB], new BlockEntities($blockA, $blockB)->all());
        $this->assertSame([], new BlockEntities()->all());
    }

    public function testCountMethod()
    {
        $this->assertSame(2, new BlockEntities(new BlockEntity(), new BlockEntity())->count());
        $this->assertSame(0, new BlockEntities()->count());
    }

    public function testGetIteratorMethod()
    {
        $blockA = new BlockEntity(['id' => 1]);
        $blockB = new BlockEntity(['id' => 2]);
        $blocks = [];

        foreach (new BlockEntities($blockA, $blockB) as $block) {
            $blocks[] = $block;
        }

        $this->assertSame([$blockA, $blockB], $blocks);
    }
}