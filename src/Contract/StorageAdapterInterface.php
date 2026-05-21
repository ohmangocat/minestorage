<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Contract;

interface StorageAdapterInterface
{
    public function getVendor(): string;

    public function getAdapterName(): string;

    public function buildStorageOptions(array $profile): array;

    public function buildObjectUrl(array $profile, string $objectKey): string;
}
