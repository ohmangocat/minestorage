<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Service;

use Plugin\Xjlldw\Minestorage\Repository\StorageBucketRepository;
use Plugin\Xjlldw\Minestorage\Repository\StorageProviderRepository;
use Plugin\Xjlldw\Minestorage\Support\RuntimeConfig;

class DashboardService
{
    protected const VENDORS = ['aliyun', 'cos', 'qiniu'];

    public function __construct(
        protected readonly StorageProviderRepository $providerRepository,
        protected readonly StorageBucketRepository $bucketRepository,
        protected readonly RuntimeConfig $runtimeConfig,
    ) {
    }

    public function getSummary(): array
    {
        $providerList = $this->providerRepository->list()->values();
        $bucketList = $this->bucketRepository->list()->values();

        $defaultProvider = $providerList->firstWhere('is_default', 1);
        $defaultBucket = $bucketList->firstWhere('is_default', 1);

        $enabledVendors = $providerList
            ->where('status', 1)
            ->pluck('vendor')
            ->unique()
            ->values()
            ->toArray();

        $vendorSummaries = [];
        foreach (self::VENDORS as $vendor) {
            $vendorProviders = $providerList->where('vendor', $vendor)->values();
            $vendorBuckets = $bucketList->where('vendor', $vendor)->values();
            $vendorDefaultProvider = $vendorProviders->firstWhere('is_default', 1);
            $vendorDefaultBucket = $vendorBuckets->firstWhere('is_default', 1);

            $vendorSummaries[] = [
                'vendor' => $vendor,
                'provider_total' => $vendorProviders->count(),
                'provider_enabled_total' => $vendorProviders->where('status', 1)->count(),
                'bucket_total' => $vendorBuckets->count(),
                'bucket_enabled_total' => $vendorBuckets->where('status', 1)->count(),
                'default_provider_name' => $vendorDefaultProvider['provider_name'] ?? null,
                'default_bucket_alias' => $vendorDefaultBucket['bucket_alias'] ?? null,
                'ready' => $vendorDefaultProvider !== null
                    && $vendorDefaultBucket !== null
                    && (int) ($vendorDefaultProvider['status'] ?? 0) === 1
                    && (int) ($vendorDefaultBucket['status'] ?? 0) === 1,
            ];
        }

        return [
            'provider_total' => $providerList->count(),
            'provider_enabled_total' => $providerList->where('status', 1)->count(),
            'bucket_total' => $bucketList->count(),
            'bucket_enabled_total' => $bucketList->where('status', 1)->count(),
            'default_provider' => $defaultProvider,
            'default_bucket' => $defaultBucket,
            'enabled_vendors' => $enabledVendors,
            'vendor_summaries' => $vendorSummaries,
            'runtime_namespace' => $this->runtimeConfig->getNamespace(),
            'runtime_profile' => $this->runtimeConfig->getUploadProfile(),
            'ready' => $defaultProvider !== null && $defaultBucket !== null
                && (int) ($defaultProvider['status'] ?? 0) === 1
                && (int) ($defaultBucket['status'] ?? 0) === 1,
        ];
    }
}
