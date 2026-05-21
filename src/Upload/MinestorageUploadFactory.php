<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Upload;

use Mine\Upload\Factory;
use Mine\Upload\Upload;
use Mine\Upload\UploadInterface;
use Plugin\Xjlldw\Minestorage\Service\StorageProfileService;
use Plugin\Xjlldw\Minestorage\Service\StorageUploadService;
use Plugin\Xjlldw\Minestorage\Support\RuntimeConfig;

class MinestorageUploadFactory implements UploadInterface
{
    public function __construct(
        protected readonly RuntimeConfig $runtimeConfig,
        protected readonly StorageProfileService $profileService,
        protected readonly StorageUploadService $uploadService,
        protected readonly Factory $fallbackFactory,
    ) {
    }

    public function upload(\SplFileInfo $fileInfo): Upload
    {
        if (! $this->runtimeConfig->isReady()) {
            return $this->fallbackFactory->upload($fileInfo);
        }

        $profile = $this->profileService->getRuntimeUploadProfile();
        return $this->uploadService->uploadByRuntimeProfile($profile, $fileInfo);
    }
}
