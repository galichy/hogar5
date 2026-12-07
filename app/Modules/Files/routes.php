<?php
declare(strict_types=1);

use App\Core\Router;
use App\Modules\Files\FileController;

return static function (Router $r): void {
    $r->get('/f/{uuid}', [FileController::class, 'show']);
};
