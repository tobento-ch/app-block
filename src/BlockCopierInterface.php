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

/**
 * Copies stored blocks into new pending blocks, e.g. when copying a record or approving a revision.
 */
interface BlockCopierInterface
{
    /**
     * Copies the given blocks into new pending blocks and returns the copies.
     *
     * @param EditorInterface $editor The editor storing the copies.
     * @param iterable<array<array-key, mixed>|BlockEntityInterface> $blocks The blocks to copy.
     * @param array<string, mixed> $attributes Attributes replacing the ones of each copy, e.g. ['resource_id' => 'tmp:123'].
     * @return BlockEntitiesInterface
     */
    public function copy(EditorInterface $editor, iterable $blocks, array $attributes = []): BlockEntitiesInterface;
}