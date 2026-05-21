<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Repository;

use App\Repository\IRepository;
use Hyperf\Collection\Collection;
use Hyperf\Collection\Arr;
use Hyperf\Database\Model\Builder;
use Plugin\Xjlldw\Minestorage\Model\StorageProvider;

/**
 * @extends IRepository<StorageProvider>
 */
class StorageProviderRepository extends IRepository
{
    public function __construct(protected StorageProvider $model)
    {
    }

    public function handleSearch(Builder $query, array $params): Builder
    {
        return $query
            ->when(
                Arr::get($params, 'keyword'),
                static fn (Builder $builder, $keyword) => $builder->where(static function (Builder $inner) use ($keyword) {
                    $inner->where('provider_name', 'like', '%' . $keyword . '%')
                        ->orWhere('provider_code', 'like', '%' . $keyword . '%')
                        ->orWhere('remark', 'like', '%' . $keyword . '%');
                })
            )
            ->when(
                Arr::has($params, 'vendor') && $params['vendor'] !== '' && $params['vendor'] !== null,
                static fn (Builder $builder) => $builder->where('vendor', (string) $params['vendor'])
            )
            ->when(
                Arr::has($params, 'status') && $params['status'] !== '' && $params['status'] !== null,
                static fn (Builder $builder) => $builder->where('status', (int) $params['status'])
            )
            ->orderByDesc('is_default')
            ->orderBy('sort')
            ->orderByDesc('id');
    }

    public function handleItems(Collection $items): Collection
    {
        return $items->map(function (StorageProvider $provider) {
            $data = $provider->toArray();
            $data['access_key_masked'] = $this->maskSecret((string) $provider->access_key);
            $data['secret_key_masked'] = $this->maskSecret((string) $provider->secret_key);
            unset($data['access_key'], $data['secret_key']);
            return $data;
        });
    }

    public function findByProviderCode(string $providerCode): ?StorageProvider
    {
        return $this->getQuery()->where('provider_code', trim($providerCode))->first();
    }

    public function getEnabledOptions(): array
    {
        return $this->getQuery()
            ->where('status', 1)
            ->orderByDesc('is_default')
            ->orderBy('sort')
            ->orderByDesc('id')
            ->get(['id', 'provider_name', 'provider_code', 'vendor', 'is_default'])
            ->map(fn (StorageProvider $provider) => [
                'id' => (int) $provider->id,
                'provider_name' => (string) $provider->provider_name,
                'provider_code' => (string) $provider->provider_code,
                'vendor' => (string) $provider->vendor,
                'is_default' => (int) $provider->is_default,
            ])
            ->toArray();
    }

    private function maskSecret(string $value): string
    {
        $length = mb_strlen($value);
        if ($length <= 4) {
            return str_repeat('*', max($length, 1));
        }

        return mb_substr($value, 0, 2) . str_repeat('*', max($length - 4, 1)) . mb_substr($value, -2);
    }
}
