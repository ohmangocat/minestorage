<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Adapter;

class AliyunStorageAdapter extends AbstractStorageAdapter
{
    public function getVendor(): string
    {
        return 'aliyun';
    }

    public function getAdapterName(): string
    {
        return 'oss';
    }

    public function buildStorageOptions(array $profile): array
    {
        return [
            'driver' => $profile['driver'],
            'accessId' => (string) $profile['access_key'],
            'accessSecret' => (string) $profile['secret_key'],
            'bucket' => (string) $profile['bucket_name'],
            'endpoint' => (string) $profile['endpoint'],
            'domain' => (string) ($profile['domain'] ?? ''),
            'schema' => $this->normalizeSchema($profile),
            'isCName' => trim((string) ($profile['domain'] ?? '')) !== '',
        ];
    }

    protected function buildFallbackUrl(array $profile, string $objectKey): string
    {
        $endpoint = $this->normalizeEndpoint($profile);
        if ($endpoint === '') {
            return $objectKey;
        }

        if (str_starts_with($endpoint, (string) $profile['bucket_name'] . '.')) {
            return $this->normalizeSchema($profile)
                . $endpoint
                . '/'
                . $objectKey;
        }

        return $this->normalizeSchema($profile)
            . (string) $profile['bucket_name']
            . '.'
            . ltrim($endpoint, '.')
            . '/'
            . $objectKey;
    }
}
