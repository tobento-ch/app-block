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

namespace Tobento\App\Block\Test\Feature;

use Tobento\App\AppInterface;
use Tobento\App\Block\Crud\Field\BlockEditor;
use Tobento\App\Block\EditorsInterface;
use Tobento\App\Block\Test\Feature\App\ArticleController;
use Tobento\App\Crud\Action;
use Tobento\App\Crud\Action\ActionInterface;
use Tobento\App\Crud\Entity\Entity;
use Tobento\App\Crud\Field\ExportableFieldInterface;
use Tobento\App\Crud\Field\ImportableFieldInterface;

class CrudBlockEditorImportExportTest extends \Tobento\App\Testing\TestCase
{
    use \Tobento\App\Testing\Database\RefreshDatabases;
    
    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../..');
        $app->boot(\Tobento\App\Block\Boot\Block::class);
        $app->boot(\Tobento\App\Block\Test\Feature\App\ArticleBoot::class);
        return $app;
    }
    
    protected function createAction(AppInterface $app, ActionInterface $action): ActionInterface
    {
        $action->setController($app->get(ArticleController::class));
        $action->setContainer($app->container());
        return $action;
    }
    
    public function testThatImplementsInterfaces()
    {
        $field = new BlockEditor('blocks');
        
        $this->assertInstanceof(ExportableFieldInterface::class, $field);
        $this->assertInstanceof(ImportableFieldInterface::class, $field);
    }
    
    public function testExportValueMethodReturnsStoredBlocks()
    {
        $app = $this->bootingApp();
        $blocks = [['id' => 5, 'type' => 'text', 'translation' => ['en' => 'Text']]];
        
        $value = new BlockEditor('blocks')->exportValue(
            entity: new Entity(['id' => 1, 'blocks' => $blocks]),
            action: $this->createAction($app, new Action\Edit()),
        );
        
        $this->assertSame($blocks, $value);
    }
    
    public function testExportValueMethodReturnsEmptyArrayWithoutBlocks()
    {
        $app = $this->bootingApp();
        
        $value = new BlockEditor('blocks')->exportValue(
            entity: new Entity(['id' => 1]),
            action: $this->createAction($app, new Action\Edit()),
        );
        
        $this->assertSame([], $value);
    }
    
    public function testImportInputMethodCreatesNewPendingBlocksFromData()
    {
        $app = $this->bootingApp();
        $repo = $app->get(EditorsInterface::class)->get('default')->getBlockRepository();
        
        $input = new BlockEditor('blocks')->importInput(
            value: [[
                // the id of the exporting app, never used:
                'id' => 999,
                'type' => 'text',
                'status' => 'active',
                'translation' => ['en' => 'Imported Text'],
            ]],
            action: $this->createAction($app, new Action\Update()),
        );
        
        $this->assertIsString($input);
        
        $blocks = json_decode($input, true);
        $this->assertCount(1, $blocks);
        $this->assertNotSame(999, $blocks[0]['id']);
        
        $block = $repo->findById($blocks[0]['id']);
        $this->assertSame('pending', $block->status());
        $this->assertSame('Imported Text', $block->localized(name: 'translation', locale: 'en'));
        $this->assertNull($repo->findById(999));
    }
    
    public function testImportInputMethodDecodesJsonString()
    {
        $app = $this->bootingApp();
        
        // e.g. a csv cell:
        $input = new BlockEditor('blocks')->importInput(
            value: json_encode([['type' => 'text', 'translation' => ['en' => 'Imported Text']]]),
            action: $this->createAction($app, new Action\Update()),
        );
        
        $this->assertCount(1, json_decode($input, true));
    }
    
    public function testImportInputMethodReturnsEmptyJsonArrayWithoutBlocks()
    {
        $app = $this->bootingApp();
        $field = new BlockEditor('blocks');
        $action = $this->createAction($app, new Action\Update());
        
        foreach ([[], '', 'invalid', null, '[]'] as $value) {
            $this->assertSame('[]', $field->importInput(value: $value, action: $action));
        }
    }
}