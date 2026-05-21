<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Service;

use App\Exception\BusinessException;
use App\Http\Common\ResultCode;
use Hyperf\Contract\ConfigInterface;
use Hyperf\Database\Model\Model;
use Plugin\Xjlldw\Minestorage\Model\StorageBucket;
use Plugin\Xjlldw\Minestorage\Model\StorageProvider;
use Plugin\Xjlldw\Minestorage\Support\RuntimeConfig;

class StorageProfileService
{
    public function __construct(
        protected readonly RuntimeConfig $runtimeConfig,
        protected readonly ConfigInterface $config,
        protected readonly StorageBucketService $bucketService,
    ) {
    }

    public function getRuntimeUploadProfile(): array
    {
        $profile = $this->runtimeConfig->assertReady();
        return $this->normalizeProfile($profile);
    }

    public function getBucketUploadProfile(int $bucketId): array
    {
        $bucket = $this->bucketService->findById($bucketId);
        if (! $bucket instanceof StorageBucket) {
            throw new BusinessException(ResultCode::NOT_FOUND, '存储桶不存在');
        }

        $provider = $bucket->provider_id > 0 ? StorageProvider::query()->find($bucket->provider_id) : null;
        if (! $provider instanceof StorageProvider) {
            throw new BusinessException(ResultCode::NOT_FOUND, '存储账号不存在');
        }

        if ((int) $provider->status !== 1 || (int) $bucket->status !== 1) {
            throw new BusinessException(ResultCode::UNPROCESSABLE_ENTITY, '请先启用当前存储账号与存储桶');
        }

        return $this->normalizeProfile([
            'enabled' => true,
            'vendor' => (string) $provider->vendor,
            'provider_id' => (int) $provider->id,
            'provider_code' => (string) $provider->provider_code,
            'provider_name' => (string) $provider->provider_name,
            'access_key' => (string) $provider->access_key,
            'secret_key' => (string) $provider->secret_key,
            'app_id' => (string) ($provider->app_id ?? ''),
            'region' => (string) ($bucket->region ?: $provider->region ?: ''),
            'endpoint' => (string) ($bucket->endpoint ?: $provider->endpoint ?: ''),
            'bucket_id' => (int) $bucket->id,
            'bucket_name' => (string) $bucket->bucket_name,
            'bucket_alias' => (string) $bucket->bucket_alias,
            'domain' => (string) ($bucket->domain ?? ''),
            'base_path' => (string) ($bucket->base_path ?? ''),
            'is_https' => (int) $bucket->is_https === 1,
            'is_private' => (int) $bucket->is_private === 1,
        ]);
    }

    private function normalizeProfile(array $profile): array
    {
        $vendor = trim((string) ($profile['vendor'] ?? ''));
        $adapter = trim((string) ($profile['adapter'] ?? ''));
        if ($adapter === '') {
            $adapter = (string) ($this->config->get(sprintf('minestorage.vendor_adapter_map.%s', $vendor)) ?? 'local');
        }

        $driver = $this->config->get(sprintf('file.storage.%s.driver', $adapter));
        if (! is_string($driver) || $driver === '') {
            throw new BusinessException(ResultCode::UNPROCESSABLE_ENTITY, sprintf('未找到适配器 %s 的文件系统驱动配置', $adapter));
        }

        $normalized = [
            'enabled' => (bool) ($profile['enabled'] ?? false),
            'ready' => (bool) ($profile['ready'] ?? true),
            'vendor' => $vendor,
            'adapter' => $adapter,
            'driver' => $driver,
            'provider_id' => (int) ($profile['provider_id'] ?? 0),
            'provider_code' => trim((string) ($profile['provider_code'] ?? '')),
            'provider_name' => trim((string) ($profile['provider_name'] ?? '')),
            'access_key' => trim((string) ($profile['access_key'] ?? '')),
            'secret_key' => trim((string) ($profile['secret_key'] ?? '')),
            'app_id' => trim((string) ($profile['app_id'] ?? '')),
            'region' => trim((string) ($profile['region'] ?? '')),
            'endpoint' => trim((string) ($profile['endpoint'] ?? '')),
            'bucket_id' => (int) ($profile['bucket_id'] ?? 0),
            'bucket_name' => trim((string) ($profile['bucket_name'] ?? '')),
            'bucket_alias' => trim((string) ($profile['bucket_alias'] ?? '')),
            'domain' => trim((string) ($profile['domain'] ?? '')),
            'base_path' => $this->normalizeBasePath($profile['base_path'] ?? ''),
            'is_https' => (bool) ($profile['is_https'] ?? true),
            'is_private' => (bool) ($profile['is_private'] ?? false),
        ];

        $this->assertProfileRequirements($normalized);

        return $normalized;
    }

    private function normalizeBasePath(mixed $value): string
    {
        $basePath = trim((string) $value, '/');
        return $basePath === '' ? '' : $basePath . '/';
    }

    private function assertProfileRequirements(array $profile): void
    {
        if ($profile['vendor'] === '') {
            throw new BusinessException(ResultCode::UNPROCESSABLE_ENTITY, '未配置云厂商类型');
        }

        if ($profile['access_key'] === '' || $profile['secret_key'] === '') {
            throw new BusinessException(ResultCode::UNPROCESSABLE_ENTITY, '缺少存储账号 AccessKey 或 SecretKey');
        }

        if ($profile['bucket_name'] === '') {
            throw new BusinessException(ResultCode::UNPROCESSABLE_ENTITY, '缺少存储桶名称');
        }

        switch ($profile['vendor']) {
            case 'cos':
                if ($profile['region'] === '') {
                    throw new BusinessException(ResultCode::UNPROCESSABLE_ENTITY, '腾讯云 COS 缺少区域配置');
                }

                if ($profile['domain'] === '' && $profile['app_id'] === '') {
                    throw new BusinessException(ResultCode::UNPROCESSABLE_ENTITY, '腾讯云 COS 缺少 APP ID，无法生成默认访问地址');
                }
                break;
            case 'aliyun':
                if ($profile['domain'] === '' && $profile['endpoint'] === '') {
                    throw new BusinessException(ResultCode::UNPROCESSABLE_ENTITY, '阿里云 OSS 缺少访问域名或 Endpoint');
                }
                break;
            case 'qiniu':
                if ($profile['domain'] === '' && $profile['endpoint'] === '') {
                    throw new BusinessException(ResultCode::UNPROCESSABLE_ENTITY, '七牛云 Kodo 缺少访问域名或 Endpoint');
                }
                break;
            default:
                throw new BusinessException(ResultCode::UNPROCESSABLE_ENTITY, sprintf('暂不支持云厂商 %s', $profile['vendor']));
        }
    }
}
