<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Service;

use App\Exception\BusinessException;
use App\Http\Common\ResultCode;
use Plugin\Xjlldw\Minestorage\Contract\StorageAdapterInterface;
use Plugin\Xjlldw\Minestorage\Adapter\AliyunStorageAdapter;
use Plugin\Xjlldw\Minestorage\Adapter\CosStorageAdapter;
use Plugin\Xjlldw\Minestorage\Adapter\QiniuStorageAdapter;

class StorageAdapterManager
{
    public function __construct(
        protected readonly AliyunStorageAdapter $aliyunAdapter,
        protected readonly CosStorageAdapter $cosAdapter,
        protected readonly QiniuStorageAdapter $qiniuAdapter,
    ) {
    }

    public function getAdapterByVendor(string $vendor): StorageAdapterInterface
    {
        foreach ([
            $this->aliyunAdapter,
            $this->cosAdapter,
            $this->qiniuAdapter,
        ] as $adapter) {
            if ($adapter->getVendor() === $vendor) {
                return $adapter;
            }
        }

        throw new BusinessException(ResultCode::UNPROCESSABLE_ENTITY, sprintf('暂不支持云厂商 %s', $vendor));
    }
}
