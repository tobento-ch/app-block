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
use Tobento\App\Block\BlockCopierInterface;
use Tobento\App\Block\BlockEntitiesInterface;
use Tobento\App\Block\EditorsInterface;

class BlockCopierTest extends \Tobento\App\Testing\TestCase
{
    use \Tobento\App\Testing\Database\RefreshDatabases;

    public function createApp(): AppInterface
    {
        $app = $this->createTmpApp(rootDir: __DIR__.'/../..');
        $app->boot(\Tobento\App\Block\Boot\Block::class);
        return $app;
    }

    public function testThatImplementsBlockCopierInterface()
    {
        $app = $this->bootingApp();

        $this->assertInstanceof(BlockCopierInterface::class, $app->get(BlockCopierInterface::class));
    }

    public function testCopyMethodCopiesBlocksIntoNewPendingBlocks()
    {
        $app = $this->bootingApp();
        $editor = $app->get(EditorsInterface::class)->get('default');
        $repo = $editor->getBlockRepository();

        $block = $repo->create([
            'type' => 'text',
            'resource_id' => 'articles:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'active',
            'translation' => ['en' => 'Text'],
        ]);

        $copies = $app->get(BlockCopierInterface::class)->copy(editor: $editor, blocks: [$block]);

        $this->assertInstanceof(BlockEntitiesInterface::class, $copies);
        $this->assertSame(1, $copies->count());
        $this->assertSame(2, $repo->count());

        $copy = $repo->findById($copies->first()->id());
        $this->assertFalse($block->id() === $copy->id());
        $this->assertSame('text', $copy->type());
        $this->assertSame('pending', $copy->status());
        $this->assertSame('articles:1', $copy->resourceId());
        $this->assertSame('resource', $copy->position());
        $this->assertSame('active', $repo->findById($block->id())->status());
    }

    public function testCopyMethodCopiesStoredBlockArrays()
    {
        $app = $this->bootingApp();
        $editor = $app->get(EditorsInterface::class)->get('default');
        $repo = $editor->getBlockRepository();

        $block = $repo->create([
            'type' => 'text',
            'position' => 'resource',
            'status' => 'active',
            'translation' => ['en' => 'Text'],
        ]);

        $copies = $app->get(BlockCopierInterface::class)->copy(editor: $editor, blocks: [$block->toArray()]);

        $this->assertSame(1, $copies->count());
        $this->assertSame('pending', $repo->findById($copies->first()->id())->status());
    }

    public function testCopyMethodReplacesAttributes()
    {
        $app = $this->bootingApp();
        $editor = $app->get(EditorsInterface::class)->get('default');
        $repo = $editor->getBlockRepository();

        $block = $repo->create([
            'type' => 'text',
            'resource_id' => 'articles:1',
            'resource_group' => 'main',
            'position' => 'resource',
            'status' => 'active',
            'translation' => ['en' => 'Text'],
        ]);

        $copies = $app->get(BlockCopierInterface::class)->copy(
            editor: $editor,
            blocks: [$block],
            attributes: ['resource_id' => 'tmp:1'],
        );

        $this->assertSame('tmp:1', $repo->findById($copies->first()->id())->resourceId());
        $this->assertSame('articles:1', $repo->findById($block->id())->resourceId());
    }

    public function testCopyMethodSkipsInvalidBlocks()
    {
        $app = $this->bootingApp();
        $editor = $app->get(EditorsInterface::class)->get('default');

        $copies = $app->get(BlockCopierInterface::class)->copy(editor: $editor, blocks: ['invalid', null]);

        $this->assertSame(0, $copies->count());
        $this->assertSame(0, $editor->getBlockRepository()->count());
    }
}