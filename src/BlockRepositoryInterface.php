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

use Tobento\Service\Repository\RepositoryInterface;

/**
 * BlockRepositoryInterface
 */
interface BlockRepositoryInterface extends RepositoryInterface
{
    /**
     * Create entity from array.
     *
     * @param array $entity
     * @return BlockEntityInterface
     */
    public function createEntity(array $entity): BlockEntityInterface;
    
    /**
     * Returns the blocks of the given resource, including the shared blocks (empty resource id),
     * e.g. $repository->findAllByResource($resource)->withoutPending().
     *
     * @param ResourceInterface $resource
     * @return BlockEntitiesInterface
     */
    public function findAllByResource(ResourceInterface $resource): BlockEntitiesInterface;
}