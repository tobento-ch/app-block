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

class CrudBlockResourceEditorTest extends \Tobento\App\Crud\Testing\AbstractCrudTestCase
{
    use \Tobento\App\Testing\Database\RefreshDatabases;
    
    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../..');
        $app->boot(\Tobento\App\Block\Boot\Block::class);
        $app->boot(\Tobento\App\Block\Test\Feature\App\ArticleBoot::class);
        return $app;
    }
    
    protected function getCrudController(): string
    {
        return \Tobento\App\Block\Test\Feature\App\ArticleController::class;
    }

    public function testCreateAction()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateCreateUri());
        
        $http->response()
            ->assertStatus(200)
            ->assertCrudFormFieldExists(field: 'resource_blocks')
            ->assertBodyContains('resource.header')
            ->assertBodyContains('resource')
            ->assertBodyContains('Add Block');
    }
    
    public function testCreateActionUsesTemporaryResourceId()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateCreateUri());
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('tmp:');
    }
    
    public function testCreateActionRestoresBlocksAfterValidationError()
    {
        $http = $this->fakeHttp();

        // Trigger validation error (title contains invalid HTML)
        $http->request(method: 'POST', uri: $this->generateStoreUri())->body([
            'title' => 'Foo<p>', // invalid
            'slug' => 'foo',
            'resource_blocks' => [json_encode([[
                'id' => 1,
                'resource_id' => 'tmp:1',
                'resource_group' => 'main',
                'type' => 'text',
                'status' => 'inactive',
                'position' => 'resource',
                'translation' => ['en' => 'Text Foo'],
            ]])],
        ]);

        $app = $this->bootingApp();

        // Simulate AJAX-created pending block
        $editor = $app->get(EditorsInterface::class)->get('default');
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'resource_id' => 'tmp:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'pending',
            'translation' => ['en' => 'Text Bar'],
        ]);

        // After redirect, the form should restore the pending block
        $http->followRedirects()
            ->assertStatus(200)
            ->assertBodyContains('Text Bar');
    }
    
    public function testStoreAction()
    {
        // Block is set to active and existing block data is used as validated before!
        $http = $this->fakeHttp();
        $http->request(method: 'POST', uri: $this->generateStoreUri())->body([
            'title' => 'Foo',
            'slug' => 'foo',
            'resource_blocks' => [json_encode([[
                'id' => 1,
                'resource_id' => 'tmp:1',
                'resource_group' => 'main',
                'type' => 'text',
                'status' => 'inactive',
                'position' => 'resource',
                'translation' => ['en' => 'Text Foo'],
            ]])],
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
            'translation' => ['en' => 'Text'],
        ]);
        
        $http->response()->assertStatus(302);

        $entity = $this->getCrudRepository()->findById(1);
        $this->assertSame('Foo', $entity->get('title'));
        
        $block = $editor->getBlockRepository()->findById(1);
        $this->assertSame('articles:1', $block->resourceId());
        $this->assertSame('main', $block->resourceGroup());
        $this->assertSame('Text', $block->get('translation')->get());
        $this->assertSame('active', $block->status());
    }
    
    public function testStoreActionSkipsInvalidBlocks()
    {
        // Block is set to active and existing block data is used as validated before!
        $http = $this->fakeHttp();
        $http->request(method: 'POST', uri: $this->generateStoreUri())->body([
            'title' => 'Foo',
            'slug' => 'foo',
            'resource_blocks' => [[]], // invalid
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
            'translation' => ['en' => 'Text'],
        ]);
        
        $http->response()->assertStatus(302);

        $entity = $this->getCrudRepository()->findById(1);
        $this->assertSame([], $entity->get('resource_blocks'));
    }
    
    public function testEditAction()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateEditUri(id: 1));
        
        $app = $this->bootingApp();
        $this->getCrudRepository()->create(['title' => 'Foo', 'slug' => 'foo']);
        
        $editor = $app->get(EditorsInterface::class)->get('default');
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'resource_id' => 'articles:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'active',
            'translation' => ['en' => 'Text Resource'],
        ]);
        
        $http->response()
            ->assertStatus(200)
            ->assertCrudFormFieldExists(field: 'resource_blocks')
            ->assertBodyContains('resource.header')
            ->assertBodyContains('resource')
            ->assertBodyContains('Position: resource') // custom title
            ->assertBodyContains('Add Block')
            ->assertBodyContains('Text Resource');
    }
    
    public function testCopyActionRestoresBlocksAfterValidationError()
    {
        $http = $this->fakeHttp();
        $http->previousUri($this->generateCopyUri(id: 1));
        $http->request(method: 'POST', uri: $this->generateStoreUri())->body([
            'title' => 'Foo<p>', // invalid
            'slug' => 'foo',
            'resource_blocks' => [json_encode([[
                'id' => 1,
                'resource_id' => 'tmp:1',
                'resource_group' => 'main',
                'type' => 'text',
                'status' => 'inactive',
                'position' => 'resource',
                'translation' => ['en' => 'Text Bar'],
            ]])],
        ]);

        $app = $this->bootingApp();
        $this->getCrudRepository()->create(['title' => 'Foo', 'slug' => 'foo']);

        // Simulate AJAX-created pending block
        $editor = $app->get(EditorsInterface::class)->get('default');
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'resource_id' => 'tmp:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'pending',
            'translation' => ['en' => 'Text Baz'],
        ]);

        $http->followRedirects()
            ->assertStatus(200)
            ->assertBodyContains('Text Baz');
    }
    
    public function testCopyAction()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateCopyUri(id: 1));

        $app = $this->bootingApp();
        $this->getCrudRepository()->create([
            'title' => 'Foo',
            'slug' => 'foo',
        ]);

        // Create original resource block
        $editor = $app->get(EditorsInterface::class)->get('default');
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'resource_id' => 'articles:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'active',
            'translation' => ['en' => 'Text Resource'],
        ]);

        $http->response()
            ->assertStatus(200)
            ->assertCrudFormFieldExists(field: 'resource_blocks')
            ->assertBodyContains('Text Resource');

        $this->assertSame(2, $editor->getBlockRepository()->count());
    }

    public function testUpdateAction()
    {
        // Block is set to active and existing block data is used as validated before!
        $http = $this->fakeHttp();
        $http->request(method: 'PATCH', uri: $this->generateUpdateUri(id: 1))->body([
            'title' => 'Foo',
            'slug' => 'foo',
            'resource_blocks' => [json_encode([[
                'id' => 1,
                'resource_id' => 'articles:1',
                'resource_group' => 'main',
                'type' => 'text',
                'status' => 'inactive',
                'position' => 'resource',
                'translation' => ['en' => 'Text Foo'],
            ]])],
        ]);
        
        $app = $this->bootingApp();
        $this->getCrudRepository()->create(['title' => 'Foo', 'slug' => 'foo']);
        
        // create block which is done by AJAX:
        $editor = $app->get(EditorsInterface::class)->get('default');
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'position' => 'resource',
            'resource_id' => 'articles:1',
            'resource_group' => 'main',            
            'status' => 'pending',
            'translation' => ['en' => 'Text'],
        ]);
        
        $http->response()->assertStatus(302);
        
        $entity = $this->getCrudRepository()->findById(1);
        $this->assertSame('Foo', $entity->get('title'));
        
        $block = $editor->getBlockRepository()->findById(1);
        $this->assertSame('articles:1', $block->resourceId());
        $this->assertSame('main', $block->resourceGroup());
        $this->assertSame('Text', $block->get('translation')->get());
        $this->assertSame('active', $block->status());
    }
    
    public function testDeleteAction()
    {
        // Block is set to pending!
        $http = $this->fakeHttp();
        $http->request(method: 'DELETE', uri: $this->generateDeleteUri(id: 1));
        
        $app = $this->bootingApp();
        $this->getCrudRepository()->create(['title' => 'Foo', 'slug' => 'foo']);
        
        // create block which is done by AJAX:
        $editor = $app->get(EditorsInterface::class)->get('default');
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'position' => 'resource',
            'resource_id' => 'articles:1',
            'resource_group' => 'main',
            'status' => 'active',
        ]);
        
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'position' => 'resource',
            'resource_id' => 'articles:2',
            'resource_group' => 'main',
            'status' => 'active',
        ]);
        
        $http->response()->assertStatus(302);
        
        $this->assertSame(0, $this->getCrudRepository()->count());
        
        $editor = $app->get(EditorsInterface::class)->get('default');

        $this->assertSame('pending', $editor->getBlockRepository()->findById(1)->status());
        $this->assertSame('active', $editor->getBlockRepository()->findById(2)->status());
    }
    
    public function testEditActionRestoresBlocksAfterValidationError()
    {
        $http = $this->fakeHttp();
        $http->previousUri($this->generateEditUri(id: 1));
        $http->request(method: 'PATCH', uri: $this->generateUpdateUri(id: 1))->body([
            'title' => 'Foo<p>', // invalid
            'slug' => 'foo',
            'resource_blocks' => [json_encode([[
                'id' => 1,
                'resource_id' => 'articles:1',
                'resource_group' => 'main',
                'type' => 'text',
                'position' => 'resource',
            ]])],
        ]);
        
        $app = $this->bootingApp();
        $this->getCrudRepository()->create(['title' => 'Foo', 'slug' => 'foo']);
        
        // Simulate AJAX-created pending block
        $editor = $app->get(EditorsInterface::class)->get('default');
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'resource_id' => 'articles:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'pending',
            'translation' => ['en' => 'Text Bar'],
        ]);
        
        $http->followRedirects()
            ->assertStatus(200)
            ->assertBodyContains('Text Bar');
    }
    
    public function testEditActionDoesNotShowPendingBlocks()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateEditUri(id: 1));
        
        $app = $this->bootingApp();
        $this->getCrudRepository()->create(['title' => 'Foo', 'slug' => 'foo']);
        
        $editor = $app->get(EditorsInterface::class)->get('default');
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'resource_id' => 'articles:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'active',
            'translation' => ['en' => 'Text Active'],
        ]);
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'resource_id' => 'articles:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'pending',
            'translation' => ['en' => 'Text Pending'],
        ]);
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Text Active')
            ->assertBodyNotContains('Text Pending');
    }
    
    public function testStoreActionAssignsAllInputBlocksToEntity()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'POST', uri: $this->generateStoreUri())->body([
            'title' => 'Foo',
            'slug' => 'foo',
            'resource_blocks' => [json_encode([
                ['id' => 1, 'type' => 'text', 'position' => 'resource'],
                ['id' => 2, 'type' => 'text', 'position' => 'resource'],
            ])],
        ]);
        
        $app = $this->bootingApp();
        
        // blocks with different temporary resource ids:
        $editor = $app->get(EditorsInterface::class)->get('default');
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'resource_id' => 'tmp:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'pending',
        ]);
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'resource_id' => 'tmp:2',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'pending',
        ]);
        
        $http->response()->assertStatus(302);
        
        $this->assertSame('articles:1', $editor->getBlockRepository()->findById(1)->resourceId());
        $this->assertSame('articles:1', $editor->getBlockRepository()->findById(2)->resourceId());
    }
    
    public function testUpdateActionAssignsInputBlocksToEntity()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'PATCH', uri: $this->generateUpdateUri(id: 1))->body([
            'title' => 'Foo',
            'slug' => 'foo',
            'resource_blocks' => [json_encode([
                ['id' => 1, 'type' => 'text', 'position' => 'resource'],
            ])],
        ]);
        
        $app = $this->bootingApp();
        $this->getCrudRepository()->create(['title' => 'Foo', 'slug' => 'foo']);
        
        // e.g. a copied block:
        $editor = $app->get(EditorsInterface::class)->get('default');
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'resource_id' => 'tmp:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'pending',
        ]);
        
        $http->response()->assertStatus(302);
        
        $block = $editor->getBlockRepository()->findById(1);
        $this->assertSame('articles:1', $block->resourceId());
        $this->assertSame('active', $block->status());
    }
    
    public function testUpdateActionSetsRemovedBlocksPending()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'PATCH', uri: $this->generateUpdateUri(id: 1))->body([
            'title' => 'Foo',
            'slug' => 'foo',
            'resource_blocks' => [json_encode([
                ['id' => 1, 'type' => 'text', 'position' => 'resource'],
            ])],
        ]);
        
        $app = $this->bootingApp();
        $this->getCrudRepository()->create(['title' => 'Foo', 'slug' => 'foo']);
        
        $editor = $app->get(EditorsInterface::class)->get('default');
        
        foreach (['articles:1', 'articles:1', '', 'articles:2'] as $resourceId) {
            $editor->getBlockRepository()->create([
                'type' => 'text',
                'resource_id' => $resourceId,
                'resource_group' => 'main',
                'position' => 'resource',
                'status' => 'active',
            ]);
        }
        
        $http->response()->assertStatus(302);
        
        $this->assertSame('active', $editor->getBlockRepository()->findById(1)->status());
        // removed block of the entity:
        $this->assertSame('pending', $editor->getBlockRepository()->findById(2)->status());
        // shared block and block of another entity are kept:
        $this->assertSame('active', $editor->getBlockRepository()->findById(3)->status());
        $this->assertSame('active', $editor->getBlockRepository()->findById(4)->status());
    }
    
    public function testCopyActionCopiesOnlyOwnBlocksWithTemporaryResourceId()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateCopyUri(id: 1));

        $app = $this->bootingApp();
        $this->getCrudRepository()->create(['title' => 'Foo', 'slug' => 'foo']);

        $editor = $app->get(EditorsInterface::class)->get('default');
        $repo = $editor->getBlockRepository();
        
        // own block:
        $repo->create([
            'type' => 'text',
            'resource_id' => 'articles:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'active',
            'translation' => ['en' => 'Text Own'],
        ]);
        // pending block:
        $repo->create([
            'type' => 'text',
            'resource_id' => 'articles:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'pending',
            'translation' => ['en' => 'Text Pending'],
        ]);
        // shared block:
        $repo->create([
            'type' => 'text',
            'resource_id' => '',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'active',
            'translation' => ['en' => 'Text Shared'],
        ]);

        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Text Own')
            ->assertBodyNotContains('Text Pending');

        // only the own block is copied:
        $this->assertSame(4, $repo->count());
        
        $copy = $repo->findById(4);
        $this->assertSame('pending', $copy->status());
        $this->assertTrue(str_starts_with($copy->resourceId() ?? '', 'tmp:'));
    }

    
    public function testShowActionRendersBlocksReadOnly()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateShowUri(id: 1));
        
        $app = $this->bootingApp();
        $this->getCrudRepository()->create(['title' => 'Foo', 'slug' => 'foo']);
        
        $editor = $app->get(EditorsInterface::class)->get('default');
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'resource_id' => 'articles:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'active',
            'translation' => ['en' => 'Text Resource'],
        ]);
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Position: resource') // custom title
            ->assertBodyContains('Text Resource')
            ->assertBodyNotContains('Add Block')
            ->assertBodyNotContains('data-block-action');
    }
    
    public function testShowActionDoesNotShowPendingBlocks()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateShowUri(id: 1));
        
        $app = $this->bootingApp();
        $this->getCrudRepository()->create(['title' => 'Foo', 'slug' => 'foo']);
        
        $editor = $app->get(EditorsInterface::class)->get('default');
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'resource_id' => 'articles:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'active',
            'translation' => ['en' => 'Text Active'],
        ]);
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'resource_id' => 'articles:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'pending',
            'translation' => ['en' => 'Text Pending'],
        ]);
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Text Active')
            ->assertBodyNotContains('Text Pending');
    }
    
    public function testShowActionDoesNotShowBlocksOfOtherEntities()
    {
        $http = $this->fakeHttp();
        $http->request(method: 'GET', uri: $this->generateShowUri(id: 1));
        
        $app = $this->bootingApp();
        $this->getCrudRepository()->create(['title' => 'Foo', 'slug' => 'foo']);
        $this->getCrudRepository()->create(['title' => 'Bar', 'slug' => 'bar']);
        
        $editor = $app->get(EditorsInterface::class)->get('default');
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'resource_id' => 'articles:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'active',
            'translation' => ['en' => 'Text Foo'],
        ]);
        $editor->getBlockRepository()->create([
            'type' => 'text',
            'resource_id' => 'articles:2',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'active',
            'translation' => ['en' => 'Text Bar'],
        ]);
        
        $http->response()
            ->assertStatus(200)
            ->assertBodyContains('Text Foo')
            ->assertBodyNotContains('Text Bar');
    }
}