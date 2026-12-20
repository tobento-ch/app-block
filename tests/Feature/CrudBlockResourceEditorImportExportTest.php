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
use Tobento\App\Block\Crud\Field\BlockResourceEditor;
use Tobento\App\Block\EditorsInterface;
use Tobento\App\Block\Test\Feature\App\ArticleController;
use Tobento\App\Crud\Action;
use Tobento\App\Crud\Action\ActionInterface;
use Tobento\App\Crud\Entity\Entity;
use Tobento\App\Crud\Field\ExportableFieldInterface;
use Tobento\App\Crud\Field\ImportableFieldInterface;

class CrudBlockResourceEditorImportExportTest extends \Tobento\App\Testing\TestCase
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
    
    protected function createField(): BlockResourceEditor
    {
        return new BlockResourceEditor('resource_blocks')
            ->blockPositions('resource.header', 'resource', 'footer')
            ->resourceGroup('main');
    }
    
    public function testThatImplementsInterfaces()
    {
        $field = $this->createField();
        
        $this->assertInstanceof(ExportableFieldInterface::class, $field);
        $this->assertInstanceof(ImportableFieldInterface::class, $field);
    }
    
    public function testExportValueMethodReturnsOwnResourceBlocksByPosition()
    {
        $app = $this->bootingApp();
        $repo = $app->get(EditorsInterface::class)->get('default')->getBlockRepository();
        
        $create = function (string $text, string $position, string $resourceId = 'articles:1', string $status = 'active') use ($repo): void {
            $repo->create([
                'type' => 'text',
                'resource_id' => $resourceId,
                'resource_group' => 'main',
                'position' => $position,
                'status' => $status,
                'translation' => ['en' => $text],
            ]);
        };
        
        $create('Header', 'resource.header');
        $create('Resource', 'resource');
        $create('Shared', 'footer');
        $create('Pending', 'resource', status: 'pending');
        $create('Other', 'resource', resourceId: 'articles:2');
        
        $value = $this->createField()->exportValue(
            entity: new Entity(['id' => 1]),
            action: $this->createAction($app, new Action\Edit()),
        );
        
        $this->assertSame(['resource.header', 'resource'], array_keys($value));
        $this->assertSame('Header', $value['resource.header'][0]['translation']['en'] ?? null);
        $this->assertCount(1, $value['resource']);
        $this->assertSame('Resource', $value['resource'][0]['translation']['en'] ?? null);
    }
    
    public function testExportValueMethodReturnsEmptyArrayWithoutBlocks()
    {
        $app = $this->bootingApp();
        
        $value = $this->createField()->exportValue(
            entity: new Entity(['id' => 1]),
            action: $this->createAction($app, new Action\Edit()),
        );
        
        $this->assertSame([], $value);
    }
    
    public function testImportInputMethodCreatesNewPendingBlocksByPosition()
    {
        $app = $this->bootingApp();
        $repo = $app->get(EditorsInterface::class)->get('default')->getBlockRepository();
        
        $input = $this->createField()->importInput(
            value: [
                'resource' => [[
                    // the id and resource of the exporting app, never used:
                    'id' => 999,
                    'type' => 'text',
                    'resource_id' => 'articles:5',
                    'resource_group' => 'main',
                    'position' => 'resource',
                    'status' => 'active',
                    'translation' => ['en' => 'Imported Text'],
                ]],
                // not an own resource position, so not imported:
                'footer' => [['type' => 'text', 'translation' => ['en' => 'Shared']]],
            ],
            action: $this->createAction($app, new Action\Update()),
        );
        
        $this->assertSame(['resource'], array_keys($input));
        $this->assertIsString($input['resource']);
        
        $blocks = json_decode($input['resource'], true);
        $this->assertCount(1, $blocks);
        
        $block = $repo->findById($blocks[0]['id']);
        $this->assertNotSame(999, $block->id());
        $this->assertSame('pending', $block->status());
        $this->assertSame('resource', $block->position());
        $this->assertStringStartsWith('tmp:', $block->resourceId());
        $this->assertSame('Imported Text', $block->localized(name: 'translation', locale: 'en'));
        $this->assertSame(1, $repo->count());
    }
    
    public function testImportInputMethodDecodesJsonString()
    {
        $app = $this->bootingApp();
        
        // e.g. a csv cell:
        $input = $this->createField()->importInput(
            value: json_encode(['resource' => [['type' => 'text', 'translation' => ['en' => 'Imported Text']]]]),
            action: $this->createAction($app, new Action\Update()),
        );
        
        $this->assertCount(1, json_decode($input['resource'], true));
    }
    
    public function testImportInputMethodReturnsEmptyArrayWithoutBlocks()
    {
        $app = $this->bootingApp();
        $field = $this->createField();
        $action = $this->createAction($app, new Action\Update());
        
        foreach ([[], '', 'invalid', null, '[]'] as $value) {
            $this->assertSame([], $field->importInput(value: $value, action: $action));
        }
    }
}