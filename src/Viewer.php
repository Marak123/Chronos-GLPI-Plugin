<?php

namespace GlpiPlugin\Chronos;

use CommonDBTM;
use Html;
use Log;
use Session;

/**
 * Viewer - renders the native GLPI history (glpi_logs) of any item as a clean
 * timeline. Uses Log::getHistoryData() so the formatting (field names, value
 * changes, add/remove relations) matches GLPI's own "Historical" tab.
 */
class Viewer
{
    /**
     * Item types worth browsing, [itemtype => label]. Core assets + people +
     * helpdesk + software + custom assets + this site's plugin objects.
     *
     * @return array<string,string>
     */
    public static function getItemtypes(): array
    {
        global $DB;

        $candidates = [
            // Assets
            'Computer', 'Monitor', 'Phone', 'Printer', 'Peripheral', 'NetworkEquipment',
            'Software', 'SoftwareLicense', 'Line', 'Certificate', 'Cluster', 'Rack',
            'Enclosure', 'PDU', 'Cable',
            // People / orgs
            'User', 'Group', 'Supplier', 'Contact', 'Location', 'Entity',
            // Management
            'Budget', 'Contract', 'Domain', 'Appliance',
            // Helpdesk
            'Ticket', 'Problem', 'Change',
        ];

        $list = [];
        foreach ($candidates as $itemtype) {
            if (class_exists($itemtype) && is_subclass_of($itemtype, CommonDBTM::class)) {
                $list[$itemtype] = $itemtype::getTypeName(1);
            }
        }

        // GLPI 11 custom assets.
        if (isset($DB) && $DB->tableExists('glpi_assets_assetdefinitions')) {
            foreach ($DB->request(['FROM' => 'glpi_assets_assetdefinitions']) as $def) {
                $sys = (string)($def['system_name'] ?? '');
                if ($sys === '') {
                    continue;
                }
                $cls = 'Glpi\\CustomAsset\\' . $sys . 'Asset';
                if (class_exists($cls) && !isset($list[$cls])) {
                    $list[$cls] = $cls::getTypeName(1);
                }
            }
        }

        // This site's own plugin objects (history of forms, protocols...).
        foreach ([
            'GlpiPlugin\\Assetflow\\Form',
            'GlpiPlugin\\Protokoly\\PluginDocument',
            'GlpiPlugin\\Protokoly\\Template',
        ] as $cls) {
            if (class_exists($cls) && is_subclass_of($cls, CommonDBTM::class)) {
                $list[$cls] = $cls::getTypeName(1);
            }
        }

        asort($list);
        return $list;
    }

    /** Render the event view for one item ('full' timeline or 'handover' table). */
    public static function show(string $itemtype, int $itemsId, string $view = 'full'): void
    {
        if (!class_exists($itemtype) || !is_subclass_of($itemtype, CommonDBTM::class)) {
            echo "<div class='alert alert-warning'>" . __('Nieprawidłowy typ elementu.', 'chronos') . "</div>";
            return;
        }

        /** @var CommonDBTM $item */
        $item = new $itemtype();
        if (!$item->getFromDB($itemsId)) {
            echo "<div class='alert alert-warning'>" . __('Nie znaleziono elementu.', 'chronos') . "</div>";
            return;
        }
        if (!$item->can($itemsId, READ)) {
            echo "<div class='alert alert-danger'>" . __('Brak uprawnień do podglądu historii tego elementu.', 'chronos') . "</div>";
            return;
        }

        $name     = $item->getFriendlyName() ?: ('#' . $itemsId);
        $typeName = $itemtype::getTypeName(1);
        $icon     = method_exists($itemtype, 'getIcon') ? $itemtype::getIcon() : 'ti ti-history';
        $link     = method_exists($itemtype, 'getFormURLWithID') ? $itemtype::getFormURLWithID($itemsId) : '';

        echo "<div class='card'><div class='card-body'>";

        echo "<div class='d-flex justify-content-between align-items-center flex-wrap' style='gap:10px;'>";
        echo "<h3 class='m-0'><i class='" . htmlspecialchars($icon) . "'></i> " . htmlspecialchars($name)
            . " <span class='text-secondary' style='font-weight:400;'>(" . htmlspecialchars($typeName) . ")</span></h3>";
        if ($link !== '') {
            echo "<a href='" . htmlspecialchars($link) . "' class='btn btn-sm btn-outline-secondary'>"
                . "<i class='ti ti-external-link'></i> " . __('Otwórz element', 'chronos') . "</a>";
        }
        echo "</div>";

        // View toggle: full timeline vs handovers/returns (assignment) summary.
        $base = PLUGIN_CHRONOS_WEBDIR . '/front/chronos.php?itemtype=' . urlencode($itemtype) . '&items_id=' . $itemsId;
        echo "<div class='btn-group mt-3' role='group'>";
        echo "<a class='btn btn-sm " . ($view === 'handover' ? 'btn-outline-primary' : 'btn-primary') . "' href='"
            . htmlspecialchars($base . '&view=full') . "'><i class='ti ti-timeline-event'></i> " . __('Pełna historia', 'chronos') . "</a>";
        echo "<a class='btn btn-sm " . ($view === 'handover' ? 'btn-primary' : 'btn-outline-primary') . "' href='"
            . htmlspecialchars($base . '&view=handover') . "'><i class='ti ti-login-2'></i> " . __('Wydania i zwroty', 'chronos') . "</a>";
        echo "</div>";

        if ($view === 'handover') {
            self::renderHandovers($item);
            echo "</div></div>";
            return;
        }

        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 500;
        if ($limit < 0) {
            $limit = 0; // 0 = all
        }
        $data = Log::getHistoryData($item, 0, $limit);

        if (empty($data)) {
            echo "<div class='alert alert-info mt-3'>" . __('Brak zarejestrowanej historii dla tego elementu.', 'chronos') . "</div>";
            echo "</div></div>";
            return;
        }

        echo "<div class='d-flex align-items-center mt-3 mb-3' style='gap:12px;flex-wrap:wrap;'>";
        echo "<input type='text' id='chronos-filter' class='form-control' style='max-width:340px;' "
            . "placeholder='" . __('Filtruj: pole, wartość, osoba…', 'chronos') . "'>";
        echo "<span class='badge bg-blue-lt' id='chronos-count'>" . sprintf(__('%d zdarzeń', 'chronos'), count($data)) . "</span>";
        echo "</div>";

        echo "<div class='chronos-timeline'>";
        foreach ($data as $e) {
            $date   = Html::convDateTime((string)($e['date_mod'] ?? ''));
            $user   = trim((string)($e['user_name'] ?? ''));
            $field  = trim((string)($e['field'] ?? ''));
            $change = (string)($e['change'] ?? '');

            $c = self::classify($field, $change);

            echo "<div class='chronos-event chronos-acc-" . $c['accent'] . "'>";
            echo "<div class='chronos-time'>" . htmlspecialchars($date) . "</div>";
            echo "<div class='chronos-rail'><span class='chronos-dot'><i class='" . $c['icon'] . "'></i></span></div>";
            echo "<div class='chronos-body'>";
            echo "<div class='chronos-meta'>";
            if ($user !== '') {
                echo "<span class='chronos-user'><i class='ti ti-user'></i> " . htmlspecialchars($user) . "</span>";
            }
            if ($c['badge'] !== '') {
                echo "<span class='chronos-badge chronos-badge-" . $c['accent'] . "'>" . htmlspecialchars($c['badge']) . "</span>";
            } elseif ($field !== '') {
                // GLPI already escapes the field label.
                echo "<span class='chronos-field'>" . $field . "</span>";
            }
            echo "</div>";
            echo "<div class='chronos-change'>" . self::formatChange($change) . "</div>";
            echo "</div>";
            echo "</div>";
        }
        echo "</div>";

        if ($limit > 0 && count($data) >= $limit) {
            echo "<div class='text-secondary mt-2'><i class='ti ti-info-circle'></i> "
                . sprintf(__('Pokazano ostatnie %d zdarzeń. Zwiększ limit, aby zobaczyć więcej.', 'chronos'), $limit) . "</div>";
        }

        echo "</div></div>";
    }

    /**
     * Handover/return summary: one row per assignment change (users_id), enriched
     * with the status/location/group set in the SAME save, plus who (IT) did it.
     * Answers "who had this asset, and when was it returned".
     */
    private static function renderHandovers(CommonDBTM $item): void
    {
        $data = Log::getHistoryData($item, 0, 0); // all entries

        // Group rows by timestamp — one save = one transaction.
        $groups = [];
        foreach ($data as $e) {
            $groups[(string)($e['date_mod'] ?? '')][] = $e;
        }

        $rows = [];
        foreach ($groups as $dt => $entries) {
            $userChange = null;
            $status = $location = $group = '';
            $it = '';
            foreach ($entries as $e) {
                if ($it === '') {
                    $it = preg_replace('/\s*\(\d+\)\s*$/', '', trim((string)($e['user_name'] ?? '')));
                }
                $f = mb_strtolower(trim((string)($e['field'] ?? '')));
                [$old, $new] = self::extractOldNew((string)($e['change'] ?? ''));
                if (mb_strpos($f, 'ytkownik') !== false) {            // matches the "Użytkownik" (User) field
                    $userChange = ['old' => $old, 'new' => $new];
                } elseif ($f === 'status') {
                    $status = self::leaf($new !== '' ? $new : $old);  // last child only
                } elseif (mb_strpos($f, 'lokaliz') !== false) {
                    $location = $new !== '' ? $new : $old;
                } elseif (mb_strpos($f, 'grupa') !== false || mb_strpos($f, 'dział') !== false) {
                    $group = $new !== '' ? $new : $old;
                }
            }
            if ($userChange === null) {
                continue; // only assignment events
            }
            $isOut = $userChange['new'] !== '';
            $rows[] = [
                'dt'       => $dt,
                'acc'      => $isOut ? 'handover' : 'return',
                'icon'     => $isOut ? 'ti ti-login-2' : 'ti ti-arrow-back-up',
                'action'   => $isOut ? __('Wydanie', 'chronos') : __('Zwrot', 'chronos'),
                'person'   => $isOut ? $userChange['new'] : $userChange['old'],
                'status'   => $status,
                'location' => $location,
                'group'    => $group,
                'it'       => $it,
            ];
        }

        if (empty($rows)) {
            echo "<div class='alert alert-info mt-3'>"
                . __('Brak wydań / zwrotów (zmian przypisanego użytkownika) dla tego elementu.', 'chronos') . "</div>";
            return;
        }

        echo "<div class='table-responsive mt-3'><table class='chronos-ho-table'><thead><tr>"
            . "<th>" . __('Data', 'chronos') . "</th><th>" . __('Akcja', 'chronos') . "</th>"
            . "<th>" . __('Użytkownik', 'chronos') . "</th><th>" . __('Status', 'chronos') . "</th>"
            . "<th>" . __('Lokalizacja', 'chronos') . "</th><th>" . __('Dział', 'chronos') . "</th>"
            . "<th>" . __('Wykonał (IT)', 'chronos') . "</th></tr></thead><tbody>";
        foreach ($rows as $r) {
            echo "<tr>";
            echo "<td style='white-space:nowrap;'>" . htmlspecialchars(Html::convDateTime($r['dt'])) . "</td>";
            echo "<td><span class='chronos-badge chronos-badge-" . $r['acc'] . "'><i class='" . $r['icon'] . "'></i> "
                . htmlspecialchars($r['action']) . "</span></td>";
            echo "<td><b>" . ($r['person'] !== '' ? $r['person'] : '—') . "</b></td>";
            echo "<td>" . ($r['status'] !== '' ? $r['status'] : '—') . "</td>";
            echo "<td>" . ($r['location'] !== '' ? $r['location'] : '—') . "</td>";
            echo "<td>" . ($r['group'] !== '' ? $r['group'] : '—') . "</td>";
            echo "<td class='text-secondary'>" . htmlspecialchars($r['it']) . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table></div>";
    }

    /** Extract [old, new] from GLPI's "<del>OLD</del>na <ins>NEW</ins>" change. */
    private static function extractOldNew(string $change): array
    {
        if (preg_match('#<del>(.*?)</del>\s*[^<]*<ins>(.*?)</ins>#su', $change, $m)) {
            return [self::cleanValue($m[1]), self::cleanValue($m[2])];
        }
        return ['', ''];
    }

    /** Last child of a status path ("A > B > C" → "C"). */
    private static function leaf(string $status): string
    {
        $parts = preg_split('/\s*(&gt;|>)\s*/', $status);
        $last  = is_array($parts) ? end($parts) : $status;
        return $last !== false ? trim((string)$last) : $status;
    }

    /**
     * Pick an icon + accent colour + optional badge for an event, from its field
     * label and change text. Lets handovers/returns/damage/status/etc. be told
     * apart at a glance.
     *
     * @return array{icon:string,accent:string,badge:string}
     */
    private static function classify(string $field, string $change): array
    {
        $f = mb_strtolower($field);
        $c = mb_strtolower(strip_tags($change));

        $mk = static fn(string $icon, string $accent, string $badge = ''): array
            => ['icon' => $icon, 'accent' => $accent, 'badge' => $badge];

        // AssetFlow form runs come through as a simple message — surface the type.
        if (mb_strpos($c, 'formularz assetflow') !== false) {
            if (mb_strpos($c, 'zwrot') !== false) {
                return $mk('ti ti-arrow-back-up', 'return', __('Zwrot', 'chronos'));
            }
            if (mb_strpos($c, 'wydan') !== false || mb_strpos($c, 'wydaj') !== false) {
                return $mk('ti ti-login-2', 'handover', __('Wydanie', 'chronos'));
            }
            if (mb_strpos($c, 'uszkodz') !== false) {
                return $mk('ti ti-alert-triangle', 'damage', __('Uszkodzenie', 'chronos'));
            }
            if (mb_strpos($c, 'likwidac') !== false || mb_strpos($c, 'kasac') !== false || mb_strpos($c, 'utylizac') !== false) {
                return $mk('ti ti-trash-x', 'disposal', __('Likwidacja', 'chronos'));
            }
            return $mk('ti ti-forms', 'form', __('Formularz', 'chronos'));
        }

        // Field-based.
        if ($f === 'status' || mb_strpos($f, 'stan') === 0) {
            return $mk('ti ti-flag-3', 'status');
        }
        if (mb_strpos($f, 'lokaliz') !== false) {
            return $mk('ti ti-map-pin', 'loc');
        }
        if (mb_strpos($f, 'grupa') !== false || mb_strpos($f, 'dział') !== false || mb_strpos($f, 'dzial') !== false) {
            return $mk('ti ti-users-group', 'group');
        }
        if (mb_strpos($f, 'ytkownik') !== false) { // matches the "Użytkownik" (User) field
            return $mk('ti ti-user', 'user');
        }
        if (mb_strpos($f, 'dokument') !== false) {
            return $mk('ti ti-file-text', 'doc');
        }
        if (mb_strpos($f, 'seryjny') !== false || mb_strpos($f, 'inwentar') !== false) {
            return $mk('ti ti-hash', 'plain');
        }
        if ($f === 'nazwa') {
            return $mk('ti ti-tag', 'plain');
        }
        if (mb_strpos($f, 'komentarz') !== false) {
            return $mk('ti ti-message-2', 'plain');
        }
        if (mb_strpos($f, 'producent') !== false) {
            return $mk('ti ti-building-factory-2', 'plain');
        }
        if (mb_strpos($f, 'model') !== false || mb_strpos($f, 'typ') === 0) {
            return $mk('ti ti-cpu', 'plain');
        }

        // Relation add / delete (no del/ins markup).
        if (mb_strpos($c, 'dodaj link') !== false || mb_strpos($c, 'dodanie') !== false) {
            return $mk('ti ti-link', 'link');
        }
        if (mb_strpos($c, 'usuń') !== false || mb_strpos($c, 'usunięcie') !== false || mb_strpos($c, 'usuniecie') !== false) {
            return $mk('ti ti-unlink', 'del');
        }
        if (mb_strpos($c, 'utworz') !== false || mb_strpos($c, 'dodano') !== false) {
            return $mk('ti ti-plus', 'create');
        }

        return $mk('ti ti-pencil', 'plain');
    }

    /**
     * Turn GLPI's raw change HTML into a clean line:
     *  - value updates ("Zmiana <del>OLD</del>na <ins>NEW</ins>") → OLD → NEW;
     *  - AssetFlow messages → just the form name (the badge shows the type);
     *  - relation links → drop the verbose prefix.
     */
    private static function formatChange(string $change): string
    {
        if (preg_match('#<del>(.*?)</del>\s*[^<]*<ins>(.*?)</ins>#su', $change, $m)) {
            $old = self::cleanValue($m[1]);
            $new = self::cleanValue($m[2]);
            $oldH = $old !== '' ? "<span class='chronos-old'>" . $old . "</span>" : "<span class='chronos-empty'>—</span>";
            $newH = $new !== '' ? "<span class='chronos-new'>" . $new . "</span>" : "<span class='chronos-empty'>—</span>";
            return $oldH . " <i class='ti ti-arrow-right chronos-arrow'></i> " . $newH;
        }

        $plain = strip_tags($change);
        if (preg_match('/formularz assetflow:\s*(.+)$/iu', $plain, $m)) {
            return "<span class='chronos-formname'>" . htmlspecialchars(trim($m[1])) . "</span>";
        }

        // Drop GLPI's "Dodaj link z elementem: " prefix — the icon already says it.
        $change = preg_replace('/^\s*Dodaj link z elementem\s*:\s*/iu', '', $change);

        return $change;
    }

    /** Trim a logged value: drop the trailing " (id)" marker; keep GLPI escaping. */
    private static function cleanValue(string $s): string
    {
        $s = trim($s);
        $s = preg_replace('/\s*\(\d+\)\s*$/u', '', $s);
        return trim($s);
    }
}
