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

namespace Tobento\App\Block;

use Countable;
use IteratorAggregate;
use Traversable;

/**
 * The block entities, e.g. the blocks of a resource.
 *
 * @extends IteratorAggregate<int, BlockEntityInterface>
 */
interface BlockEntitiesInterface extends IteratorAggregate, Countable
{
    /**
     * Returns a new instance with the blocks the callback returns true for.
     *
     * @param callable(BlockEntityInterface): bool $callback
     * @return static
     */
    public function filter(callable $callback): static;

    /**
     * Returns a new instance without the pending blocks, as they are not saved yet or removed,
     * e.g. blocks added in a form not saved. Blocks without a status are kept.
     *
     * @return static
     */
    public function withoutPending(): static;

    /**
     * Returns a new instance with the blocks whose position starts with the specified position,
     * e.g. 'resource' for the blocks of the positions 'resource' and 'resource.header'.
     *
     * @param string $position
     * @return static
     */
    public function position(string $position): static;

    /**
     * Returns a new instance with the blocks sorted by the callback,
     * e.g. $blocks->sort(fn (BlockEntityInterface $a, BlockEntityInterface $b): int => $a->sortorder() <=> $b->sortorder()).
     *
     * @param callable(BlockEntityInterface, BlockEntityInterface): int $callback
     * @return static
     */
    public function sort(callable $callback): static;

    /**
     * Returns the mapped blocks, e.g. $blocks->map(fn (BlockEntityInterface $block): int => $block->id()).
     *
     * @template T
     * @param callable(BlockEntityInterface): T $callback
     * @return array<int, T>
     */
    public function map(callable $callback): array;

    /**
     * Returns the first block or null if none.
     *
     * @return null|BlockEntityInterface
     */
    public function first(): null|BlockEntityInterface;

    /**
     * Returns all blocks.
     *
     * @return array<int, BlockEntityInterface>
     */
    public function all(): array;

    /**
     * Returns the number of blocks.
     *
     * @return int
     */
    public function count(): int;

    /**
     * Returns the iterator.
     *
     * @return Traversable<int, BlockEntityInterface>
     */
    public function getIterator(): Traversable;
}