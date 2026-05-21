<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id
 * @property int $provider_id
 * @property string $bucket_name
 * @property string $bucket_alias
 * @property string|null $domain
 * @property string|null $base_path
 * @property string|null $region
 * @property string|null $endpoint
 * @property int $is_https
 * @property int $is_private
 * @property int $status
 * @property int $is_default
 * @property int $sort
 * @property string|null $remark
 */
class StorageBucket extends Model
{
    protected ?string $table = 'minestorage_bucket';

    protected array $fillable = [
        'provider_id',
        'bucket_name',
        'bucket_alias',
        'domain',
        'base_path',
        'region',
        'endpoint',
        'is_https',
        'is_private',
        'status',
        'is_default',
        'sort',
        'remark',
        'created_by',
        'updated_by',
    ];

    protected array $casts = [
        'id' => 'integer',
        'provider_id' => 'integer',
        'is_https' => 'integer',
        'is_private' => 'integer',
        'status' => 'integer',
        'is_default' => 'integer',
        'sort' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];
}
