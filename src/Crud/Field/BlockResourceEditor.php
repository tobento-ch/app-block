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

use Closure;
use JsonException;
use Throwable;
use Tobento\App\Block\BlockCopierInterface;
use Tobento\App\Block\BlockEntityInterface;
use Tobento\App\Block\EditorInterface;
use Tobento\App\Block\EditorsInterface;
use Tobento\App\Block\Resource;
use Tobento\App\Crud\Action\ActionInterface;
use Tobento\App\Crud\Entity\EntityInterface;
use Tobento\App\Crud\Field\AbstractField;
use Tobento\App\Crud\Field\ExportableFieldInterface;
use Tobento\App\Crud\Field\ImportableFieldInterface;
use Tobento\App\Crud\Input\InputInterface;
use Tobento\Service\View\ViewInterface;

/**
 * BlockResourceEditor
 */
class BlockResourceEditor extends AbstractField implements ExportableFieldInterface, ImportableFieldInterface
{
    use \Tobento\App\Logging\LoggerTrait;
    use CreatesUneditableBlocks;
    
    /**
     * @var string
     */
    protected string $editorName = 'default';

    /**
     * @var array<array-key, string>
     */
    protected array $blockPositions = ['resource'];
    
    /**
     * @var bool|string|Closure
     */
    protected bool|string|Closure $positionTitle = true;
    
    /**
     * @var string|callable
     */
    protected $resourceId = '';
    
    /**
     * @var string
     */
    protected string $resourceGroup = '';
    
    /**
     * Create a new BlockEditor.
     *
     * @param string $name
     * @param null|string $label
     */
    final public function __construct(
        string $name,
        null|string $label = null,
    ) {
        $this->name = $name;
        $this->label = $label;
        $this->process('create', [$this, 'processCreate']);
        $this->process('edit', [$this, 'processEdit']);
        $this->process('show', [$this, 'processShowBlocks']);
        $this->process('copy', [$this, 'processCopy']);
        $this->process('store|update', [$this, 'processSave']);
        $this->process('stored', [$this, 'processStored']);
        $this->process('delete', [$this, 'processDelete']);
        $this->storable(false);
        $this->editable(false);
        $this->configure();
    }
    
    /**
     * Sets the editor.
     *
     * @param string $name
     * @return static $this
     */
    public function editor(string $name): static
    {
        $this->editorName = $name;
        return $this;
    }
    
    /**
     * Returns the editor name.
     *
     * @return string
     */
    public function getEditorName(): string
    {
        return $this->editorName;
    }
    
    /**
     * Sets the resource id.
     *
     * @param string|callable $id
     * @return static $this
     */
    public function resourceId(string|callable $id): static
    {
        $this->resourceId = $id;
        return $this;
    }
    
    /**
     * Returns the resource id.
     *
     * @return string|callable
     */
    public function getResourceId(): string|callable
    {
        return $this->resourceId;
    }
    
    /**
     * Sets the resource id.
     *
     * @param string $group
     * @return static $this
     */
    public function resourceGroup(string $group): static
    {
        $this->resourceGroup = $group;
        return $this;
    }
    
    /**
     * Returns the resource group.
     *
     * @return string
     */
    public function getResourceGroup(): string
    {
        return $this->resourceGroup;
    }
    
    /**
     * Sets the block position(s).
     *
     * @param string ...$position
     * @return static $this
     */
    public function blockPositions(string ...$position): static
    {
        $this->blockPositions = $position;
        return $this;
    }
    
    /**
     * Returns the block positions.
     *
     * @return array<array-key, string>
     */
    public function getBlockPositions(): array
    {
        return $this->blockPositions;
    }
    
    /**
     * Sets the block position title.
     *
     * @param bool|string|Closure $title
     * @return static $this
     */
    public function positionTitle(bool|string|Closure $title): static
    {
        $this->positionTitle = $title;
        return $this;
    }
    
    /**
     * Returns the position title.
     *
     * @param string $position
     * @return null|string
     */
    public function getPositionTitle(string $position): null|string
    {
        return match (true) {
            $this->positionTitle === true => $position,
            $this->positionTitle === false => null,
            is_string($this->positionTitle) => $this->positionTitle,
            is_callable($this->positionTitle) => ($this->positionTitle)($position),
            default => null,
        };
    }

    /**
     * Processes the create action.
     *
     * @param ActionInterface $action
     * @param BlockResourceEditor $field
     * @param ViewInterface $view
     * @return void
     * @psalm-suppress UndefinedInterfaceMethod
     */
    public function processCreate(
        ActionInterface $action,
        BlockResourceEditor $field,
        ViewInterface $view,
        EditorsInterface $editors,
    ): void {
        $editor = $editors->get($field->getEditorName());
        $attributes = $field->getAttributes();
        
        // The view renders the editor with the resource id of the field,
        // so blocks added in the form get a temporary id, moved to the stored entity on storing.
        // Also used by the copy action restoring the blocks after a validation error,
        // so blocks added in the copy form do not get the original's resource id:
        $field->resourceId(sprintf('tmp:%s', time()));
        
        // Restore the blocks from the input, after a validation error e.g.:
        $blocks = $this->findInputBlocks($action, $field, $editor);
        
        // Blocks by position:
        $blocksByPosition = [];
        
        foreach($blocks as $entity) {
            $blocksByPosition[$entity->position()][] = $entity;
        }
        
        $field->html($view->render(
            view: 'block/crud/field/block-resource',
            data: [
                'field' => $field,
                'entity' => $field->entity(),
                'actionName' => $action->name(),
                'attributes' => $attributes,
                'editor' => $editors->get($field->getEditorName()),
                'blocksByPosition' => $blocksByPosition,
                'positions' => $field->getBlockPositions(),
            ],
        ));
    }
    
    /**
     * Processes the edit action.
     *
     * @param ActionInterface $action
     * @param BlockResourceEditor $field
     * @param ViewInterface $view
     * @return void
     * @psalm-suppress UndefinedInterfaceMethod
     */
    public function processEdit(
        ActionInterface $action,
        BlockResourceEditor $field,
        ViewInterface $view,
        EditorsInterface $editors,
    ): void {
        $editor = $editors->get($field->getEditorName());
        $attributes = $field->getAttributes();
        $resourceId = $this->resolveResourceId($action, $field);
        
        // The view renders the editor with the resource id of the field:
        $field->resourceId($resourceId);
        
        if ($action->getInput()->has($field->name())) {
            // Restore the blocks from the input, after a validation error e.g.:
            $blocks = $this->findInputBlocks($action, $field, $editor);
        } else {
            // Without pending blocks, as they are not saved yet or removed:
            $blocks = $editor->getBlockRepository()
                ->findAllByResource(new Resource(id: $resourceId, group: $field->getResourceGroup()))
                ->withoutPending()
                ->all();
        }
        
        // Blocks by position:
        $blocksByPosition = [];
        
        foreach($blocks as $entity) {
            $blocksByPosition[$entity->position()][] = $entity;
        }
        
        $field->html($view->render(
            view: 'block/crud/field/block-resource',
            data: [
                'field' => $field,
                'entity' => $field->entity(),
                'actionName' => $action->name(),
                'attributes' => $attributes,
                'editor' => $editors->get($field->getEditorName()),
                'blocksByPosition' => $blocksByPosition,
                'positions' => $field->getBlockPositions(),
            ],
        ));
    }
    
    /**
     * Processes the copy action.
     *
     * @param ActionInterface $action
     * @param BlockResourceEditor $field
     * @param ViewInterface $view
     * @param EditorsInterface $editors
     * @param BlockCopierInterface $copier
     * @return void
     * @psalm-suppress UndefinedInterfaceMethod
     */
    public function processCopy(
        ActionInterface $action,
        BlockResourceEditor $field,
        ViewInterface $view,
        EditorsInterface $editors,
        BlockCopierInterface $copier,
    ): void {
        
        if (!empty($action->getInput()->get($field->name(), []))) {
            $this->processCreate(
                action: $action,
                field: $field,
                view: $view,
                editors: $editors,
            );
            return;
        }
        
        $editor = $editors->get($field->getEditorName());
        $attributes = $field->getAttributes();
        
        // The entity's own resource positioned blocks, without the shared and pending blocks:
        $resourceId = $this->resolveResourceId($action, $field);
        
        $originalBlocks = $editor->getBlockRepository()
            ->findAllByResource(new Resource(id: $resourceId, group: $field->getResourceGroup()))
            ->withoutPending()
            ->position('resource')
            ->filter(fn (BlockEntityInterface $block): bool => $block->resourceId() === $resourceId);
        
        // Copy them into new pending blocks with a temporary resource id,
        // moved to the stored entity on storing:
        $tmpResourceId = sprintf('tmp:%s', time());
        
        $blocks = $copier->copy(
            editor: $editor,
            blocks: $originalBlocks,
            attributes: ['resource_id' => $tmpResourceId],
        )->all();
        
        // The view renders the editor with the resource id of the field,
        // so blocks added in the copy form get the temporary id too:
        $field->resourceId($tmpResourceId);

        // Sort blocks for UI
        usort($blocks, fn($a, $b) => $a->sortorder() <=> $b->sortorder());

        // Group blocks by position (same as processCreateEdit)
        $blocksByPosition = [];
        foreach ($blocks as $entity) {
            $blocksByPosition[$entity->position()][] = $entity;
        }

        // Render editor
        $field->html($view->render(
            view: 'block/crud/field/block-resource',
            data: [
                'field' => $field,
                'entity' => $field->entity(),
                'actionName' => $action->name(),
                'attributes' => $attributes,
                'editor' => $editor,
                'blocksByPosition' => $blocksByPosition,
                'positions' => $field->getBlockPositions(),
            ],
        ));
    }
    
    /**
     * Processes the show action, rendering the blocks of the entity read-only.
     *
     * @param ActionInterface $action
     * @param BlockResourceEditor $field
     * @param ViewInterface $view
     * @param EditorsInterface $editors
     * @return void
     */
    public function processShowBlocks(
        ActionInterface $action,
        BlockResourceEditor $field,
        ViewInterface $view,
        EditorsInterface $editors,
    ): void {
        $editor = $editors->get($field->getEditorName());
        $resourceId = $this->resolveResourceId($action, $field);
        
        // Without pending blocks, as they are not saved yet or removed:
        $blocks = $editor->getBlockRepository()
            ->findAllByResource(new Resource(id: $resourceId, group: $field->getResourceGroup()))
            ->withoutPending();
        
        $blocksByPosition = [];
        
        foreach ($field->getBlockPositions() as $position) {
            $blocksByPosition[$position] = $this->createUneditableBlocks(
                $editor,
                $blocks->filter(fn (BlockEntityInterface $block): bool => $block->position() === $position),
            );
        }
        
        $field->html($view->render(
            view: 'block/crud/field/show/block-resource',
            data: [
                'field' => $field,
                'positions' => $field->getBlockPositions(),
                'blocksByPosition' => $blocksByPosition,
            ],
        ));
    }
    
    /**
     * Processes the save action.
     *
     * @param ActionInterface $action
     * @param BlockResourceEditor $field
     * @param InputInterface $input
     * @param EditorsInterface $editors
     * @return void
     */
    public function processSave(
        ActionInterface $action,
        BlockResourceEditor $field,
        InputInterface $input,
        EditorsInterface $editors,
    ): void {
        $editor = $editors->get($field->getEditorName());
        $hasInput = $input->has($field->name());
        $inputBlocks = [];
        
        // On update, the input blocks belong to the entity, e.g. copied blocks with a temporary resource id:
        $attributes = ['status' => 'active'];
        $resourceId = null;
        
        if (!empty($field->entity()->id())) {
            $resourceId = $this->resolveResourceId($action, $field);
            $attributes['resource_id'] = $resourceId;
        }
                
        foreach($input->get($field->name(), []) as $blocks) {
            if (!is_string($blocks)) {
                continue;
            }
            
            try {
                $blocks = json_decode($blocks, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                $blocks = null;
            }
            
            if (is_array($blocks)) {
                $inputBlocks = array_merge($inputBlocks, $blocks);
            }
        }
        
        $updatedBlocks = [];
        
        // We set the block active and use the updated block to create the block from as it is validated.
        foreach($inputBlocks as $inputBlock) {
            $blockId = $inputBlock['id'] ?? null;
            
            if (!is_numeric($blockId)) {
                continue;
            }
            
            try {
                $updatedBlock = $editor->getBlockRepository()->updateById(
                    id: (string)$blockId,
                    attributes: $attributes,
                );
                
                // only store resource positioned blocks:
                if (str_starts_with($updatedBlock->position(), 'resource')) {
                    $updatedBlocks[] = $updatedBlock->toArray();
                }
            } catch (Throwable $e) {
                //
            }
        }
        
        // Set the entity's resource positioned blocks no longer in the input pending, so they get purged,
        // e.g. blocks removed in the form or the old blocks of an entity getting copied blocks:
        if ($hasInput && is_string($resourceId)) {
            $inputIds = array_column($updatedBlocks, 'id');
            
            $removedBlocks = $editor->getBlockRepository()
                ->findAllByResource(new Resource(id: $resourceId, group: $field->getResourceGroup()))
                ->withoutPending()
                ->position('resource')
                ->filter(fn (BlockEntityInterface $block): bool =>
                    $block->resourceId() === $resourceId
                    && !in_array($block->id(), $inputIds)
                );
            
            foreach ($removedBlocks as $block) {
                try {
                    $editor->getBlockRepository()->updateById(id: (string)$block->id(), attributes: [
                        'status' => 'pending',
                    ]);
                } catch (Throwable $e) {
                    //
                }
            }
        }
        
        $input->set($field->name(), $updatedBlocks);
    }
    
    /**
     * Processes the stored action.
     *
     * @param ActionInterface $action
     * @param BlockResourceEditor $field
     * @param EditorsInterface $editors
     * @return void
     */
    public function processStored(
        ActionInterface $action,
        BlockResourceEditor $field,
        InputInterface $input,
        EditorsInterface $editors,
    ): void {
        $blocks = $input->get($field->name(), []);
        
        if (!is_array($blocks) || empty($blocks)) {
            return;
        }
        
        // The input blocks belong to the stored entity, whatever resource id they have,
        // e.g. the temporary id of created or copied blocks:
        $ids = [];
        
        foreach($blocks as $block) {
            if (is_array($block) && is_numeric($block['id'] ?? null)) {
                $ids[] = $block['id'];
            }
        }
        
        if (empty($ids)) {
            return;
        }
        
        $resourceId = $this->resolveResourceId($action, $field);
        $editor = $editors->get($field->getEditorName());
        
        try {
            $editor->getBlockRepository()->update(
                where: [
                    'id' => ['in' => $ids],
                    'resource_group' => $field->getResourceGroup(),
                ],
                attributes: [
                    'resource_id' => $resourceId,
                ]
            );
        } catch (\Throwable $e) {
            //
        }
    }
    
    /**
     * Processes the delete action.
     *
     * @param ActionInterface $action
     * @param BlockResourceEditor $field
     * @param InputInterface $input
     * @param EditorsInterface $editors
     * @return void
     */
    public function processDelete(
        ActionInterface $action,
        BlockResourceEditor $field,
        InputInterface $input,
        EditorsInterface $editors,
    ): void {
        $editor = $editors->get($field->getEditorName());
        $resourceId = $this->resolveResourceId($action, $field);
        
        // We set the block pending so it gets deleted by pruning.
        $editor->getBlockRepository()->update(
            where: [
                'resource_id' => $resourceId,
                'resource_group' => $field->getResourceGroup(),
            ],
            attributes: [
                'status' => 'pending',
            ]
        );
    }
    
    /**
     * Returns the blocks of the block ids in the input, e.g. to restore them after a validation error.
     *
     * @param ActionInterface $action
     * @param BlockResourceEditor $field
     * @param EditorInterface $editor
     * @return array<int, BlockEntityInterface>
     */
    protected function findInputBlocks(
        ActionInterface $action,
        BlockResourceEditor $field,
        EditorInterface $editor,
    ): array {
        $inputBlocks = [];

        foreach ($action->getInput()->get($field->name(), []) as $blocks) {
            if (!is_string($blocks)) {
                continue;
            }

            try {
                $decoded = json_decode($blocks, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                $decoded = null;
            }

            if (is_array($decoded)) {
                $inputBlocks = array_merge($inputBlocks, $decoded);
            }
        }

        $ids = [];

        foreach ($inputBlocks as $inputBlock) {
            if (isset($inputBlock['id']) && is_numeric($inputBlock['id'])) {
                $ids[] = (string) $inputBlock['id'];
            }
        }
        
        if (empty($ids)) {
            return [];
        }
        
        /** @var \Tobento\Service\Storage\ItemsInterface $items */
        $items = $editor->getBlockRepository()->findByIds(...$ids);
        return $items->all();
    }
    
    /**
     * Returns the value of the entity for an export file: the own resource positioned blocks of the entity
     * by position, e.g. ['resource' => [...]], not the shared and pending blocks.
     *
     * @param EntityInterface $entity
     * @param ActionInterface $action
     * @return mixed
     */
    public function exportValue(EntityInterface $entity, ActionInterface $action): mixed
    {
        // the resource id is resolved from the entity of the field:
        $field = clone $this;
        $field->setEntity($entity);
        $resourceId = $this->resolveResourceId($action, $field);
        
        $editor = $action->container()->get(EditorsInterface::class)->get($this->getEditorName());
        
        $blocks = $editor->getBlockRepository()
            ->findAllByResource(new Resource(id: $resourceId, group: $this->getResourceGroup()))
            ->withoutPending()
            ->filter(fn (BlockEntityInterface $block): bool =>
                $block->resourceId() === $resourceId
                && str_starts_with($block->position(), 'resource')
            );
        
        $value = [];
        
        foreach ($blocks as $block) {
            $value[$block->position()][] = $block->toArray();
        }
        
        return $value;
    }
    
    /**
     * Returns the input of the field for the imported blocks by position:
     * the new pending blocks created from the data with a temporary resource id,
     * moved to the entity by processSave() or processStored().
     *
     * @param mixed $value
     * @param ActionInterface $action
     * @return mixed
     */
    public function importInput(mixed $value, ActionInterface $action): mixed
    {
        $container = $action->container();
        $editor = $container->get(EditorsInterface::class)->get($this->getEditorName());
        $copier = $container->get(BlockCopierInterface::class);
        $tmpResourceId = sprintf('tmp:%s', time());
        $input = [];
        
        foreach ($this->decodeImportValue($value) as $position => $blocks) {
            // only the own resource positioned blocks, like processCopy():
            if (!is_string($position) || !str_starts_with($position, 'resource') || !is_array($blocks)) {
                continue;
            }
            
            // new blocks from the data, never the ids of the file, as they belong to the exporting app:
            $copies = $copier->copy(editor: $editor, blocks: $blocks, attributes: [
                'resource_id' => $tmpResourceId,
                'position' => $position,
            ]);
            
            $input[$position] = json_encode(array_map(
                static fn (BlockEntityInterface $block): array => $block->toArray(),
                $copies->all(),
            ));
        }
        
        return $input;
    }

    /**
     * Returns the decoded blocks of an imported value: an array from a json or ndjson file, a json string from a csv cell.
     *
     * @param mixed $value
     * @return array
     */
    protected function decodeImportValue(mixed $value): array
    {
        if (is_string($value)) {
            if (trim($value) === '') {
                return [];
            }
            
            try {
                $value = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                return [];
            }
        }
        
        return is_array($value) ? $value : [];
    }
    
    /**
     * Set if the attribute is translatable.
     *
     * @param bool $translatable
     * @return static $this
     */
    public function translatable(bool $translatable = true): static
    {
        throw new \InvalidArgumentException('Field does not support translations');
    }
    
    /**
     * Resolves the resource id.
     *
     * @param ActionInterface $action
     * @param BlockResourceEditor $field
     * @return string
     */
    protected function resolveResourceId(
        ActionInterface $action,
        BlockResourceEditor $field,
    ): string {
        // On create, the entity has no id yet, so a custom resource id is not called:
        if ($action->name() === 'create') {
            return sprintf('tmp:%s', time());
        }
        
        $resourceId = $field->getResourceId();
        
        if (is_callable($resourceId)) {
            $resourceId = call_user_func($resourceId, $field->entity(), $action);
        }
        
        if ($resourceId === '') {
            $resourceId = sprintf('%s:%s', $action->controller()->resourceName(), $field->entity()->id());
        }
        
        // Not set on the field, as the field may be used by several actions of a request,
        // e.g. approving a revision updates the original and deletes the revision:
        return is_string($resourceId) ? $resourceId : '';
    }
}