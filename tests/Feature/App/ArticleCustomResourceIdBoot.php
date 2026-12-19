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

use Tobento\App\Boot;
use Tobento\App\Crud\Boot\Crud;

class ArticleCustomResourceIdBoot extends Boot
{
    public const BOOT = [
        ArticleBoot::class,
    ];

    public function boot(Crud $crud)
    {
        $crud->routeController(ArticleCustomResourceIdController::class);
    }
}