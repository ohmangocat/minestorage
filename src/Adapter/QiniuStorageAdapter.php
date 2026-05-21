<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Adapter;

class QiniuStorageAdapter extends AbstractStorageAdapter
{
    public function getVendor(): string
    {
        return 'qiniu';
    }

    public function getAdapterName(): string
    {
        return 'qiniu';
    }

    public function buildStorageOptions(array $profile): array
    {
        $publicHost = trim((string) (($profile['domain'] ?? '') !== '' ? $profile['domain'] : ($profile['endpoint'] ?? '')));

        return [
            'driver' => $profile['driver'],
            'accessKey' => (string) $profile['access_key'],
            'secretKey' => (string) $profile['secret_key'],
            'bucket' => (string) $profile['bucket_name'],
            'domain' => $publicHost,
            'schema' => $this->normalizeSchema($profile),
        ];
    }

    protected function buildFallbackUrl(array $profile, string $objectKey): string
    {
        $publicHost = $this->normalizePublicHost(
            (string) (($profile['domain'] ?? '') !== '' ? $profile['domain'] : ($profile['endpoint'] ?? '')),
            $profile
        );
        if ($publicHost === '') {
            return $objectKey;
        }

        return $publicHost
            . '/'
            . $objectKey;
    }
}
