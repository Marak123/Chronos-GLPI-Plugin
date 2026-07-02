<?php

namespace GlpiPlugin\Chronos;

use CommonGLPI;

class Menu extends CommonGLPI
{
    public static $rightname = 'plugin_chronos_view';

    public static function getMenuName()
    {
        return 'Chronos';
    }

    public static function getIcon()
    {
        return 'ti ti-history';
    }

    public static function getTypeName($nb = 0)
    {
        return self::getMenuName();
    }

    public static function getSearchURL($full = true)
    {
        $dir = $full ? PLUGIN_CHRONOS_WEBDIR : '';
        return "$dir/front/chronos.php";
    }

    public static function getMenuContent()
    {
        return [
            'title' => self::getMenuName(),
            'page'  => PLUGIN_CHRONOS_WEBDIR . '/front/chronos.php',
            'icon'  => self::getIcon(),
        ];
    }
}
