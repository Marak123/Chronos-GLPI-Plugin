<?php

/**
 * Chronos - central event-history viewer. Pick any item, see its timeline.
 * GLPI 11 bootstraps this via its router (no inc/includes.php).
 */

use Glpi\Exception\Http\AccessDeniedHttpException;
use GlpiPlugin\Chronos\Menu;
use GlpiPlugin\Chronos\Viewer;

Session::checkLoginUser();

if (!Session::haveRight('plugin_chronos_view', READ)) {
    throw new AccessDeniedHttpException();
}

$selfUrl = PLUGIN_CHRONOS_WEBDIR . '/front/chronos.php';

Html::header('Chronos', $selfUrl, 'tools', Menu::class);

$itemtype = is_string($_GET['itemtype'] ?? null) ? (string)$_GET['itemtype'] : '';
$items_id = (int)($_GET['items_id'] ?? 0);
$limit    = isset($_GET['limit']) ? (int)$_GET['limit'] : 500;
$view     = (($_GET['view'] ?? '') === 'handover') ? 'handover' : 'full';

echo "<div class='chronos-wrap' style='max-width:1000px;margin:16px auto;'>";

echo "<div class='card mb-3'><div class='card-body'>";
echo "<h2 class='mb-1'><i class='ti ti-history'></i> Chronos — " . __('historia zdarzeń', 'chronos') . "</h2>";
echo "<p class='text-secondary'>" . __('Wybierz dowolny element (sprzęt, użytkownika, grupę, formularz…) i zobacz kto, kiedy i co zmienił.', 'chronos') . "</p>";

echo "<form method='get' action='" . htmlspecialchars($selfUrl) . "' class='d-flex align-items-end' style='gap:12px;flex-wrap:wrap;'>";

echo "<div><label class='form-label'>" . __('Element', 'chronos') . "</label><br>";
Dropdown::showSelectItemFromItemtypes([
    'itemtypes'        => array_keys(Viewer::getItemtypes()),
    'default_itemtype' => $itemtype,
    'default_items_id' => $items_id > 0 ? $items_id : -1,
    'checkright'       => false,
    'width'            => '300px',
]);
echo "</div>";

echo "<div><label class='form-label'>" . __('Limit', 'chronos') . "</label>";
Dropdown::showFromArray('limit', [
    '100'  => '100',
    '500'  => '500',
    '2000' => '2000',
    '0'    => __('wszystko', 'chronos'),
], ['value' => (string)$limit, 'width' => '130px']);
echo "</div>";

echo "<button type='submit' class='btn btn-primary'><i class='ti ti-search'></i> " . __('Pokaż historię', 'chronos') . "</button>";
echo "</form>";
echo "</div></div>";

if ($itemtype !== '' && $items_id > 0) {
    Viewer::show($itemtype, $items_id, $view);
}

echo "</div>";

echo "<script src='" . PLUGIN_CHRONOS_WEBDIR . "/js/chronos.js?v=" . PLUGIN_CHRONOS_VERSION . "'></script>";

Html::footer();
