<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Adapter;

use Plugin\Xjlldw\Minestorage\Contract\StorageAdapterInterface;

abstract class AbstractStorageAdapter implements StorageAdapterInterface
{
    public function buildObjectUrl(array $profile, string $objectKey): string
    {
        $objectKey = ltrim($objectKey, '/');
        $domain = $this->normalizePublicHost((string) ($profile['domain'] ?? ''), $profile);
        if ($domain !== '') {
            return $domain . '/' . $objectKey;
        }

        return $this->buildFallbackUrl($profile, $objectKey);
    }

    abstract protected function buildFallbackUrl(array $profile, string $objectKey): string;

    protected function normalizeSchema(array $profile): string
    {
        return (int) ($profile['is_https'] ?? 1) === 1 ? 'https://' : 'http://';
    }

    protected function normalizeEndpoint(array $profile): string
    {
        $endpoint = trim((string) ($profile['endpoint'] ?? ''));
        if ($endpoint === '') {
            return '';
        }

        $endpoint = (string) preg_replace('#^https?://#i', '', $endpoint);
        return trim($endpoint, '/');
    }

    protected function normalizePublicHost(string $value, array $profile): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        if (! preg_match('#^https?://#i', $value)) {
            $value = $this->normalizeSchema($profile) . ltrim($value, '/');
        }

        return rtrim($value, '/');
    }
}
