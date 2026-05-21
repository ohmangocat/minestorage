<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Request;

use App\Http\Common\Request\Traits\NoAuthorizeTrait;
use Hyperf\Validation\Request\FormRequest;

class StorageProviderRequest extends FormRequest
{
    use NoAuthorizeTrait;

    public function rules(): array
    {
        return [
            'provider_name' => ['required', 'string', 'max:100'],
            'provider_code' => ['required', 'string', 'max:50', 'regex:/^[a-z][a-z0-9_\\-]{1,49}$/'],
            'vendor' => ['required', 'string', 'in:aliyun,cos,qiniu'],
            'access_key' => ['required', 'string', 'max:200'],
            'secret_key' => ['required', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:100'],
            'endpoint' => ['nullable', 'string', 'max:255'],
            'app_id' => ['nullable', 'string', 'max:64'],
            'status' => ['required', 'integer', 'in:1,2'],
            'is_default' => ['nullable', 'integer', 'in:0,1'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'remark' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'provider_name' => '账号名称',
            'provider_code' => '账号编码',
            'vendor' => '云厂商',
            'access_key' => 'AccessKey',
            'secret_key' => 'SecretKey',
            'region' => '默认区域',
            'endpoint' => '默认节点',
            'app_id' => 'APP ID',
            'status' => '状态',
            'is_default' => '默认账号',
            'sort' => '排序',
            'remark' => '备注',
        ];
    }
}
