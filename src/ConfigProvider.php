<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage;

use Mine\Upload\UploadInterface;
use Plugin\Xjlldw\Minestorage\Upload\MinestorageUploadFactory;

class ConfigProvider
{
    public function __invoke(): array
    {
        return [
            'annotations' => [
                'scan' => [
                    'paths' => [
                        __DIR__,
                    ],
                ],
            ],
            'minestorage' => [
                'runtime_namespace' => 'plugin.minestorage.runtime',
                'vendor_adapter_map' => [
                    'aliyun' => 'oss',
                    'cos' => 'cos',
                    'qiniu' => 'qiniu',
                ],
                'vendors' => [
                    'aliyun' => [
                        'label' => '阿里云 OSS',
                    ],
                    'cos' => [
                        'label' => '腾讯云 COS',
                    ],
                    'qiniu' => [
                        'label' => '七牛云 Kodo',
                    ],
                ],
                'test_upload_directory' => '__minestorage/tests',
            ],
            'dependencies' => [
                UploadInterface::class => MinestorageUploadFactory::class,
            ],
        ];
    }
}
