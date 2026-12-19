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

namespace Tobento\App\Block\Test\Feature\App;

use Tobento\App\Block\Crud\Field\BlockResourceEditor;
use Tobento\App\Crud\Action\ActionInterface;
use Tobento\App\Crud\Entity\EntityInterface;
use Tobento\App\Crud\Field;
use Tobento\App\Crud\Field\FieldInterface;
use Tobento\App\Crud\Field\FieldsInterface;

class ArticleCustomResourceIdController extends ArticleController
{
    public const RESOURCE_NAME = 'custom-articles';
    
    /**
     * Returns the configured fields.
     *
     * @param ActionInterface $action
     * @return iterable<FieldInterface>|FieldsInterface
     */
    protected function configureFields(ActionInterface $action): iterable|FieldsInterface
    {
        return [
            new Field\PrimaryId('id'),
            new Field\Text('title')->validate('htmlclean'),
            new Field\Slug('slug')->fromField('title'),
            new BlockResourceEditor('resource_blocks')
                ->editable(true)
                ->blockPositions('resource')
                ->resourceId(fn (EntityInterface $entity): string => sprintf('article:%s', $entity->id()))
                ->resourceGroup('main'),
        ];
    }
}