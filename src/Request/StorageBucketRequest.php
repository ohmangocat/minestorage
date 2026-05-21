<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Request;

use App\Http\Common\Request\Traits\NoAuthorizeTrait;
use Hyperf\Validation\Request\FormRequest;

class StorageBucketRequest extends FormRequest
{
    use NoAuthorizeTrait;

    public function rules(): array
    {
        return [
            'provider_id' => ['required', 'integer', 'min:1'],
            'bucket_name' => ['required', 'string', 'max:100'],
            'bucket_alias' => ['required', 'string', 'max:100'],
            'domain' => ['nullable', 'string', 'max:255'],
            'base_path' => ['nullable', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:100'],
            'endpoint' => ['nullable', 'string', 'max:255'],
            'is_https' => ['nullable', 'integer', 'in:0,1'],
            'is_private' => ['nullable', 'integer', 'in:0,1'],
            'status' => ['required', 'integer', 'in:1,2'],
            'is_default' => ['nullable', 'integer', 'in:0,1'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'remark' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'provider_id' => '存储账号',
            'bucket_name' => '存储桶名称',
            'bucket_alias' => '存储桶别名',
            'domain' => '访问域名',
            'base_path' => '根目录',
            'region' => '区域',
            'endpoint' => '节点',
            'is_https' => 'HTTPS 访问',
            'is_private' => '私有读写',
            'status' => '状态',
            'is_default' => '默认存储桶',
            'sort' => '排序',
            'remark' => '备注',
        ];
    }
}
