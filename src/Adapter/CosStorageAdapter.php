<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Adapter;

class CosStorageAdapter extends AbstractStorageAdapter
{
    public function getVendor(): string
    {
        return 'cos';
    }

    public function getAdapterName(): string
    {
        return 'cos';
    }

    public function buildStorageOptions(array $profile): array
    {
        return [
            'driver' => $profile['driver'],
            'region' => (string) $profile['region'],
            'domain' => (string) ($profile['domain'] ?? ''),
            'schema' => $this->normalizeSchema($profile),
            'app_id' => (string) ($profile['app_id'] ?? ''),
            'secret_id' => (string) $profile['access_key'],
            'secret_key' => (string) $profile['secret_key'],
            'bucket' => (string) $profile['bucket_name'],
            'read_from_cdn' => trim((string) ($profile['domain'] ?? '')) !== '',
            'signed_url' => (int) ($profile['is_private'] ?? 0) === 1,
        ];
    }

    protected function buildFallbackUrl(array $profile, string $objectKey): string
    {
        $bucketHost = $this->buildBucketHost($profile);
        $endpoint = $this->normalizeEndpoint($profile);
        if ($endpoint !== '') {
            if (str_starts_with($endpoint, $bucketHost . '.') || str_starts_with($endpoint, (string) $profile['bucket_name'] . '.')) {
                return $this->normalizeSchema($profile)
                    . $endpoint
                    . '/'
                    . $objectKey;
            }

            return $this->normalizeSchema($profile)
                . $bucketHost
                . '.'
                . ltrim($endpoint, '.')
                . '/'
                . $objectKey;
        }

        $region = trim((string) ($profile['region'] ?? ''));
        if ($region === '') {
            return $objectKey;
        }

        return $this->normalizeSchema($profile)
            . $bucketHost
            . '.cos.'
            . $region
            . '.myqcloud.com/'
            . $objectKey;
    }

    private function buildBucketHost(array $profile): string
    {
        $bucketName = trim((string) ($profile['bucket_name'] ?? ''));
        $appId = trim((string) ($profile['app_id'] ?? ''));

        return $appId === '' ? $bucketName : sprintf('%s-%s', $bucketName, $appId);
    }
}
