<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Service;

use App\Exception\BusinessException;
use App\Http\Common\ResultCode;
use App\Service\IService;
use Hyperf\DbConnection\Db;
use Plugin\Xjlldw\Minestorage\Model\StorageProvider;
use Plugin\Xjlldw\Minestorage\Repository\StorageBucketRepository;
use Plugin\Xjlldw\Minestorage\Repository\StorageProviderRepository;

class StorageProviderService extends IService
{
    public function __construct(
        protected StorageProviderRepository $repository,
        protected readonly StorageBucketRepository $bucketRepository,
        protected readonly RuntimeMirrorService $runtimeMirrorService,
    ) {
    }

    public function create(array $data): mixed
    {
        $payload = $this->normalizePayload($data);
        $this->ensureUniqueProviderCode($payload['provider_code']);

        $provider = Db::transaction(function () use ($payload) {
            if ((int) $payload['is_default'] === 1) {
                $this->clearDefaultProvider();
            }

            return $this->repository->create($payload);
        });

        $this->runtimeMirrorService->syncRuntimeMirror();

        return $provider;
    }

    public function updateById(mixed $id, array $data): mixed
    {
        $provider = $this->repository->findById($id);
        if (! $provider instanceof StorageProvider) {
            throw new BusinessException(ResultCode::NOT_FOUND, '存储账号不存在');
        }

        $payload = $this->normalizePayload($data);
        $this->ensureUniqueProviderCode($payload['provider_code'], (int) $id);

        $saved = Db::transaction(function () use ($id, $payload) {
            if ((int) $payload['is_default'] === 1) {
                $this->clearDefaultProvider((int) $id);
            }

            $saved = $this->repository->saveById($id, $payload);
            if (! $saved instanceof StorageProvider) {
                throw new BusinessException(ResultCode::NOT_FOUND, '存储账号不存在');
            }

            return $saved;
        });

        $this->runtimeMirrorService->syncRuntimeMirror();

        return $saved;
    }

    public function deleteById(mixed $id): int
    {
        $ids = array_map('intval', is_array($id) ? $id : [$id]);
        $ids = array_values(array_filter($ids, static fn (int $item) => $item > 0));

        if ($ids === []) {
            return 0;
        }

        if ($this->bucketRepository->countByProviderIds($ids) > 0) {
            throw new BusinessException(ResultCode::UNPROCESSABLE_ENTITY, '存在存储桶正在使用该账号，请先移除关联存储桶');
        }

        $deleted = $this->repository->deleteById($ids);
        $this->runtimeMirrorService->syncRuntimeMirror();

        return $deleted;
    }

    public function getEnabledOptions(): array
    {
        return $this->repository->getEnabledOptions();
    }

    private function ensureUniqueProviderCode(string $providerCode, ?int $ignoreId = null): void
    {
        $exists = $this->repository->findByProviderCode($providerCode);
        if ($exists !== null && (int) $exists->id !== $ignoreId) {
            throw new BusinessException(ResultCode::UNPROCESSABLE_ENTITY, '存储账号编码已存在');
        }
    }

    private function clearDefaultProvider(?int $ignoreId = null): void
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
            'provider_name' => trim((string) ($data['provider_name'] ?? '')),
            'provider_code' => strtolower(trim((string) ($data['provider_code'] ?? ''))),
            'vendor' => strtolower(trim((string) ($data['vendor'] ?? 'aliyun'))),
            'access_key' => trim((string) ($data['access_key'] ?? '')),
            'secret_key' => trim((string) ($data['secret_key'] ?? '')),
            'region' => $this->normalizeNullableString($data['region'] ?? null),
            'endpoint' => $this->normalizeNullableString($data['endpoint'] ?? null),
            'app_id' => $this->normalizeNullableString($data['app_id'] ?? null),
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
}
