<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Service;

use Hyperf\Contract\ConfigInterface;
use Hyperf\Database\Schema\Schema;
use Hyperf\DbConnection\Db;
use Plugin\Xjlldw\Minestorage\Model\StorageBucket;
use Plugin\Xjlldw\Minestorage\Model\StorageProvider;
use Plugin\Xjlldw\Minestorage\Repository\StorageBucketRepository;
use Plugin\Xjlldw\Minestorage\Repository\StorageProviderRepository;
use Plugin\Xjlldw\SettingCenter\Repository\ConfigRepository;
use Plugin\Xjlldw\SettingCenter\Support\ConfigNamespaceCache;
use Plugin\Xjlldw\SettingCenter\Support\ConfigValueResolver;

class RuntimeMirrorService
{
    public function __construct(
        protected readonly StorageProviderRepository $providerRepository,
        protected readonly StorageBucketRepository $bucketRepository,
        protected readonly ConfigRepository $configRepository,
        protected readonly ConfigNamespaceCache $namespaceCache,
        protected readonly ConfigValueResolver $valueResolver,
        protected readonly ConfigInterface $config,
    ) {
    }

    public function syncRuntimeMirror(): void
    {
        if (! $this->settingCenterTablesReady()) {
            return;
        }

        $runtimeSnapshot = $this->buildRuntimeSnapshot();
        foreach ($this->getRuntimeDefinitions() as $definition) {
            $payload = [
                'namespace' => $this->getRuntimeNamespace(),
                'namespace_name' => '云存储运行时镜像',
                'namespace_description' => 'minestorage 当前默认账号与默认存储桶的运行时镜像',
                'namespace_status' => 1,
                'namespace_sort' => 0,
                'config_key' => $definition['config_key'],
                'name' => $definition['name'],
                'value_type' => $definition['value_type'],
                'value' => $this->normalizeStoredValue($definition['value_type'], $runtimeSnapshot[$definition['config_key']] ?? null),
                'default_value' => $this->normalizeStoredValue($definition['value_type'], $definition['default_value'] ?? null),
                'description' => $definition['description'],
                'remark' => $definition['remark'],
                'status' => 1,
                'sort' => $definition['sort'],
                'created_by' => 0,
                'updated_by' => 0,
            ];

            $existing = $this->configRepository->findByNamespaceAndKey($this->getRuntimeNamespace(), $definition['config_key'], null, null);
            if ($existing !== null) {
                $this->configRepository->saveById((int) $existing->id, $payload);
                continue;
            }

            $this->configRepository->create($payload);
        }

        $this->namespaceCache->forgetNamespace($this->getRuntimeNamespace());
    }

    public function clearRuntimeMirror(): void
    {
        if (! $this->settingCenterTablesReady()) {
            return;
        }

        Db::transaction(function () {
            $namespace = Db::table('setting_center_namespace')
                ->where('namespace', $this->getRuntimeNamespace())
                ->first();

            if (! $namespace) {
                return;
            }

            $templateIds = Db::table('setting_center_config_template')
                ->where('namespace_id', $namespace->id)
                ->pluck('id')
                ->map(static fn ($id) => (int) $id)
                ->toArray();

            if ($templateIds !== []) {
                Db::table('setting_center_config_history')->whereIn('template_id', $templateIds)->delete();
                Db::table('setting_center_config_value')->whereIn('template_id', $templateIds)->delete();
                Db::table('setting_center_config_template')->whereIn('id', $templateIds)->delete();
            }

            Db::table('setting_center_config_category')->where('namespace_id', $namespace->id)->delete();
            Db::table('setting_center_namespace')->where('id', $namespace->id)->delete();
        });

        $this->namespaceCache->forgetNamespace($this->getRuntimeNamespace());
    }

    public function buildRuntimeSnapshot(): array
    {
        if (! $this->minestorageTablesReady()) {
            return $this->getEmptyRuntimeSnapshot();
        }

        $defaultBucket = $this->findDefaultBucket();
        $defaultProvider = $this->resolveActiveProvider($defaultBucket);
        $enabled = $defaultProvider instanceof StorageProvider
            && $defaultBucket instanceof StorageBucket
            && (int) $defaultProvider->status === 1
            && (int) $defaultBucket->status === 1;

        $vendor = $defaultProvider?->vendor ?? '';

        return [
            'enabled' => $enabled,
            'vendor' => $vendor,
            'adapter' => $this->resolveAdapterName($vendor),
            'provider_id' => (int) ($defaultProvider?->id ?? 0),
            'provider_code' => (string) ($defaultProvider?->provider_code ?? ''),
            'provider_name' => (string) ($defaultProvider?->provider_name ?? ''),
            'access_key' => $defaultProvider?->access_key,
            'secret_key' => $defaultProvider?->secret_key,
            'app_id' => $defaultProvider?->app_id,
            'region' => (string) ($defaultBucket?->region ?: $defaultProvider?->region ?: ''),
            'endpoint' => (string) ($defaultBucket?->endpoint ?: $defaultProvider?->endpoint ?: ''),
            'bucket_id' => (int) ($defaultBucket?->id ?? 0),
            'bucket_name' => (string) ($defaultBucket?->bucket_name ?? ''),
            'bucket_alias' => (string) ($defaultBucket?->bucket_alias ?? ''),
            'domain' => (string) ($defaultBucket?->domain ?? ''),
            'base_path' => (string) ($defaultBucket?->base_path ?? ''),
            'is_https' => (int) ($defaultBucket?->is_https ?? 1) === 1,
            'is_private' => (int) ($defaultBucket?->is_private ?? 0) === 1,
        ];
    }

    private function settingCenterTablesReady(): bool
    {
        foreach ([
            'setting_center_namespace',
            'setting_center_config_template',
            'setting_center_config_value',
            'setting_center_config_history',
            'setting_center_config_category',
        ] as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return true;
    }

    private function minestorageTablesReady(): bool
    {
        foreach ([
            'minestorage_provider',
            'minestorage_bucket',
        ] as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return true;
    }

    private function getRuntimeNamespace(): string
    {
        return (string) $this->config->get('minestorage.runtime_namespace', 'plugin.minestorage.runtime');
    }

    private function normalizeStoredValue(string $valueType, mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        if ($value === '' && $valueType === 'sensitive') {
            return null;
        }

        return $this->valueResolver->castConfiguredValue($valueType, $value);
    }

    private function findDefaultBucket(): ?StorageBucket
    {
        /** @var null|StorageBucket $bucket */
        $bucket = $this->bucketRepository->getQuery()
            ->where('is_default', 1)
            ->orderByDesc('status')
            ->orderByDesc('id')
            ->first();

        return $bucket;
    }

    private function resolveActiveProvider(?StorageBucket $defaultBucket): ?StorageProvider
    {
        if ($defaultBucket instanceof StorageBucket) {
            $provider = $this->providerRepository->findById((int) $defaultBucket->provider_id);
            if ($provider instanceof StorageProvider) {
                return $provider;
            }
        }

        /** @var null|StorageProvider $provider */
        $provider = $this->providerRepository->getQuery()
            ->where('is_default', 1)
            ->orderByDesc('status')
            ->orderByDesc('id')
            ->first();

        return $provider;
    }

    private function resolveAdapterName(string $vendor): string
    {
        return (string) ($this->config->get(sprintf('minestorage.vendor_adapter_map.%s', $vendor)) ?? 'local');
    }

    private function getRuntimeDefinitions(): array
    {
        return [
            ['config_key' => 'enabled', 'name' => '运行时就绪开关', 'value_type' => 'boolean', 'default_value' => false, 'description' => '默认账号与默认存储桶都准备完成后自动置为 true', 'remark' => '供上传链路判断云存储是否可接管', 'sort' => 10],
            ['config_key' => 'vendor', 'name' => '当前云厂商', 'value_type' => 'string', 'default_value' => '', 'description' => '当前默认存储桶对应的云厂商', 'remark' => '可选 aliyun、cos、qiniu', 'sort' => 20],
            ['config_key' => 'adapter', 'name' => '当前适配器', 'value_type' => 'string', 'default_value' => 'local', 'description' => '后续上传监听器切换时读取的目标适配器名称', 'remark' => '默认按 vendor_adapter_map 自动计算', 'sort' => 30],
            ['config_key' => 'provider_id', 'name' => '当前账号 ID', 'value_type' => 'integer', 'default_value' => 0, 'description' => '当前默认账号的主键 ID', 'remark' => '供后续运行时定位账号记录', 'sort' => 40],
            ['config_key' => 'provider_code', 'name' => '当前账号编码', 'value_type' => 'string', 'default_value' => '', 'description' => '当前默认账号编码', 'remark' => '推荐作为上传日志与追踪的稳定标识', 'sort' => 50],
            ['config_key' => 'provider_name', 'name' => '当前账号名称', 'value_type' => 'string', 'default_value' => '', 'description' => '当前默认账号名称', 'remark' => '用于后台展示', 'sort' => 60],
            ['config_key' => 'access_key', 'name' => '当前 AccessKey', 'value_type' => 'sensitive', 'default_value' => null, 'description' => '当前默认账号的 AccessKey / SecretId', 'remark' => '敏感值，仅供运行时读取', 'sort' => 70],
            ['config_key' => 'secret_key', 'name' => '当前 SecretKey', 'value_type' => 'sensitive', 'default_value' => null, 'description' => '当前默认账号的 SecretKey', 'remark' => '敏感值，仅供运行时读取', 'sort' => 80],
            ['config_key' => 'app_id', 'name' => '当前 APP ID', 'value_type' => 'string', 'default_value' => '', 'description' => '腾讯云 COS 等厂商的附加应用 ID', 'remark' => '无值时留空', 'sort' => 90],
            ['config_key' => 'region', 'name' => '当前区域', 'value_type' => 'string', 'default_value' => '', 'description' => '当前默认桶实际使用的区域', 'remark' => '优先取桶配置，其次取账号默认区域', 'sort' => 100],
            ['config_key' => 'endpoint', 'name' => '当前节点', 'value_type' => 'string', 'default_value' => '', 'description' => '当前默认桶实际使用的节点', 'remark' => '优先取桶配置，其次取账号默认节点', 'sort' => 110],
            ['config_key' => 'bucket_id', 'name' => '当前存储桶 ID', 'value_type' => 'integer', 'default_value' => 0, 'description' => '当前默认存储桶主键 ID', 'remark' => '供后续上传链路记录存储来源', 'sort' => 120],
            ['config_key' => 'bucket_name', 'name' => '当前存储桶名称', 'value_type' => 'string', 'default_value' => '', 'description' => '当前默认存储桶名称', 'remark' => '用于上传 SDK 调用', 'sort' => 130],
            ['config_key' => 'bucket_alias', 'name' => '当前存储桶别名', 'value_type' => 'string', 'default_value' => '', 'description' => '当前默认存储桶别名', 'remark' => '用于后台展示', 'sort' => 140],
            ['config_key' => 'domain', 'name' => '当前访问域名', 'value_type' => 'string', 'default_value' => '', 'description' => '当前默认存储桶访问域名', 'remark' => '可用于生成附件外链 URL', 'sort' => 150],
            ['config_key' => 'base_path', 'name' => '当前根目录', 'value_type' => 'string', 'default_value' => '', 'description' => '当前默认存储桶上传根目录', 'remark' => '后续上传时可自动拼接对象路径', 'sort' => 160],
            ['config_key' => 'is_https', 'name' => '是否强制 HTTPS', 'value_type' => 'boolean', 'default_value' => true, 'description' => '当前默认存储桶是否强制使用 HTTPS', 'remark' => '用于 URL 组装', 'sort' => 170],
            ['config_key' => 'is_private', 'name' => '是否私有读写', 'value_type' => 'boolean', 'default_value' => false, 'description' => '当前默认存储桶是否为私有读写', 'remark' => '后续可用于签名下载与访问控制', 'sort' => 180],
        ];
    }

    private function getEmptyRuntimeSnapshot(): array
    {
        return [
            'enabled' => false,
            'vendor' => '',
            'adapter' => 'local',
            'provider_id' => 0,
            'provider_code' => '',
            'provider_name' => '',
            'access_key' => null,
            'secret_key' => null,
            'app_id' => '',
            'region' => '',
            'endpoint' => '',
            'bucket_id' => 0,
            'bucket_name' => '',
            'bucket_alias' => '',
            'domain' => '',
            'base_path' => '',
            'is_https' => true,
            'is_private' => false,
        ];
    }
}
