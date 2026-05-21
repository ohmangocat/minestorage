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
use Plugin\Xjlldw\Minestorage\Request\StorageBucketRequest;
use Plugin\Xjlldw\Minestorage\Request\StorageTestUploadRequest;
use Plugin\Xjlldw\Minestorage\Service\StorageBucketService;
use Plugin\Xjlldw\Minestorage\Service\StorageTestService;
use Symfony\Component\Finder\SplFileInfo;

#[Controller(prefix: 'admin/minestorage/bucket')]
#[Middleware(middleware: AccessTokenMiddleware::class, priority: 100)]
#[Middleware(middleware: PermissionMiddleware::class, priority: 99)]
#[Middleware(middleware: OperationMiddleware::class, priority: 98)]
class BucketController extends AbstractController
{
    public function __construct(
        protected readonly StorageBucketService $service,
        protected readonly StorageTestService $testService,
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

    #[PostMapping('')]
    #[Permission(code: 'minestorage:bucket:save')]
    public function store(StorageBucketRequest $request): Result
    {
        $payload = $request->validated();
        $payload['created_by'] = $this->currentUser->id();
        $payload['updated_by'] = $this->currentUser->id();
        $this->service->create($payload);
        return $this->success();
    }

    #[PutMapping('{id}')]
    #[Permission(code: 'minestorage:bucket:update')]
    public function update(int $id, StorageBucketRequest $request): Result
    {
        $payload = $request->validated();
        $payload['updated_by'] = $this->currentUser->id();
        $this->service->updateById($id, $payload);
        return $this->success();
    }

    #[DeleteMapping('')]
    #[Permission(code: 'minestorage:bucket:delete')]
    public function delete(): Result
    {
        $payload = $this->getRequestData();
        $this->service->deleteById($payload['ids'] ?? $payload);
        return $this->success();
    }

    #[PostMapping('{id}/test-connection')]
    #[Permission(code: 'minestorage:index')]
    public function testConnection(int $id): Result
    {
        return $this->success($this->testService->testConnectionByBucketId($id));
    }

    #[PostMapping('{id}/test-upload')]
    #[Permission(code: 'minestorage:index')]
    public function testUpload(int $id, StorageTestUploadRequest $request): Result
    {
        $uploadFile = $request->file('file');
        $newTmpPath = sys_get_temp_dir() . '/' . uniqid('minestorage_test_', true) . '.' . $uploadFile->getExtension();
        $uploadFile->moveTo($newTmpPath);
        $splFileInfo = new SplFileInfo($newTmpPath, '', '');

        return $this->success($this->testService->testUploadByBucketId($id, $splFileInfo));
    }
}
