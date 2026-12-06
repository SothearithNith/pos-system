<?php

namespace App\Support;

use App\Models\Menu;
use App\Models\User;

/**
 * Builds the sidebar menu tree, containing only what the user may see.
 * Same logic as AuthController::menusFor(), so web and mobile always match.
 */
class MenuBuilder
{
    public function forUser(User $user): array
    {
        $permissions = $user->getAllPermissions()->pluck('name')->all();

        return $this->forPermissions($permissions);
    }

    public function forPermissions(array $permissions): array
    {
        $menus = Menu::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->filter(fn($m) => ! $m->permission_name || in_array($m->permission_name, $permissions, true));

        $children = $menus->whereNotNull('parent_id')->groupBy('parent_id');

        $item = fn($m) => [
            'slug'       => $m->slug,
            'name_en'    => $m->name_en,
            'name_kh'    => $m->name_kh,
            'icon'       => $m->icon,
            'route_name' => $m->route_name,
        ];

        return $menus->whereNull('parent_id')
            ->map(fn($m) => $item($m) + [
                'children' => ($children[$m->id] ?? collect())->map($item)->values()->all(),
            ])
            ->filter(fn($m) => $m['route_name'] || count($m['children']))
            ->values()
            ->all();
    }
}
