<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id
 * @property string $provider_name
 * @property string $provider_code
 * @property string $vendor
 * @property string $access_key
 * @property string $secret_key
 * @property string|null $region
 * @property string|null $endpoint
 * @property string|null $app_id
 * @property int $status
 * @property int $is_default
 * @property int $sort
 * @property string|null $remark
 */
class StorageProvider extends Model
{
    protected ?string $table = 'minestorage_provider';

    protected array $fillable = [
        'provider_name',
        'provider_code',
        'vendor',
        'access_key',
        'secret_key',
        'region',
        'endpoint',
        'app_id',
        'status',
        'is_default',
        'sort',
        'remark',
        'created_by',
        'updated_by',
    ];

    protected array $casts = [
        'id' => 'integer',
        'status' => 'integer',
        'is_default' => 'integer',
        'sort' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];
}
