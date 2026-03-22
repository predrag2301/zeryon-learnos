# ZERYON — Local Deployment Guide
**Für: MAMP / XAMPP / Valet**

---

## Voraussetzungen

- WordPress 6.x lokal installiert und lauffähig
- LearnDash Plugin installiert (auch ohne Lizenz für Tests)
- PHP 8.0+
- Node.js 18+ (für den einmaligen UI-Build)
- MariaDB / MySQL läuft

---

## Schritt 1 — Deployment Script ausführen

Öffne Terminal und navigiere zum Projektordner:

```bash
cd "/Users/predraggasic/Documents/Claude/Projects/ROI und Business Impact/plugins"
chmod +x deploy-local.sh
```

Dann mit deinem WordPress-Pfad ausführen:

**MAMP:**
```bash
./deploy-local.sh /Applications/MAMP/htdocs/wordpress
```

**XAMPP:**
```bash
./deploy-local.sh /Applications/XAMPP/xamppfiles/htdocs/wordpress
```

**Laravel Valet:**
```bash
./deploy-local.sh ~/Sites/wordpress
```

Das Script:
1. Baut das React-Bundle (`npm run build`)
2. Kopiert alle 12 Plugins in `wp-content/plugins/`

---

## Schritt 2 — Plugins aktivieren (Reihenfolge beachten!)

Im WordPress Admin unter **Plugins**, aktiviere **exakt in dieser Reihenfolge**:

| # | Plugin | Grund |
|---|--------|-------|
| 1 | **ZERYON Core** | DI-Container — alle anderen hängen davon ab |
| 2 | **ZERYON Data Store** | Führt DB-Migrationen aus (24 Tabellen) |
| 3 | **ZERYON Event Store** | Braucht Data Store Tabellen |
| 4 | **ZERYON Bridge: LearnDash** | Braucht Event Store |
| 5 | **ZERYON Ingestion** | Braucht Data Store |
| 6 | **ZERYON Job Runner** | Braucht alle Data-Layer Plugins |
| 7 | **ZERYON KPI Engine** | Braucht Data Store + Job Runner |
| 8 | **ZERYON ROI Engine** | Braucht KPI Engine |
| 9 | **ZERYON Cohort Engine** | Braucht Data Store + ROI Engine |
| 10 | **ZERYON REST API** | Braucht alle Engine-Plugins |
| 11 | **ZERYON GDPR** | Braucht Data Store + Audit Log |
| 12 | **ZERYON Dashboard** | Braucht REST API |

> **Wichtig:** Wenn ein Plugin einen Fehler beim Aktivieren zeigt, prüfe ob das vorherige Plugin wirklich aktiv ist.

---

## Schritt 3 — Datenbank prüfen

Nach der Aktivierung sollten 24 neue Tabellen in der Datenbank existieren. Prüfen mit phpMyAdmin oder:

```sql
SHOW TABLES LIKE 'zeryon_%';
```

Erwartete Tabellen:
```
zeryon_users
zeryon_training_events
zeryon_events
zeryon_event_outbox
zeryon_kpi_definitions
zeryon_kpi_mappings
zeryon_kpi_snapshots
zeryon_roi_results
zeryon_roi_cost_components
zeryon_roi_benefit_components
zeryon_recommendations
zeryon_cohorts
zeryon_cohort_members
zeryon_jobs
zeryon_external_kpi_data
zeryon_ingestion_log
zeryon_cost_models
zeryon_audit_log
zeryon_deletion_requests
zeryon_retention_policies
zeryon_rm_roi_summary
zeryon_rm_kpi_trends
zeryon_rm_training_ranking
zeryon_rm_cohort_comparison
```

---

## Schritt 4 — User Capabilities zuweisen

ZERYON verwendet eigene WordPress-Capabilities. Diese müssen einmalig dem Admin-User zugewiesen werden.

Im WordPress-Admin unter **Plugins** findest du das File `zeryon-activator.php`. Alternativ füge folgenden Code einmalig in `functions.php` deines Themes ein (danach wieder entfernen!):

```php
// ZERYON — Einmalig ausführen, dann entfernen!
add_action('init', function() {
    $admin = get_role('administrator');
    $caps = [
        'zeryon_view_dashboard',
        'zeryon_manage_kpi',
        'zeryon_manage_config',
        'zeryon_view_audit',
        'zeryon_manage_gdpr',
    ];
    foreach ($caps as $cap) {
        $admin->add_cap($cap);
    }
});
```

Oder per WP-CLI (schneller):
```bash
wp eval '
$caps = ["zeryon_view_dashboard","zeryon_manage_kpi","zeryon_manage_config","zeryon_view_audit","zeryon_manage_gdpr"];
$role = get_role("administrator");
foreach($caps as $c) $role->add_cap($c);
echo "Done\n";
'
```

---

## Schritt 5 — Dashboard aufrufen

1. WordPress Admin → linkes Menü → **ZERYON** (mit Chart-Icon)
2. Du siehst das React-Dashboard

---

## Schritt 6 — REST API testen

Öffne im Browser (oder Postman):

```
GET http://localhost:8888/wp-json/zeryon/v1/dashboard/overview
Header: X-WP-Nonce: [aus Dashboard-Seite auslesen]
```

Ohne Nonce bekommst du einen 401. Den Nonce findest du in der Browser-Konsole auf der Dashboard-Seite:
```js
window.ZERYON_CONFIG.nonce
```

---

## Häufige Fehler

### "Plugin konnte nicht aktiviert werden: zeryon-core"
→ PHP-Version prüfen: muss 8.0+ sein
```php
// In WP Admin → Tools → Site Health
```

### Dashboard lädt nicht / weißer Screen
→ Browser-Konsole öffnen (F12). Wenn du siehst:
- `ZERYON_CONFIG is not defined` → Dashboard-Plugin ist nicht aktiv
- `404 on dashboard.bundle.iife.js` → Deploy-Script nochmals ausführen
- `401 Unauthorized` → Capabilities nicht zugewiesen (Schritt 4)

### "Call to undefined function zeryon_container()"
→ Reihenfolge beim Aktivieren nicht eingehalten. Alle Plugins deaktivieren, dann von vorne in der richtigen Reihenfolge aktivieren.

### Tabellen fehlen
→ `ZERYON Data Store` deaktivieren und neu aktivieren. Das Migrations-System ist idempotent — läuft sicher mehrfach.

---

## Nächste Schritte nach erfolgreichem Deploy

1. **LearnDash-Kurs erstellen** → als Student abschließen → prüfen ob Event in `zeryon_training_events` landet
2. **KPI definieren** → REST API: `POST /wp-json/zeryon/v1/kpi`
3. **KPI-Training verknüpfen** → REST API: `POST /wp-json/zeryon/v1/mapping`
4. **ROI-Job triggern** → REST API: `POST /wp-json/zeryon/v1/jobs/roi-computation/trigger`

---

## Plugins deinstallieren (für sauberen Neustart)

```bash
# Alle ZERYON-Tabellen löschen (Vorsicht: löscht alle Daten!)
wp eval '
global $wpdb;
$tables = $wpdb->get_results("SHOW TABLES LIKE \"zeryon_%\"", ARRAY_N);
foreach($tables as $t) {
    $wpdb->query("DROP TABLE IF EXISTS {$t[0]}");
    echo "Dropped: {$t[0]}\n";
}
'
```

Dann alle ZERYON-Plugins deaktivieren und löschen.
