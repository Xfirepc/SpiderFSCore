<?php

namespace FacturaScripts\Core\Base;

use FacturaScripts\Core\Base\DataBase\DataBaseWhere;
use FacturaScripts\Core\Model\User;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\Page;

/** Selecciona una página de inicio con los permisos de la instancia actual. */
final class Homepage
{
    public static function select(User $user): ?string
    {
        if (!$user->enabled) {
            return null;
        }

        $allowed = TenantMenuPolicy::navigationPages($user);
        if ($allowed === []) {
            return null;
        }

        $central = TenantMenuPolicy::hasCentralMenu($user);
        $preferred = [(string)$user->homepage, (string)Tools::settings('default', 'homepage', ''), 'Dashboard'];
        foreach (array_unique($preferred) as $name) {
            if (!self::allows($name, $allowed)) {
                continue;
            }
            $page = new Page();
            if ($page->loadFromCode($name) && ($central || !TenantMenuPolicy::isCentralPage($name, $page->menu))) {
                return $name;
            }
        }

        $where = [new DataBaseWhere('showonmenu', true)];
        if ($allowed !== null) {
            $where[] = new DataBaseWhere('name', array_keys($allowed), 'IN');
        }
        $pages = (new Page())->all($where, ['ordernum' => 'ASC', 'name' => 'ASC'], 0, 0);
        foreach ($pages as $page) {
            if (self::allows($page->name, $allowed)
                && ($central || !TenantMenuPolicy::isCentralPage($page->name, $page->menu))) {
                return $page->name;
            }
        }

        return null;
    }

    public static function url(?string $page = null): string
    {
        return rtrim((string)Tools::config('route', ''), '/') . '/' . $page;
    }

    private static function allows(string $name, ?array $allowed): bool
    {
        return $name !== 'Root'
            && preg_match('/^[A-Za-z][A-Za-z0-9_]*$/D', $name) === 1
            && !TenantMenuPolicy::isExempt($name)
            && ($allowed === null || isset($allowed[$name]))
            && is_subclass_of('FacturaScripts\\Dinamic\\Controller\\' . $name, Controller::class);
    }
}
