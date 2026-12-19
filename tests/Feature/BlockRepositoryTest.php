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

use Symfony\Component\DomCrawler\Crawler;
use Tobento\App\AppInterface;
use Tobento\App\Block\BlockEntitiesInterface;
use Tobento\App\Block\BlockEntityInterface;
use Tobento\App\Block\BlockRepositoryInterface;
use Tobento\App\Block\Resource;

class BlockRepositoryTest extends \Tobento\App\Testing\TestCase
{
    use \Tobento\App\Testing\Database\RefreshDatabases;
    
    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../..');
        $app->boot(\Tobento\App\Block\Boot\Block::class);
        return $app;
    }

    public function testFindAllByResourceMethodWithIdOnly()
    {
        $app = $this->bootingApp();
        $repo = $app->get(BlockRepositoryInterface::class);
        $repo->create(['resource_id' => 'articles:1', 'resource_group' => '']);
        $repo->create(['resource_id' => 'articles:1', 'resource_group' => '']);
        $repo->create(['resource_id' => 'articles:2', 'resource_group' => '']);
        
        $this->assertSame(2, $repo->findAllByResource(new Resource(id: 'articles:1'))->count());
    }
    
    public function testFindAllByResourceMethodWithIdAndGroup()
    {
        $app = $this->bootingApp();
        $repo = $app->get(BlockRepositoryInterface::class);
        $repo->create(['resource_id' => 'articles:1', 'resource_group' => 'main']);
        $repo->create(['resource_id' => 'articles:1', 'resource_group' => '']);
        $repo->create(['resource_id' => 'articles:2', 'resource_group' => '']);
        
        $this->assertSame(1, $repo->findAllByResource(new Resource(id: 'articles:1', group: 'main'))->count());
    }
    
    public function testFindAllByResourceMethodIsSorted()
    {
        $app = $this->bootingApp();
        $repo = $app->get(BlockRepositoryInterface::class);
        $repo->create(['resource_id' => 'articles:1', 'resource_group' => '', 'sortorder' => 2]);
        $repo->create(['resource_id' => 'articles:1', 'resource_group' => '', 'sortorder' => 3]);
        $repo->create(['resource_id' => 'articles:1', 'resource_group' => '', 'sortorder' => 1]);
        
        $titles = [];
        
        foreach($repo->findAllByResource(new Resource(id: 'articles:1')) as $item) {
            $titles[] = $item->get('sortorder');
        }
        
        $this->assertSame([1, 2, 3], $titles);
    }
    
    public function testFindAllByResourceMethodReturnsBlockEntities()
    {
        $app = $this->bootingApp();
        $repo = $app->get(BlockRepositoryInterface::class);
        $repo->create(['resource_id' => 'articles:1', 'resource_group' => '']);
        
        $blocks = $repo->findAllByResource(new Resource(id: 'articles:1'));
        
        $this->assertInstanceof(BlockEntitiesInterface::class, $blocks);
        $this->assertSame(1, $blocks->count());
    }
    
    public function testFindAllByResourceMethodIncludesSharedBlocks()
    {
        $app = $this->bootingApp();
        $repo = $app->get(BlockRepositoryInterface::class);
        $repo->create(['resource_id' => 'articles:1', 'resource_group' => '']);
        $repo->create(['resource_id' => '', 'resource_group' => '']);
        $repo->create(['resource_id' => 'articles:2', 'resource_group' => '']);
        
        $this->assertSame(2, $repo->findAllByResource(new Resource(id: 'articles:1'))->count());
    }
    
    public function testFindAllByResourceMethodAppliesGroupToResourceAndSharedBlocks()
    {
        $app = $this->bootingApp();
        $repo = $app->get(BlockRepositoryInterface::class);
        $repo->create(['resource_id' => 'articles:1', 'resource_group' => 'main', 'type' => 'resource-main']);
        $repo->create(['resource_id' => 'articles:1', 'resource_group' => 'other', 'type' => 'resource-other']);
        $repo->create(['resource_id' => '', 'resource_group' => 'main', 'type' => 'shared-main']);
        $repo->create(['resource_id' => '', 'resource_group' => 'other', 'type' => 'shared-other']);
        
        $types = $repo
            ->findAllByResource(new Resource(id: 'articles:1', group: 'main'))
            ->map(fn (BlockEntityInterface $block): string => $block->type());
        
        sort($types);
        
        $this->assertSame(['resource-main', 'shared-main'], $types);
    }
    
    public function testFindAllByResourceMethodIncludesPendingBlocks()
    {
        $app = $this->bootingApp();
        $repo = $app->get(BlockRepositoryInterface::class);
        $repo->create(['resource_id' => 'articles:1', 'resource_group' => '', 'status' => 'active']);
        $repo->create(['resource_id' => 'articles:1', 'resource_group' => '', 'status' => 'pending']);
        
        $blocks = $repo->findAllByResource(new Resource(id: 'articles:1'));
        
        $this->assertSame(2, $blocks->count());
        $this->assertSame(1, $blocks->withoutPending()->count());
    }
}