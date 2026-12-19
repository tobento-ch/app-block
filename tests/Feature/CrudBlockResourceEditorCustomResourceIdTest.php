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
use Tobento\App\Block\EditorsInterface;

class CrudBlockResourceEditorCustomResourceIdTest extends \Tobento\App\Crud\Testing\AbstractCrudTestCase
{
    use \Tobento\App\Testing\Database\RefreshDatabases;
    
    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../..');
        $app->boot(\Tobento\App\Block\Boot\Block::class);
        $app->boot(\Tobento\App\Block\Test\Feature\App\ArticleCustomResourceIdBoot::class);
        return $app;
    }
    
    protected function getCrudController(): string
    {
        return \Tobento\App\Block\Test\Feature\App\ArticleCustomResourceIdController::class;
    }
    
    public function testCreateActionUsesTemporaryResourceId()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateCreateUri());
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('tmp:')
            ->assertBodyContains('Add Block');
    }
    
    public function testStoreActionAssignsBlocksToCustomResourceId()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'POST', uri: $this->generateStoreUri())->body([
            'title' => 'Foo',
            'slug' => 'foo',
            'resource_blocks' => [json_encode([
                ['id' => 1, 'type' => 'text', 'position' => 'resource'],
            ])],
        ]);
        
        $app = $this->bootingApp();
        
        // create block which is done by AJAX:
        $editor = $app->get(EditorsInterface::class)->get('default');
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'resource_id' => 'tmp:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'pending',
        ]);
        
        $http->response()->assertStatus(302);
        
        $blockEntity = $editor->getBlockRepository()->findById(1);
        $this->assertSame('article:1', $blockEntity->resourceId());
        $this->assertSame('active', $blockEntity->status());
    }
    
    public function testEditActionShowsBlocksOfCustomResourceId()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateEditUri(id: 1));
        
        $app = $this->bootingApp();
        $this->getCrudRepository()->create(['title' => 'Foo', 'slug' => 'foo']);
        
        $editor = $app->get(EditorsInterface::class)->get('default');
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'resource_id' => 'article:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'active',
            'translation' => ['en' => 'Text Custom'],
        ]);
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Text Custom');
    }
}