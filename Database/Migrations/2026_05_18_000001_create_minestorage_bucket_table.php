<?php

declare(strict_types=1);

use Hyperf\Database\Migrations\Migration;
use Hyperf\Database\Schema\Blueprint;
use Hyperf\Database\Schema\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('minestorage_bucket', static function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('provider_id')->comment('所属账号 ID');
            $table->string('bucket_name', 100)->comment('存储桶名称');
            $table->string('bucket_alias', 100)->comment('存储桶别名');
            $table->string('domain', 255)->nullable()->comment('自定义访问域名');
            $table->string('base_path', 255)->nullable()->comment('上传根目录');
            $table->string('region', 100)->nullable()->comment('区域');
            $table->string('endpoint', 255)->nullable()->comment('节点');
            $table->unsignedTinyInteger('is_https')->default(1)->comment('是否启用 HTTPS');
            $table->unsignedTinyInteger('is_private')->default(0)->comment('是否私有读写');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态 1启用 2停用');
            $table->unsignedTinyInteger('is_default')->default(0)->comment('是否默认存储桶 1是 0否');
            $table->integer('sort')->default(0)->comment('排序');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->unsignedBigInteger('created_by')->default(0)->comment('创建人');
            $table->unsignedBigInteger('updated_by')->default(0)->comment('更新人');
            $table->datetimes();
            $table->unique(['provider_id', 'bucket_name'], 'uniq_minestorage_bucket_provider_name');
            $table->index(['provider_id', 'status', 'is_default', 'sort'], 'idx_minestorage_bucket_provider_status_default_sort');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('minestorage_bucket');
    }
};
