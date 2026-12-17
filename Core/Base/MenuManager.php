<?php
/**
 * This file is part of FacturaScripts
 * Copyright (C) 2017-2023 Carlos Garcia Gomez <carlos@facturascripts.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Lesser General Public License for more details.
 *
 * You should have received a copy of the GNU Lesser General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

namespace FacturaScripts\Core\Base;

use FacturaScripts\Core\Base\DataBase\DataBaseWhere;
use FacturaScripts\Core\Translator as CoreTranslator;
use FacturaScripts\Dinamic\Lib\MenuItem;
use FacturaScripts\Dinamic\Model\Page;
use FacturaScripts\Dinamic\Model\User;

/**
 * Manage the use of the Facturascripts menu.
 *
 * @author Carlos García Gómez  <carlos@facturascripts.com>
 * @author Jose Antonio Cuello Principal <yopli2000@gmail.com>
 */
class MenuManager
{
    /**
     * Agrupa el menú plano de contabilidad en áreas funcionales.
     * Los submenús declarados por un controlador siempre tienen prioridad.
     */
    private const ACCOUNTING_SUBMENUS = [
        // Trabajo contable diario
        'AccountingReconciliation' => 'accounting-operations',
        'EditAsiento' => 'accounting-operations',
        'EditAsientoOrigen' => 'accounting-operations',
        'EditConceptoPartida' => 'accounting-operations',
        'EditDiario' => 'accounting-operations',
        'ImportDocuments' => 'accounting-operations',
        'ListAsiento' => 'accounting-operations',
        'ListAsientoOrigen' => 'accounting-operations',

        // Plan contable, períodos y dimensiones analíticas
        'EditCentroCosto' => 'accounting-planning-control',
        'EditCuenta' => 'accounting-planning-control',
        'EditCuentaEspecial' => 'accounting-planning-control',
        'EditEjercicio' => 'accounting-planning-control',
        'EditPeriodoContable' => 'accounting-planning-control',
        'EditProyecto' => 'accounting-planning-control',
        'EditSubcuenta' => 'accounting-planning-control',
        'ListCentroCosto' => 'accounting-planning-control',
        'ListCuenta' => 'accounting-planning-control',
        'ListEjercicio' => 'accounting-planning-control',
        'ListPeriodoContable' => 'accounting-planning-control',
        'ListProyecto' => 'accounting-planning-control',

        // Bancos, formas de pago y liquidaciones de tarjetas
        'EditAdquirenteTarjeta' => 'accounting-treasury-payments',
        'EditCuentaBanco' => 'accounting-treasury-payments',
        'EditFormaPago' => 'accounting-treasury-payments',
        'EditLiquidacionTarjeta' => 'accounting-treasury-payments',
        'EditLoteTarjeta' => 'accounting-treasury-payments',
        'EditPosTarjeta' => 'accounting-treasury-payments',
        'EditSBExtracto' => 'accounting-treasury-payments',
        'ListAdquirenteTarjeta' => 'accounting-treasury-payments',
        'ListFormaPago' => 'accounting-treasury-payments',
        'ListLiquidacionTarjeta' => 'accounting-treasury-payments',
        'ListLoteTarjeta' => 'accounting-treasury-payments',
        'ListSBExtracto' => 'accounting-treasury-payments',

        // Tributación ecuatoriana y SRI
        'EditImpuesto' => 'accounting-tax-sri',
        'EditRetencion' => 'accounting-tax-sri',
        'EditRetencionVenta' => 'accounting-tax-sri',
        'EditSFConceptoRetencionRenta' => 'accounting-tax-sri',
        'EditSustentoTributario' => 'accounting-tax-sri',
        'ListImpuesto' => 'accounting-tax-sri',
        'ListRetencionVenta' => 'accounting-tax-sri',
        'ListSFConceptoRetencion' => 'accounting-tax-sri',
        'ListSustentoTributario' => 'accounting-tax-sri',
        'SriInbox' => 'accounting-tax-sri',

        // Activos fijos y valoración de inventario
        'EditActivoFijo' => 'accounting-assets-inventory',
        'EditCategoriaActivo' => 'accounting-assets-inventory',
        'ListActivoFijo' => 'accounting-assets-inventory',
        'ListCategoriaActivo' => 'accounting-assets-inventory',
        'ListDepreciacion' => 'accounting-assets-inventory',
        'ListMovimientoInventario' => 'accounting-assets-inventory',

        // Configuración documental y contable
        'ConfigContableEcuador' => 'accounting-settings',
        'EditSerie' => 'accounting-settings',
        'ListSerie' => 'accounting-settings',
        'ListSFSecuencia' => 'accounting-settings',
    ];

    /**
     * Contains the structure of the menu for the user.
     *
     * @var MenuItem[]
     */
    private static $menu;

    /**
     * True when there is a menu active. Only for optimization purpose.
     *
     * @var bool
     */
    private static $menuActive;

    /**
     * Stores active page to use when reload.
     *
     * @var Page
     */
    private static $menuPageActive;

    /**
     * Controller associated with the page
     *
     * @var Page
     */
    private static $pageModel;

    /**
     * User for whom the menu has been created.
     *
     * @var User|false
     */
    private static $user = false;

    /**
     * Returns the user's menu, the set of pages to which he has access.
     *
     * @return array
     */
    public function getMenu()
    {
        return self::$menu;
    }

    /**
     * Call only when you have connected to the database.
     */
    public function init()
    {
        if (null === self::$pageModel) {
            self::$pageModel = new Page();
        }

        if (false !== self::$user && null === self::$menu) {
            self::$menu = $this->loadUserMenu();
        }
    }

    /**
     * Reloads menu from database.
     */
    public function reload()
    {
        self::$menu = $this->loadUserMenu();
        if (null !== self::$menuPageActive) {
            $this->setActiveMenu(self::$menuPageActive);
        }
    }

    /**
     * Removes all pages not present in $currentPaneNames.
     *
     * @param string[] $currentPageNames
     */
    public function removeOld($currentPageNames)
    {
        foreach (self::$pageModel->all([], [], 0, 0) as $page) {
            if (false === in_array($page->name, $currentPageNames, true)) {
                $page->delete();
            }
        }
    }

    /**
     * Mark menu and menuitem as selected, and updates the data in the Page
     * model based on the data in the getPageData() of the controller.
     *
     * @param array $pageData
     */
    public function selectPage($pageData)
    {
        if (empty($pageData)) {
            return;
        }

        $pageModel = new Page();
        if (false === $pageModel->loadFromCode($pageData['name'])) {
            $pageData['ordernum'] = 100;
            $pageModel = new Page($pageData);
            $pageModel->save();
        } elseif ($this->pageNeedSave($pageModel, $pageData)) {
            $pageModel->loadFromData($pageData);
            $pageModel->save();
        }

        if (self::$menu !== null && self::$menuActive !== true) {
            $this->setActiveMenu($pageModel);
            self::$menuActive = true;
        }
    }

    /**
     * Assign the user to load their menu.
     *
     * @param User|false $user
     */
    public function setUser($user)
    {
        self::$user = $user;
        self::$menu = null;
        $this->init();
    }

    /** @return Page[] */
    private function loadPages(): array
    {
        $user = self::$user;
        if (!$user || !$user->enabled) {
            return [];
        }

        $allowed = TenantMenuPolicy::navigationPages($user);
        if ($allowed === []) {
            return [];
        }

        $where = [new DataBaseWhere('showonmenu', true)];
        if ($allowed !== null) {
            $where[] = new DataBaseWhere('name', array_keys($allowed), 'IN');
        }
        $order = [
            'lower(menu)' => 'ASC',
            'lower(submenu)' => 'ASC',
            'ordernum' => 'ASC',
            'lower(title)' => 'ASC'
        ];
        $central = TenantMenuPolicy::hasCentralMenu($user);
        return array_filter(self::$pageModel->all($where, $order, 0, 0), static function (Page $page) use ($central, $allowed): bool {
            return ($allowed === null || isset($allowed[$page->name]))
                && ($central || !TenantMenuPolicy::isCentralPage($page->name, $page->menu));
        });
    }

    /**
     * Load the menu structure for the user.
     *
     * @return array
     */
    private function loadUserMenu()
    {
        $result = [];
        $i18n = new CoreTranslator();

        // We load the list of pages for the user
        $pages = $this->loadPages();
        foreach ($pages as $page) {
            if (empty($page->menu)) {
                continue;
            }

            if (!isset($result[$page->menu])) {
                $result[$page->menu] = new MenuItem($page->menu, $i18n->trans($page->menu), '#');
            }
            $menuItem = &$result[$page->menu]->menu;

            $submenuValue = $this->getPageSubmenu($page);
            if (!empty($submenuValue)) {
                if (!isset($menuItem[$submenuValue])) {
                    $menuItem[$submenuValue] = new MenuItem(
                        $submenuValue,
                        $i18n->trans($submenuValue),
                        '#',
                        $page->icon
                    );
                }
                $menuItem = &$menuItem[$submenuValue]->menu;
            }

            $menuItem[$page->name] = new MenuItem($page->name, $i18n->trans($page->title), $page->url(), $page->icon);
            unset($menuItem);
        }

        return $this->sortMenu($result);
    }

    private function getPageSubmenu(Page $page): ?string
    {
        if (!empty($page->submenu)) {
            return $page->submenu;
        }

        if ($page->menu !== 'accounting') {
            return null;
        }

        return self::ACCOUNTING_SUBMENUS[$page->name] ?? null;
    }

    /**
     * Returns if the page should be saved.
     *
     * @param Page $pageModel
     * @param array $pageData
     *
     * @return bool
     */
    private function pageNeedSave($pageModel, $pageData)
    {
        return $pageModel->menu !== $pageData['menu'] ||
            $pageModel->submenu !== $pageData['submenu'] ||
            $pageModel->title !== $pageData['title'] ||
            $pageModel->icon !== $pageData['icon'] ||
            $pageModel->showonmenu !== $pageData['showonmenu'];
    }

    /**
     * Set the active menu.
     *
     * @param Page $pageModel
     */
    private function setActiveMenu($pageModel)
    {
        foreach (self::$menu as $key => $menuItem) {
            if ($menuItem->name === $pageModel->menu) {
                self::$menu[$key]->active = true;
                $this->setActiveMenuItem(self::$menu[$key]->menu, $pageModel);
                break;
            }
        }
    }

    /**
     * Assign active menu item.
     *
     * @param MenuItem[] $menu
     * @param Page $pageModel
     */
    private function setActiveMenuItem(&$menu, $pageModel)
    {
        $pageSubmenu = $this->getPageSubmenu($pageModel);
        foreach ($menu as $key => $menuItem) {
            if ($menuItem->name === $pageModel->name) {
                $menu[$key]->active = true;
                self::$menuPageActive = $pageModel;
                break;
            } elseif (!empty($pageSubmenu) && !empty($menuItem->menu) && $menuItem->name === $pageSubmenu) {
                $menu[$key]->active = true;
                $this->setActiveMenuItem($menu[$key]->menu, $pageModel);
                break;
            }
        }
    }

    /**
     * Sorts menu and submenus by title.
     *
     * @param array $result
     *
     * @return array
     */
    private function sortMenu(array &$result): array
    {
        // sort this menu
        uasort($result, function ($menu1, $menu2) {
            return strcasecmp($menu1->title, $menu2->title);
        });

        // sort submenus
        foreach ($result as $key => $value) {
            if (!empty($value->menu)) {
                $result[$key]->menu = $this->sortMenu($value->menu);
            }
        }

        return $result;
    }

    public function getAllowedNamePages()
    {
        $path = FS_FOLDER . '/MyFiles/Menu/' . FS_DB_NAME . '.json';
        if (!file_exists($path)) {
            return null;
        }
        $file = file_get_contents($path);
        $data = json_decode($file, true);
        return $data;
    }

    public function getOrCreateFile()
    {
        $path = FS_FOLDER . '/MyFiles/Menu/'.FS_DB_NAME.'.json';
        return $path;
    }
}
