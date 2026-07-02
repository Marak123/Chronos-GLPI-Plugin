# Chronos — GLPI History Viewer

![GLPI](https://img.shields.io/badge/GLPI-11.x-1a7fbb)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777bb4)
![License](https://img.shields.io/badge/License-MIT-green)

**Chronos** is a lightweight plugin for **GLPI 11** that gives you a single, clean place to browse the full change history of *any* item in your instance — assets, users, groups, tickets, plugin objects and more.

Instead of opening each item and digging through its **Historical** tab, you pick an item type and an item, and Chronos renders its complete timeline: **who** changed **what**, and **when**.

Chronos reads GLPI's native history (`glpi_logs`) directly and **creates no tables of its own**.

---

## Features

- **Universal timeline** — view the event history of any supported item type from one screen: computers, monitors, phones, printers, peripherals, network equipment, software, licenses, users, groups, suppliers, contacts, locations, budgets, contracts, tickets, problems, changes, GLPI 11 custom assets, and selected plugin objects.
- **Colour-coded events** — every change is classified (status, location, user, group, document, relation add/remove, creation…) and given its own icon and accent colour so a history can be scanned at a glance.
- **Handovers & returns view** — a dedicated summary table that reconstructs assignment changes (who received an asset and when it was returned), enriched with the status, location and group set in the same save, plus the operator who performed it.
- **Live text filter** — instantly narrow the timeline by field, value or person.
- **Adjustable limit** — load the last 100 / 500 / 2000 events, or everything.
- **Theme-safe UI** — built on GLPI's Tabler CSS variables, so it follows your light/dark theme.
- **Read-only & safe** — Chronos never writes history; it only reads and presents it.

## Requirements

| Component | Version |
| --------- | ------- |
| GLPI      | 11.0 – 12.0 (the 11.x series) |
| PHP       | 8.2 or newer |

## Installation

1. Copy this project into your GLPI `plugins/` directory. **The folder must be named `chronos`:**
   ```
   glpi/plugins/chronos/
   ```
2. In GLPI, open **Setup → Plugins**.
3. Find **Chronos** in the list, click **Install**, then **Enable**.

Chronos creates no tables and needs no further configuration.

## Usage

1. Open **Tools → Chronos** from the main menu.
2. Choose an **item type** and a specific **item**.
3. *(Optional)* set the event **limit**.
4. Confirm to load the history.

At the top of the result you can switch between two views:

- **Full history** — the complete, colour-coded event timeline.
- **Handovers & returns** — the assignment summary table (who had the item, and when it was returned).

Use the filter box to narrow the timeline as you type.

## Permissions

Chronos adds a single right, managed per profile under **Administration → Profiles → Chronos**:

| Right                  | Description                                   |
| ---------------------- | --------------------------------------------- |
| `plugin_chronos_view`  | Read access to the Chronos history viewer.    |

Users still need standard **READ** permission on an item to see its history — Chronos honours GLPI's own access control.

## Uninstall

Uninstalling the plugin from **Setup → Plugins** removes its profile right. Because Chronos stores no data of its own, nothing else is left behind.

## Language

The user interface currently ships with Polish labels. Event classification relies on GLPI's own localized field names, so Chronos works best on a Polish-localized GLPI instance.

## License

Released under the [MIT License](LICENSE).

## Author

Created and maintained by **[Marak123](https://github.com/Marak123)**.
Developed with the assistance of **Claude Code (Opus 4.8)**.
