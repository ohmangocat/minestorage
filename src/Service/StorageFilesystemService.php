<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Service;

use Hyperf\Filesystem\FilesystemFactory;
use Hyperf\Filesystem\Version;
use League\Flysystem\Config;
use League\Flysystem\Filesystem;
use Plugin\Xjlldw\Minestorage\Contract\StorageAdapterInterface;

class StorageFilesystemService
{
    public function __construct(
        protected readonly FilesystemFactory $filesystemFactory,
        protected readonly StorageAdapterManager $adapterManager,
    ) {
    }

    public function buildFilesystem(array $profile): Filesystem
    {
        $adapter = $this->adapterManager->getAdapterByVendor($profile['vendor']);
        $storageOptions = $adapter->buildStorageOptions($profile);
        $options = [
            'storage' => [
                $adapter->getAdapterName() => $storageOptions,
            ],
        ];

        $filesystemAdapter = $this->filesystemFactory->getAdapter($options, $adapter->getAdapterName());
        if (Version::isV2()) {
            return new Filesystem($filesystemAdapter, $storageOptions);
        }

        return new Filesystem($filesystemAdapter, new Config($storageOptions));
    }

    public function buildObjectUrl(array $profile, string $objectKey): string
    {
        $adapter = $this->adapterManager->getAdapterByVendor($profile['vendor']);
        return $adapter->buildObjectUrl($profile, $objectKey);
    }
}
