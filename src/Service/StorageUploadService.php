<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Service;

use App\Exception\BusinessException;
use App\Http\Common\ResultCode;
use Hyperf\Stringable\Str;
use Mine\Upload\Upload;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Finder\SplFileInfo;

class StorageUploadService
{
    public function __construct(
        protected readonly StorageFilesystemService $filesystemService,
    ) {
    }

    public function uploadByRuntimeProfile(array $profile, SplFileInfo $fileInfo): Upload
    {
        return $this->upload($profile, $fileInfo);
    }

    public function uploadByBucketProfile(array $profile, SplFileInfo $fileInfo, ?string $directory = null): array
    {
        $upload = $this->upload($profile, $fileInfo, $directory);

        return [
            'storage_mode' => $upload->getStorageMode(),
            'object_name' => $upload->getObjectName(),
            'storage_path' => $upload->getStoragePath(),
            'object_key' => trim($upload->getStoragePath(), '/') . '/' . $upload->getObjectName(),
            'url' => $upload->getUrl(),
            'mime_type' => $upload->getMimeType(),
            'suffix' => $upload->getSuffix(),
            'size_byte' => $upload->getSizeByte(),
        ];
    }

    private function upload(array $profile, SplFileInfo $fileInfo, ?string $directory = null): Upload
    {
        $filesystem = $this->filesystemService->buildFilesystem($profile);
        $storagePath = $this->buildStoragePath($profile['base_path'] ?? '', $directory);
        $filename = $this->generateObjectName($fileInfo);
        $objectKey = ltrim($storagePath . '/' . $filename, '/');
        $realPath = $fileInfo->getRealPath();
        $contents = file_get_contents($realPath);
        if ($contents === false) {
            throw new BusinessException(ResultCode::FAIL, '读取待上传文件失败');
        }
        $mimeType = (string) (mime_content_type($realPath) ?: 'application/octet-stream');
        $hash = (string) (md5_file($realPath) ?: '');
        $size = (int) $fileInfo->getSize();

        try {
            $filesystem->write($objectKey, $contents);
        } finally {
            @unlink($realPath);
        }

        return new Upload(
            (string) $profile['adapter'],
            $filename,
            $mimeType,
            $storagePath,
            $hash,
            Str::lower($fileInfo->getExtension()),
            $size,
            $size,
            $this->filesystemService->buildObjectUrl($profile, $objectKey)
        );
    }

    private function buildStoragePath(string $basePath, ?string $directory = null): string
    {
        $segments = [];
        $normalizedBasePath = trim($basePath, '/');
        if ($normalizedBasePath !== '') {
            $segments[] = $normalizedBasePath;
        }

        $normalizedDirectory = trim((string) $directory, '/');
        $segments[] = $normalizedDirectory !== '' ? $normalizedDirectory : date('Y-m-d');

        return implode('/', $segments);
    }

    private function generateObjectName(SplFileInfo $fileInfo): string
    {
        $extension = Str::lower($fileInfo->getExtension());
        return $extension === ''
            ? Uuid::uuid4()->toString()
            : Uuid::uuid4()->toString() . '.' . $extension;
    }
}
