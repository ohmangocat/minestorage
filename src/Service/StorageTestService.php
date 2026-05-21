<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Service;

use Hyperf\Contract\ConfigInterface;
use Symfony\Component\Finder\SplFileInfo;

class StorageTestService
{
    public function __construct(
        protected readonly StorageProfileService $profileService,
        protected readonly StorageFilesystemService $filesystemService,
        protected readonly StorageUploadService $uploadService,
        protected readonly ConfigInterface $config,
    ) {
    }

    public function testConnectionByBucketId(int $bucketId): array
    {
        $profile = $this->profileService->getBucketUploadProfile($bucketId);
        $filesystem = $this->filesystemService->buildFilesystem($profile);
        $objectKey = $this->buildProbeObjectKey($profile);

        $filesystem->write($objectKey, sprintf("minestorage connection probe\n%s\n", date('c')));
        $filesystem->delete($objectKey);

        return [
            'bucket_id' => $profile['bucket_id'],
            'bucket_name' => $profile['bucket_name'],
            'bucket_alias' => $profile['bucket_alias'],
            'provider_code' => $profile['provider_code'],
            'vendor' => $profile['vendor'],
            'adapter' => $profile['adapter'],
            'probe_object_key' => $objectKey,
            'message' => '连接测试成功，已完成写入与删除探针文件',
        ];
    }

    public function testUploadByBucketId(int $bucketId, SplFileInfo $fileInfo): array
    {
        $profile = $this->profileService->getBucketUploadProfile($bucketId);
        $directory = trim((string) $this->config->get('minestorage.test_upload_directory', '__minestorage/tests'), '/');
        $result = $this->uploadService->uploadByBucketProfile($profile, $fileInfo, $directory);

        return array_merge($result, [
            'bucket_id' => $profile['bucket_id'],
            'bucket_name' => $profile['bucket_name'],
            'bucket_alias' => $profile['bucket_alias'],
            'provider_code' => $profile['provider_code'],
            'vendor' => $profile['vendor'],
            'adapter' => $profile['adapter'],
            'message' => '测试上传成功',
        ]);
    }

    private function buildProbeObjectKey(array $profile): string
    {
        $basePath = trim((string) ($profile['base_path'] ?? ''), '/');
        $segments = [];
        if ($basePath !== '') {
            $segments[] = $basePath;
        }
        $segments[] = '__minestorage';
        $segments[] = 'probes';
        $segments[] = date('Ymd');
        $segments[] = sprintf('connection-%s.txt', uniqid());

        return implode('/', $segments);
    }
}
