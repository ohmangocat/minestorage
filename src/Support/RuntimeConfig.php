<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Support;

use App\Exception\BusinessException;
use App\Http\Common\ResultCode;
use Hyperf\Contract\ConfigInterface;
use Plugin\Xjlldw\SettingCenter\Support\Setting;

class RuntimeConfig
{
    public function __construct(protected readonly ConfigInterface $config)
    {
    }

    public function getNamespace(): string
    {
        return (string) $this->config->get('minestorage.runtime_namespace', 'plugin.minestorage.runtime');
    }

    public function isEnabled(): bool
    {
        return Setting::getBool($this->getNamespace(), 'enabled', false);
    }

    public function getVendor(): string
    {
        return trim(Setting::getString($this->getNamespace(), 'vendor', ''));
    }

    public function getAdapter(): string
    {
        $vendor = $this->getVendor();
        $fallback = (string) ($this->config->get(sprintf('minestorage.vendor_adapter_map.%s', $vendor)) ?? 'local');

        return trim(Setting::getString($this->getNamespace(), 'adapter', $fallback));
    }

    public function isReady(): bool
    {
        return $this->isEnabled()
            && $this->getProviderCode() !== ''
            && $this->getBucketName() !== '';
    }

    public function getProviderCode(): string
    {
        return trim(Setting::getString($this->getNamespace(), 'provider_code', ''));
    }

    public function getBucketName(): string
    {
        return trim(Setting::getString($this->getNamespace(), 'bucket_name', ''));
    }

    public function getUploadProfile(): array
    {
        return [
            'enabled' => $this->isEnabled(),
            'ready' => $this->isReady(),
            'vendor' => $this->getVendor(),
            'adapter' => $this->getAdapter(),
            'provider_id' => Setting::getInt($this->getNamespace(), 'provider_id', 0),
            'provider_code' => $this->getProviderCode(),
            'provider_name' => trim(Setting::getString($this->getNamespace(), 'provider_name', '')),
            'access_key' => trim(Setting::getString($this->getNamespace(), 'access_key', '')),
            'secret_key' => trim(Setting::getString($this->getNamespace(), 'secret_key', '')),
            'app_id' => trim(Setting::getString($this->getNamespace(), 'app_id', '')),
            'region' => trim(Setting::getString($this->getNamespace(), 'region', '')),
            'endpoint' => trim(Setting::getString($this->getNamespace(), 'endpoint', '')),
            'bucket_id' => Setting::getInt($this->getNamespace(), 'bucket_id', 0),
            'bucket_name' => $this->getBucketName(),
            'bucket_alias' => trim(Setting::getString($this->getNamespace(), 'bucket_alias', '')),
            'domain' => trim(Setting::getString($this->getNamespace(), 'domain', '')),
            'base_path' => trim(Setting::getString($this->getNamespace(), 'base_path', '')),
            'is_https' => Setting::getBool($this->getNamespace(), 'is_https', true),
            'is_private' => Setting::getBool($this->getNamespace(), 'is_private', false),
        ];
    }

    public function assertReady(): array
    {
        $profile = $this->getUploadProfile();
        if (! $profile['ready']) {
            throw new BusinessException(ResultCode::FAIL, '云存储运行时配置未准备完成，请先设置默认账号与默认存储桶');
        }

        return $profile;
    }
}
