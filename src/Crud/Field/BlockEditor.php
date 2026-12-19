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

use JsonException;
use Throwable;
use Tobento\App\Block\BlockCopierInterface;
use Tobento\App\Block\BlockEntityInterface;
use Tobento\App\Block\EditorInterface;
use Tobento\App\Block\EditorsInterface;
use Tobento\App\Crud\Action\ActionInterface;
use Tobento\App\Crud\Field\AbstractField;
use Tobento\App\Crud\Input\InputInterface;
use Tobento\Service\View\ViewInterface;

/**
 * BlockEditor
 */
class BlockEditor extends AbstractField
{
    use \Tobento\App\Logging\LoggerTrait;
    use CreatesUneditableBlocks;
    
    /**
     * @var string
     */
    protected string $editorName = 'default';
    
    /**
     * @var null|string
     */
    protected null|string $blocksOwner = null;    
    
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
        //$this->process('index', [$this, 'processIndexAction']);
        $this->process('create', [$this, 'processCreate']);
        $this->process('edit', [$this, 'processEdit']);
        $this->process('copy', [$this, 'processCopy']);
        $this->process('show', [$this, 'processShowBlocks']);
        $this->process('store|update', [$this, 'processSave']);
        $this->process('delete', [$this, 'processDelete']);
        $this->configure();
    }
    
    /**
     * Sets the editor name and optional owner.
     *
     * @param string $name
     * @param null|string $owner
     * @return static $this
     */
    public function editor(string $name, null|string $owner = null): static
    {
        $this->editorName = $name;
        $this->blocksOwner = $owner;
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
     * Returns the blocks owner.
     *
     * @return null|string
     */
    public function getBlocksOwner(): null|string
    {
        return $this->blocksOwner;
    }

    /**
     * Processes the create action.
     *
     * @param ActionInterface $action
     * @param BlockEditor $field
     * @param ViewInterface $view
     * @return void
     * @psalm-suppress UndefinedInterfaceMethod
     */
    public function processCreate(
        ActionInterface $action,
        BlockEditor $field,
        ViewInterface $view,
        EditorsInterface $editors,
    ): void {
        $editor = $editors->get($field->getEditorName());
        $attributes = $field->getAttributes();
        
        // Restore the blocks from the input, after a validation error e.g.:
        $blocks = $this->findInputBlocks($action, $field, $editor);
        
        usort($blocks, fn($a, $b) => $a->sortorder() <=> $b->sortorder());
        
        $field->html($view->render(
            view: 'block/crud/field/block-editor',
            data: [
                'field' => $field,
                'entity' => $field->entity(),
                'actionName' => $action->name(),
                'attributes' => $attributes,
                'editor' => $editors->get($field->getEditorName()),
                'owner' => $field->getBlocksOwner(),
                'blocks' => $blocks,
            ],
        ));
    }
    
    /**
     * Processes the edit action.
     *
     * @param ActionInterface $action
     * @param BlockEditor $field
     * @param ViewInterface $view
     * @return void
     * @psalm-suppress UndefinedInterfaceMethod
     */
    public function processEdit(
        ActionInterface $action,
        BlockEditor $field,
        ViewInterface $view,
        EditorsInterface $editors,
    ): void {
        $editor = $editors->get($field->getEditorName());
        $attributes = $field->getAttributes();
        
        if ($action->getInput()->has($field->name())) {
            // Restore the blocks from the input, after a validation error e.g.:
            $blocks = $this->findInputBlocks($action, $field, $editor);
        } else {
            $blocks = $field->entity()->get($field->name(), []);
            
            foreach($blocks as $index => $block) {
                $blocks[$index] = $editor->getBlockRepository()->createEntity($block);
            }
        }
        
        usort($blocks, fn($a, $b) => $a->sortorder() <=> $b->sortorder());
        
        $field->html($view->render(
            view: 'block/crud/field/block-editor',
            data: [
                'field' => $field,
                'entity' => $field->entity(),
                'actionName' => $action->name(),
                'attributes' => $attributes,
                'editor' => $editors->get($field->getEditorName()),
                'owner' => $field->getBlocksOwner(),
                'blocks' => $blocks,
            ],
        ));
    }
    
    /**
     * Processes the copy action.
     *
     * @param ActionInterface $action
     * @param BlockEditor $field
     * @param ViewInterface $view
     * @param EditorsInterface $editors
     * @param BlockCopierInterface $copier
     * @return void
     * @psalm-suppress UndefinedInterfaceMethod
     */
    public function processCopy(
        ActionInterface $action,
        BlockEditor $field,
        ViewInterface $view,
        EditorsInterface $editors,
        BlockCopierInterface $copier,
    ): void {
        $editor = $editors->get($field->getEditorName());
        $attributes = $field->getAttributes();
        
        // 1. Try restoring from hidden input (after validation error)
        if ($action->getInput()->has($field->name())) {
            $blocks = $this->findInputBlocks($action, $field, $editor);
        } else {
            // 2. First load copy original blocks into new pending blocks
            $originalBlocks = $field->entity()->get($field->name(), []);
            
            $blocks = $copier->copy(
                editor: $editor,
                blocks: is_array($originalBlocks) ? $originalBlocks : [],
            )->all();
        }

        // 3. Sort blocks for consistent UI
        usort($blocks, fn($a, $b) => $a->sortorder() <=> $b->sortorder());

        // 4. Render editor
        $field->html($view->render(
            view: 'block/crud/field/block-editor',
            data: [
                'field' => $field,
                'entity' => $field->entity(),
                'actionName' => $action->name(),
                'attributes' => $attributes,
                'editor' => $editor,
                'owner' => $field->getBlocksOwner(),
                'blocks' => $blocks,
            ],
        ));
    }
    
    /**
     * Processes the show action, rendering the stored blocks read-only.
     *
     * @param ActionInterface $action
     * @param BlockEditor $field
     * @param ViewInterface $view
     * @param EditorsInterface $editors
     * @return void
     */
    public function processShowBlocks(
        ActionInterface $action,
        BlockEditor $field,
        ViewInterface $view,
        EditorsInterface $editors,
    ): void {
        $editor = $editors->get($field->getEditorName());
        $storedBlocks = $field->entity()->get($field->name(), []);
        $entities = [];
        
        foreach (is_array($storedBlocks) ? $storedBlocks : [] as $block) {
            if (is_array($block)) {
                $entities[] = $editor->getBlockRepository()->createEntity($block);
            }
        }
        
        $field->html($view->render(
            view: 'block/crud/field/show/block-editor',
            data: [
                'field' => $field,
                'blocks' => $this->createUneditableBlocks($editor, $entities),
            ],
        ));
    }
    
    /**
     * Processes the save action.
     *
     * @param ActionInterface $action
     * @param BlockEditor $field
     * @param InputInterface $input
     * @param EditorsInterface $editors
     * @return void
     */
    public function processSave(
        ActionInterface $action,
        BlockEditor $field,
        InputInterface $input,
        EditorsInterface $editors,
    ): void {
        $editor = $editors->get($field->getEditorName());
        $hasInput = $input->has($field->name());
        
        try {
            $inputBlocks = json_decode($input->get($field->name(), ''), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            $inputBlocks = null;
        }
        
        if (!is_array($inputBlocks)) {
            $inputBlocks = [];
        }
        
        $updatedBlocks = [];
        
        // We set the block active and use the updated block to create the block from as it is validated.
        foreach($inputBlocks as $block) {
            $blockId = $block['id'] ?? null;
            
            if (!is_numeric($blockId)) {
                continue;
            }
            
            try {
                $updatedBlock = $editor->getBlockRepository()->updateById(id: (string)$blockId, attributes: [
                    'status' => 'active',
                ]);
                
                $updatedBlocks[] = $updatedBlock->toArray();
            } catch (Throwable $e) {
                //
            }
        }
        
        // Set the blocks of the entity no longer in the input pending, so they get purged,
        // e.g. blocks removed in the form or the old blocks of an entity getting copied blocks:
        if ($hasInput) {
            $inputIds = array_column($updatedBlocks, 'id');
            $entityBlocks = $field->entity()->get($field->name(), []);
            
            foreach (is_array($entityBlocks) ? $entityBlocks : [] as $block) {
                $blockId = is_array($block) ? ($block['id'] ?? null) : null;
                
                if (!is_numeric($blockId) || in_array($blockId, $inputIds)) {
                    continue;
                }
                
                try {
                    $editor->getBlockRepository()->updateById(id: (string)$blockId, attributes: [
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
     * Returns the blocks of the block ids in the input, e.g. to restore them after a validation error.
     *
     * @param ActionInterface $action
     * @param BlockEditor $field
     * @param EditorInterface $editor
     * @return array<int, BlockEntityInterface>
     */
    protected function findInputBlocks(ActionInterface $action, BlockEditor $field, EditorInterface $editor): array
    {
        try {
            $inputBlocks = json_decode($action->getInput()->get($field->name(), ''), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            $inputBlocks = [];
        }
        
        $ids = [];
        
        foreach(is_array($inputBlocks) ? $inputBlocks : [] as $inputBlock) {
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
     * Processes the delete action.
     *
     * @param ActionInterface $action
     * @param BlockEditor $field
     * @param InputInterface $input
     * @param EditorsInterface $editors
     * @return void
     */
    public function processDelete(
        ActionInterface $action,
        BlockEditor $field,
        InputInterface $input,
        EditorsInterface $editors,
    ): void {
        $editor = $editors->get($field->getEditorName());
        $blocks = $field->entity()->get($field->name(), []);

        // We set the block pending so it gets deleted by pruning.
        foreach($blocks as $block) {
            $blockId = $block['id'] ?? null;
            
            if (!is_numeric($blockId)) {
                continue;
            }
            
            try {
                $editor->getBlockRepository()->updateById(id: (string)$blockId, attributes: [
                    'status' => 'pending',
                ]);
            } catch (\Throwable $e) {
                //
            }
        }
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
}