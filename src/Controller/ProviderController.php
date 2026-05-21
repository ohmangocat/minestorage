<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Controller;

use App\Http\Admin\Middleware\PermissionMiddleware;
use App\Http\Common\Middleware\AccessTokenMiddleware;
use App\Http\Common\Middleware\OperationMiddleware;
use App\Http\Common\Result;
use App\Http\CurrentUser;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\DeleteMapping;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\Middleware;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Annotation\PutMapping;
use Mine\Access\Attribute\Permission;
use Plugin\Xjlldw\Minestorage\Request\StorageProviderRequest;
use Plugin\Xjlldw\Minestorage\Service\StorageProviderService;

#[Controller(prefix: 'admin/minestorage/provider')]
#[Middleware(middleware: AccessTokenMiddleware::class, priority: 100)]
#[Middleware(middleware: PermissionMiddleware::class, priority: 99)]
#[Middleware(middleware: OperationMiddleware::class, priority: 98)]
class ProviderController extends AbstractController
{
    public function __construct(
        protected readonly StorageProviderService $service,
        protected readonly CurrentUser $currentUser,
    ) {
    }

    #[GetMapping('list')]
    #[Permission(code: 'minestorage:index')]
    public function list(): Result
    {
        return $this->success(
            $this->service->page($this->getRequest()->all(), $this->getCurrentPage(), $this->getPageSize())
        );
    }

    #[GetMapping('enabled-options')]
    #[Permission(code: 'minestorage:index')]
    public function enabledOptions(): Result
    {
        return $this->success($this->service->getEnabledOptions());
    }

    #[GetMapping('{id}')]
    #[Permission(code: 'minestorage:provider:update')]
    public function show(int $id): Result
    {
        return $this->success($this->service->findById($id));
    }

    #[PostMapping('')]
    #[Permission(code: 'minestorage:provider:save')]
    public function store(StorageProviderRequest $request): Result
    {
        $payload = $request->validated();
        $payload['created_by'] = $this->currentUser->id();
        $payload['updated_by'] = $this->currentUser->id();
        $this->service->create($payload);
        return $this->success();
    }

    #[PutMapping('{id}')]
    #[Permission(code: 'minestorage:provider:update')]
    public function update(int $id, StorageProviderRequest $request): Result
    {
        $payload = $request->validated();
        $payload['updated_by'] = $this->currentUser->id();
        $this->service->updateById($id, $payload);
        return $this->success();
    }

    #[DeleteMapping('')]
    #[Permission(code: 'minestorage:provider:delete')]
    public function delete(): Result
    {
        $payload = $this->getRequestData();
        $this->service->deleteById($payload['ids'] ?? $payload);
        return $this->success();
    }
}
