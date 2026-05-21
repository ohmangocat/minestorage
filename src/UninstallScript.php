<?php

declare(strict_types=1);

namespace Plugin\Xjlldw\Minestorage;

use App\Model\Permission\Menu;
use Plugin\Xjlldw\Minestorage\Service\RuntimeMirrorService;

class UninstallScript
{
    public function __construct(protected readonly RuntimeMirrorService $runtimeMirrorService)
    {
    }

    public function __invoke(): void
    {
        Menu::query()->whereIn('name', [
            'minestorage',
            'minestorage:index',
            'minestorage:provider:save',
            'minestorage:provider:update',
            'minestorage:provider:delete',
            'minestorage:bucket:save',
            'minestorage:bucket:update',
            'minestorage:bucket:delete',
        ])->delete();
        $this->runtimeMirrorService->clearRuntimeMirror();

        echo 'minestorage uninstall finished';
    }
}
