<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage\Request;

use App\Http\Common\Request\Traits\NoAuthorizeTrait;
use Hyperf\Validation\Request\FormRequest;

class StorageTestUploadRequest extends FormRequest
{
    use NoAuthorizeTrait;

    public function rules(): array
    {
        return [
            'file' => ['required', 'file'],
        ];
    }

    public function attributes(): array
    {
        return [
            'file' => '测试文件',
        ];
    }
}
