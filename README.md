# xjlldw/minestorage

`xjlldw/minestorage` 是一个 MineAdmin `mixed` 云存储插件，用于管理多厂商存储账号、存储桶和默认上传策略，并可接管宿主附件上传链路。

当前支持：

- 腾讯云 COS
- 阿里云 OSS
- 七牛云 Kodo

## 功能

- 云厂商账号管理
- 存储桶管理
- 默认账号 / 默认存储桶切换
- 默认上传策略运行时镜像
- 接管宿主 `UploadInterface`
- 按桶测试连接
- 按桶测试上传
- 后台页面、菜单和按钮权限交付

## 依赖

插件依赖 `xjlldw/setting-center`，请先安装并确认配置中心可用。

```bash
php bin/hyperf.php mine-extension:install xjlldw/setting-center --yes
```

Composer 依赖由 `mine.json` 声明，安装插件时自动处理：

- `hyperf/flysystem-oss`
- `overtrue/flysystem-cos`
- `overtrue/flysystem-qiniu`

前端依赖使用宿主已有的 Vue 和 Element Plus，无额外 npm/pnpm 包。

## 安装

```bash
php bin/hyperf.php mine-extension:install xjlldw/minestorage --yes
```

安装后会：

- 安装或确认云存储 Composer 依赖
- 执行数据库迁移，创建存储账号和存储桶表
- 注入后台菜单和按钮权限
- 复制 `web/` 前端文件到宿主前端插件目录
- 将当前默认配置镜像到 `plugin.minestorage.runtime`

## 配置

在后台 `云存储` 页面维护厂商账号和存储桶。

关键配置项：

- 厂商类型：`aliyun`、`cos`、`qiniu`
- `access_key`
- `secret_key`
- `app_id`，腾讯云 COS 使用
- `region`
- `endpoint`
- `bucket_name`
- `domain`
- `base_path`
- 是否 HTTPS
- 是否私有桶

未设置默认账号 / 默认存储桶，或运行时配置未就绪时，上传会回退到宿主本地上传实现。

## 使用入口

- 菜单名称：`云存储`
- 页面能力：概览、账号管理、存储桶管理、连接测试、上传测试

## 接口与权限

后台接口统一位于 `/admin/minestorage/**` 前缀下。安装脚本会写入菜单和按钮权限。

## 数据与迁移

- 迁移目录：`Database/Migrations`
- 填充目录：`Database/Seeders`，默认不写入演示云账号或存储桶
- 主要数据表：`minestorage_provider`、`minestorage_bucket`
- 运行时配置镜像命名空间：`plugin.minestorage.runtime`

## 卸载

```bash
php bin/hyperf.php mine-extension:uninstall xjlldw/minestorage --yes
```

卸载时会移除菜单和权限，并由 MineAdmin 插件迁移回滚插件表；配置中心运行时镜像会由卸载脚本清理。

## 发布前检查

- `mine.json` 的 `require` 包含 `xjlldw/setting-center`
- `composer.require` 覆盖云存储适配包
- `package.dependencies` 保持对象格式
- 发布仓库或压缩包中不要包含 `install.lock`
- 本地至少验证一次安装、账号配置、连接测试、上传测试、默认上传回退和卸载流程
