<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Repository;

use App\Repository\IRepository;
use Hyperf\Collection\Arr;
use Hyperf\Database\Model\Builder;
use Plugin\Xjlldw\Minestorage\Model\StorageBucket;

/**
 * @extends IRepository<StorageBucket>
 */
class StorageBucketRepository extends IRepository
{
    public function __construct(protected StorageBucket $model)
    {
    }

    public function handleSearch(Builder $query, array $params): Builder
    {
        return $query
            ->leftJoin('minestorage_provider as provider', 'provider.id', '=', 'minestorage_bucket.provider_id')
            ->select([
                'minestorage_bucket.*',
                'provider.provider_name',
                'provider.provider_code',
                'provider.vendor',
            ])
            ->when(
                Arr::get($params, 'keyword'),
                static fn (Builder $builder, $keyword) => $builder->where(static function (Builder $inner) use ($keyword) {
                    $inner->where('minestorage_bucket.bucket_name', 'like', '%' . $keyword . '%')
                        ->orWhere('minestorage_bucket.bucket_alias', 'like', '%' . $keyword . '%')
                        ->orWhere('provider.provider_name', 'like', '%' . $keyword . '%')
                        ->orWhere('provider.provider_code', 'like', '%' . $keyword . '%');
                })
            )
            ->when(
                Arr::has($params, 'provider_id') && $params['provider_id'] !== '' && $params['provider_id'] !== null,
                static fn (Builder $builder) => $builder->where('minestorage_bucket.provider_id', (int) $params['provider_id'])
            )
            ->when(
                Arr::has($params, 'vendor') && $params['vendor'] !== '' && $params['vendor'] !== null,
                static fn (Builder $builder) => $builder->where('provider.vendor', (string) $params['vendor'])
            )
            ->when(
                Arr::has($params, 'status') && $params['status'] !== '' && $params['status'] !== null,
                static fn (Builder $builder) => $builder->where('minestorage_bucket.status', (int) $params['status'])
            )
            ->orderByDesc('minestorage_bucket.is_default')
            ->orderBy('minestorage_bucket.sort')
            ->orderByDesc('minestorage_bucket.id');
    }

    public function findByProviderAndBucketName(int $providerId, string $bucketName): ?StorageBucket
    {
        return $this->getQuery()
            ->where('provider_id', $providerId)
            ->where('bucket_name', trim($bucketName))
            ->first();
    }

    public function countByProviderIds(array $providerIds): int
    {
        if ($providerIds === []) {
            return 0;
        }

        return $this->getQuery()->whereIn('provider_id', $providerIds)->count();
    }
}
