<?php
declare(strict_types=1);

use App\Core\Router;
use App\Modules\Onboarding\Controllers\SignupController;

return static function (Router $r): void {
    $r->get('/alta/{code}', [SignupController::class, 'show']);
    $r->post('/alta/{code}', [SignupController::class, 'store']);
};
