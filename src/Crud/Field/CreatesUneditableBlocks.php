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

namespace Tobento\App\Block\Crud\Field;

use Tobento\App\Block\BlockEntityInterface;
use Tobento\App\Block\BlockInterface;
use Tobento\App\Block\EditorInterface;
use Tobento\Service\Repository\LocalesAware;

/**
 * Creates uneditable blocks to render read-only, e.g. on the show action, shared by the block editor fields.
 */
trait CreatesUneditableBlocks
{
    /**
     * Returns the uneditable blocks of the given entities, sorted by their sort order,
     * in the locale of the editor, the same as for blocks placed in positions.
     *
     * @param EditorInterface $editor
     * @param iterable<BlockEntityInterface> $entities
     * @return array<int, BlockInterface>
     */
    protected function createUneditableBlocks(EditorInterface $editor, iterable $entities): array
    {
        $locale = $editor->locale();
        $repository = $editor->getBlockRepository();
        
        if ($repository instanceof LocalesAware) {
            $locale = $repository->getLocale();
        }
        
        $sorted = [];
        
        foreach ($entities as $entity) {
            $entity->setLocale($locale);
            $entity->setLocaleFallbacks($editor->localeFallbacks());
            $entity->setEditable(false);
            $sorted[] = $entity;
        }
        
        usort($sorted, static fn (BlockEntityInterface $a, BlockEntityInterface $b): int => $a->sortorder() <=> $b->sortorder());
        
        return array_map(
            static fn (BlockEntityInterface $entity): BlockInterface => $editor->getBlockFactory()->createBlockFromEntity($entity),
            $sorted,
        );
    }
}