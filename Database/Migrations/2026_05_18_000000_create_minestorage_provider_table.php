<?php

declare(strict_types=1);

use Hyperf\Database\Migrations\Migration;
use Hyperf\Database\Schema\Blueprint;
use Hyperf\Database\Schema\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('minestorage_provider', static function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('provider_name', 100)->comment('账号名称');
            $table->string('provider_code', 50)->comment('账号编码');
            $table->string('vendor', 20)->comment('云厂商 aliyun/cos/qiniu');
            $table->string('access_key', 200)->comment('AccessKey');
            $table->string('secret_key', 255)->comment('SecretKey');
            $table->string('region', 100)->nullable()->comment('默认区域');
            $table->string('endpoint', 255)->nullable()->comment('默认节点');
            $table->string('app_id', 64)->nullable()->comment('APP ID，主要用于 COS');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态 1启用 2停用');
            $table->unsignedTinyInteger('is_default')->default(0)->comment('是否默认账号 1是 0否');
            $table->integer('sort')->default(0)->comment('排序');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->unsignedBigInteger('created_by')->default(0)->comment('创建人');
            $table->unsignedBigInteger('updated_by')->default(0)->comment('更新人');
            $table->datetimes();
            $table->unique(['provider_code'], 'uniq_minestorage_provider_code');
            $table->index(['vendor', 'status', 'is_default', 'sort'], 'idx_minestorage_provider_vendor_status_default_sort');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minestorage_provider');
    }
};
