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

use Throwable;
use Tobento\App\AppInterface;
use Tobento\App\Block\Controller\BlockEditorController;
use Tobento\Service\Requester\Requester;
use Tobento\Service\Requester\RequesterInterface;
use Tobento\Service\Responser\ResponserInterface;

/**
 * Copies stored blocks into new pending blocks, e.g. when copying a record or approving a revision.
 *
 * The blocks are stored by the block editor controller, so the data of the blocks is copied too,
 * e.g. the files of an image block. Copied blocks are pending until saved by the form.
 */
class BlockCopier implements BlockCopierInterface
{
    use \Tobento\App\Logging\LoggerTrait;

    /**
     * Create a new BlockCopier.
     *
     * @param AppInterface $app
     */
    public function __construct(
        protected AppInterface $app,
    ) {}

    /**
     * Copies the given blocks into new pending blocks and returns the copies.
     * Blocks failing to copy are skipped and logged.
     *
     * @param EditorInterface $editor The editor storing the copies.
     * @param iterable<array<array-key, mixed>|BlockEntityInterface> $blocks The blocks to copy.
     * @param array<string, mixed> $attributes Attributes replacing the ones of each copy, e.g. ['resource_id' => 'tmp:123'].
     * @return BlockEntitiesInterface
     */
    public function copy(EditorInterface $editor, iterable $blocks, array $attributes = []): BlockEntitiesInterface
    {
        $requester = $this->app->get(RequesterInterface::class);
        $responser = $this->app->get(ResponserInterface::class);

        // As GET request, as the controller reads the editor from the input,
        // which is the parsed body on a POST request (e.g. approving a revision):
        $controller = $this->app->make(BlockEditorController::class, [
            'requester' => new Requester(
                $requester->request()->withMethod('GET')->withQueryParams(['editor' => $editor->name()])
            ),
        ]);

        $copies = [];

        foreach ($blocks as $block) {
            if ($block instanceof BlockEntityInterface) {
                $block = $block->toArray();
            }

            if (!is_array($block)) {
                continue;
            }

            unset($block['id'], $block['created_at']);
            $block['status'] = 'pending';
            $block = array_replace($block, $attributes);

            $request = $requester->request()
                ->withMethod('POST')
                ->withParsedBody(['block' => $block]);

            try {
                $response = $this->app->call(
                    [$controller, 'storeBlock'],
                    [
                        'requester' => new Requester($request),
                        'responser' => $responser,
                    ]
                );

                // The stored block from the JSON response:
                $payload = json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
                $copies[] = $editor->getBlockRepository()->createEntity($payload['block']);
            } catch (Throwable $e) {
                $this->getLogger()->error(
                    message: 'Failed to copy block',
                    context: ['block' => $block, 'exception' => $e],
                );
            }
        }

        return new BlockEntities(...$copies);
    }
}