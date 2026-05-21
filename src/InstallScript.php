<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage;

use App\Model\Permission\Menu;
use Hyperf\Database\Model\Model;
use Hyperf\DbConnection\Db;
use Plugin\Xjlldw\Minestorage\Service\RuntimeMirrorService;

class InstallScript
{
    public function __construct(protected readonly RuntimeMirrorService $runtimeMirrorService)
    {
    }

    public function __invoke(): void
    {
        $this->syncMenus();
        $this->runtimeMirrorService->syncRuntimeMirror();
        echo 'minestorage install finished';
    }

    private function syncMenus(): void
    {
        Db::transaction(function () {
            /** @var null|Menu $menu */
            $menu = Menu::query()->where('name', 'minestorage')->first();
            $payload = $this->getMenuPayload();

            if ($menu instanceof Model) {
                $menu->fill($payload)->save();
            } else {
                $menu = Menu::query()->create($payload);
            }

            $buttons = [
                ['name' => 'minestorage:index', 'title' => '页面访问', 'sort' => 10],
                ['name' => 'minestorage:provider:save', 'title' => '新增存储账号', 'sort' => 11],
                ['name' => 'minestorage:provider:update', 'title' => '编辑存储账号', 'sort' => 12],
                ['name' => 'minestorage:provider:delete', 'title' => '删除存储账号', 'sort' => 13],
                ['name' => 'minestorage:bucket:save', 'title' => '新增存储桶', 'sort' => 14],
                ['name' => 'minestorage:bucket:update', 'title' => '编辑存储桶', 'sort' => 15],
                ['name' => 'minestorage:bucket:delete', 'title' => '删除存储桶', 'sort' => 16],
            ];

            foreach ($buttons as $button) {
                Menu::query()->updateOrCreate(
                    ['name' => $button['name']],
                    [
                        'parent_id' => $menu->id,
                        'name' => $button['name'],
                        'path' => '',
                        'component' => '',
                        'redirect' => '',
                        'status' => 1,
                        'sort' => $button['sort'],
                        'meta' => [
                            'title' => $button['title'],
                            'icon' => '',
                            'i18n' => '',
                            'componentPath' => 'plugins/',
                            'componentSuffix' => '.vue',
                            'type' => 'B',
                            'hidden' => true,
                            'hiddenBreadcrumb' => true,
                            'hiddenMenu' => true,
                            'hiddenTab' => true,
                            'breadcrumbEnable' => false,
                            'copyright' => false,
                            'cache' => false,
                            'useDefaultLayout' => true,
                            'affix' => false,
                            'auth' => [$button['name']],
                            'role' => [],
                            'user' => [],
                            'activeName' => 'minestorage',
                        ],
                    ]
                );
            }
        });
    }

    private function getMenuPayload(): array
    {
        return [
            'parent_id' => 0,
            'name' => 'minestorage',
            'path' => '/minestorage',
            'component' => 'xjlldw/minestorage/views/index',
            'redirect' => '',
            'status' => 1,
            'sort' => 98,
            'meta' => [
                'title' => '云存储中心',
                'i18n' => '',
                'icon' => 'material-symbols:cloud-sync-outline-rounded',
                'type' => 'M',
                'componentPath' => 'plugins/',
                'componentSuffix' => '.vue',
                'hidden' => false,
                'hiddenBreadcrumb' => false,
                'hiddenMenu' => false,
                'hiddenTab' => false,
                'breadcrumbEnable' => true,
                'copyright' => true,
                'cache' => false,
                'useDefaultLayout' => true,
                'affix' => false,
                'auth' => ['minestorage:index'],
                'role' => [],
                'user' => [],
                'activeName' => 'minestorage',
            ],
        ];
    }
}
