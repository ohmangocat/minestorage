<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Service;

use App\Exception\BusinessException;
use App\Http\Common\ResultCode;
use App\Service\IService;
use Hyperf\DbConnection\Db;
use Plugin\Xjlldw\Minestorage\Model\StorageBucket;
use Plugin\Xjlldw\Minestorage\Repository\StorageBucketRepository;
use Plugin\Xjlldw\Minestorage\Repository\StorageProviderRepository;

class StorageBucketService extends IService
{
    public function __construct(
        protected StorageBucketRepository $repository,
        protected readonly StorageProviderRepository $providerRepository,
        protected readonly RuntimeMirrorService $runtimeMirrorService,
    ) {
    }

    public function create(array $data): mixed
    {
        $payload = $this->normalizePayload($data);
        $this->ensureProviderExists((int) $payload['provider_id']);
        $this->ensureUniqueBucket($payload['provider_id'], $payload['bucket_name']);

        $bucket = Db::transaction(function () use ($payload) {
            if ((int) $payload['is_default'] === 1) {
                $this->clearDefaultBucket();
            }

            return $this->repository->create($payload);
        });

        $this->runtimeMirrorService->syncRuntimeMirror();

        return $bucket;
    }

    public function updateById(mixed $id, array $data): mixed
    {
        $bucket = $this->repository->findById($id);
        if (! $bucket instanceof StorageBucket) {
            throw new BusinessException(ResultCode::NOT_FOUND, '存储桶不存在');
        }

        $payload = $this->normalizePayload($data);
        $this->ensureProviderExists((int) $payload['provider_id']);
        $this->ensureUniqueBucket((int) $payload['provider_id'], $payload['bucket_name'], (int) $id);

        $saved = Db::transaction(function () use ($id, $payload) {
            if ((int) $payload['is_default'] === 1) {
                $this->clearDefaultBucket((int) $id);
            }

            $saved = $this->repository->saveById($id, $payload);
            if (! $saved instanceof StorageBucket) {
                throw new BusinessException(ResultCode::NOT_FOUND, '存储桶不存在');
            }

            return $saved;
        });

        $this->runtimeMirrorService->syncRuntimeMirror();

        return $saved;
    }

    public function getEnabledOptions(): array
    {
        return $this->repository->list(['status' => 1])->map(static function ($bucket) {
            return [
                'id' => (int) $bucket['id'],
                'bucket_name' => (string) $bucket['bucket_name'],
                'bucket_alias' => (string) $bucket['bucket_alias'],
                'provider_id' => (int) $bucket['provider_id'],
                'provider_name' => (string) ($bucket['provider_name'] ?? ''),
                'vendor' => (string) ($bucket['vendor'] ?? ''),
                'is_default' => (int) ($bucket['is_default'] ?? 0),
            ];
        })->values()->toArray();
    }

    public function deleteById(mixed $id): int
    {
        $deleted = parent::deleteById($id);
        $this->runtimeMirrorService->syncRuntimeMirror();

        return $deleted;
    }

    private function ensureProviderExists(int $providerId): void
    {
        if (! $this->providerRepository->existsById($providerId)) {
            throw new BusinessException(ResultCode::NOT_FOUND, '存储账号不存在');
        }
    }

    private function ensureUniqueBucket(int $providerId, string $bucketName, ?int $ignoreId = null): void
    {
        $exists = $this->repository->findByProviderAndBucketName($providerId, $bucketName);
        if ($exists !== null && (int) $exists->id !== $ignoreId) {
            throw new BusinessException(ResultCode::UNPROCESSABLE_ENTITY, '同一账号下的存储桶名称已存在');
        }
    }

    private function clearDefaultBucket(?int $ignoreId = null): void
    {
        $query = $this->repository->getQuery()->where('is_default', 1);
        if ($ignoreId !== null) {
            $query->where('id', '<>', $ignoreId);
        }

        $query->update(['is_default' => 0]);
    }

    private function normalizePayload(array $data): array
    {
        $payload = [
            'provider_id' => (int) ($data['provider_id'] ?? 0),
            'bucket_name' => trim((string) ($data['bucket_name'] ?? '')),
            'bucket_alias' => trim((string) ($data['bucket_alias'] ?? '')),
            'domain' => $this->normalizeNullableString($data['domain'] ?? null),
            'base_path' => $this->normalizeBasePath($data['base_path'] ?? null),
            'region' => $this->normalizeNullableString($data['region'] ?? null),
            'endpoint' => $this->normalizeNullableString($data['endpoint'] ?? null),
            'is_https' => (int) ($data['is_https'] ?? 1),
            'is_private' => (int) ($data['is_private'] ?? 0),
            'status' => (int) ($data['status'] ?? 1),
            'is_default' => (int) ($data['is_default'] ?? 0),
            'sort' => (int) ($data['sort'] ?? 0),
            'remark' => $this->normalizeNullableString($data['remark'] ?? null),
        ];

        if (array_key_exists('created_by', $data)) {
            $payload['created_by'] = (int) $data['created_by'];
        }

        if (array_key_exists('updated_by', $data)) {
            $payload['updated_by'] = (int) $data['updated_by'];
        }

        return $payload;
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        $result = trim((string) $value);
        return $result === '' ? null : $result;
    }

    private function normalizeBasePath(mixed $value): ?string
    {
        $result = trim((string) $value);
        if ($result === '') {
            return null;
        }

        return trim($result, '/') . '/';
    }
}
