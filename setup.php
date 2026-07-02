<?php

/**
 * Chronos plugin for GLPI
 * A clean, central viewer for the event history (glpi_logs) of ANY item:
 * assets, users, groups, tickets, plugin forms... — who changed what, and when.
 */

define('PLUGIN_CHRONOS_VERSION', '1.2.0');

use Glpi\Plugin\Hooks;
use GlpiPlugin\Chronos\Menu;
use GlpiPlugin\Chronos\Profile;

if (!defined('PLUGIN_CHRONOS_DIR')) {
    define('PLUGIN_CHRONOS_DIR', Plugin::getPhpDir('chronos'));
    define('PLUGIN_CHRONOS_WEBDIR', Plugin::getWebDir('chronos'));
}

function plugin_init_chronos()
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['chronos'] = true;

    if (Plugin::isPluginActive('chronos')) {
        $PLUGIN_HOOKS[Hooks::ADD_CSS]['chronos'] = ['chronos.css'];

        // Profile rights tab
        Plugin::registerClass(Profile::class, ['addtabon' => ['Profile']]);
        $PLUGIN_HOOKS[Hooks::CHANGE_PROFILE]['chronos'] = [Profile::class, 'initProfile'];

        // Menu under Tools
        if (Session::haveRight('plugin_chronos_view', READ)) {
            $PLUGIN_HOOKS['menu_toadd']['chronos'] = ['tools' => Menu::class];
        }
    }
}

function plugin_version_chronos()
{
    return [
        'name'         => 'Chronos',
        'version'      => PLUGIN_CHRONOS_VERSION,
        'author'       => 'Marak123',
        'license'      => 'MIT',
        'homepage'     => 'https://github.com/Marak123',
        'requirements' => [
            'glpi' => [
                'min' => '11.0',
                'max' => '12.0',
            ],
            'php' => [
                'min' => '8.2',
            ],
        ],
    ];
}

function plugin_chronos_check_prerequisites()
{
    return true;
}
