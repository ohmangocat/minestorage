<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Controller;

use App\Http\Admin\Middleware\PermissionMiddleware;
use App\Http\Common\Middleware\AccessTokenMiddleware;
use App\Http\Common\Middleware\OperationMiddleware;
use App\Http\Common\Result;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\Middleware;
use Mine\Access\Attribute\Permission;
use Plugin\Xjlldw\Minestorage\Service\DashboardService;

#[Controller(prefix: 'admin/minestorage/dashboard')]
#[Middleware(middleware: AccessTokenMiddleware::class, priority: 100)]
#[Middleware(middleware: PermissionMiddleware::class, priority: 99)]
#[Middleware(middleware: OperationMiddleware::class, priority: 98)]
class DashboardController extends AbstractController
{
    public function __construct(protected readonly DashboardService $service)
    {
    }

    #[GetMapping('summary')]
    #[Permission(code: 'minestorage:index')]
    public function summary(): Result
    {
        return $this->success($this->service->getSummary());
    }
}
