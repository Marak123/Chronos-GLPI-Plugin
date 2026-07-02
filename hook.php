<?php

/**
 * Chronos plugin - install / uninstall.
 * No own tables: Chronos reads GLPI's native history (glpi_logs).
 */

use GlpiPlugin\Chronos\Profile;

function plugin_chronos_install()
{
    Profile::createFirstAccess();
    Profile::initProfile();
    return true;
}

function plugin_chronos_uninstall()
{
    global $DB;

    if ($DB->tableExists('glpi_profilerights')) {
        $DB->delete('glpi_profilerights', ['name' => 'plugin_chronos_view']);
    }

    return true;
}
