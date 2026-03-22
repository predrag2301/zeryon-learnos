# PREGA/ZERYON Screen Spec — GDPR Management
**Protocol:** ZERYON UI Architect v1
**Screen ID:** `gdpr`
**Viewport:** 1440 × 900
**Roles with access:** `management`, `hr_ld`
**Read-only access:** `analyst`
**Spec Version:** 1.0 | 2026-03-22

---

## SECTION 1 — Layout Tree

```
AppShell (sidebar 240px fixed)
└── Column (flex-col, fill)
    ├── Topbar (height 72px sticky)
    │   ├── h2 "GDPR Management"
    │   └── [Export Report] ghost button
    ├── ContentArea (padding 32px, overflow-y scroll)
    │   ├── KpiRow (4 tiles, grid 4-col)
    │   │   ├── KpiTile — "Data Subjects"
    │   │   ├── KpiTile — "Pending Deletions"
    │   │   ├── KpiTile — "Consents Active"
    │   │   └── KpiTile — "Avg. Retention (days)"
    │   ├── PrimarySecondaryRow (grid 2-col, gap 24px)
    │   │   ├── card/retention-policy  [LEFT — 60%]
    │   │   │   ├── CardHeader "Data Retention by Category"
    │   │   │   └── chart/bar — horizontal retention periods
    │   │   └── card/consent-status    [RIGHT — 40%]
    │   │       ├── CardHeader "Consent Status Distribution"
    │   │       └── chart/donut — active / withdrawn / pending
    │   ├── card/deletion-queue [full width]
    │   │   ├── CardHeader "Deletion Request Queue"
    │   │   │   └── filter chips: All / Pending / Processing / Completed
    │   │   └── table/standard — subject requests
    │   └── card/audit-log [full width]
    │       ├── CardHeader "Data Access Audit Log"
    │       └── table/standard — access events
```

---

## SECTION 2 — Component List

### 2.1 KPI Tiles

| Tile | Value | Delta | Accent | Notes |
|------|-------|-------|--------|-------|
| Data Subjects | 1,247 | +12 this month | `blue` | Total registered data subjects |
| Pending Deletions | 3 | −5 vs last month | `amber` | SLA: 30 days to process |
| Consents Active | 94.2% | +1.1pp | `green` | Of all data subjects |
| Avg. Retention | 365 d | 0 | `neutral` | Configured per category |

### 2.2 chart/bar — Retention Policy (Horizontal)

- Component: `recharts/BarChart` horizontal
- Data shape: `{ category: string, days: number, maxDays: number }`
- Categories: Training Records, LMS Activity Logs, Performance KPIs, Personal Data, Anonymized Data
- Bar fill: `var(--chart-primary)` with opacity 80%
- Reference line at legal minimum (90 days) in `var(--status-warning-text)`
- X-axis: 0–730 days
- Data states: loading (SkeletonChart) / empty / error

### 2.3 chart/donut — Consent Distribution

- Component: `recharts/PieChart`
- Data: `{ name: string, value: number, color: string }`
- Segments: Active (green), Withdrawn (red), Pending Review (amber)
- Center label: total count + "subjects"
- Legend: 3-item grid below chart
- Data states: all 3

### 2.4 table/standard — Deletion Queue

**Columns:**

| Column | Type | Sortable |
|--------|------|---------|
| Request ID | string mono | — |
| Subject (anonymized) | string | — |
| Requested | date | ✓ |
| Category | chip | ✓ |
| Status | chip (Pending/Processing/Completed) | ✓ |
| SLA Due | date (color: red if overdue) | ✓ |
| Actions | button (Process / View) | — |

- Pagination: 8 per page
- Filter chips above table: All / Pending / Processing / Completed
- `management` + `hr_ld`: can click Process; `analyst`: view only
- Row: overdue rows get `var(--status-error-bg)` background tint

### 2.5 table/standard — Audit Log

**Columns:**

| Column | Type | Sortable |
|--------|------|---------|
| Timestamp | datetime | ✓ |
| Actor | string (role badge) | — |
| Action | chip (VIEW/EXPORT/DELETE/ANONYMIZE) | ✓ |
| Data Category | string | ✓ |
| Subject (anonymized) | string | — |
| IP / System | string mono | — |

- Pagination: 10 per page
- Read-only for all roles
- Immutable log — no delete/edit actions

---

## SECTION 3 — Token Usage

| Element | Token |
|---------|-------|
| Page background | `var(--surface-page)` |
| Card background | `var(--surface-card)` |
| Topbar | `var(--surface-topbar)` |
| Table row hover | `var(--surface-elevated)` |
| Overdue row bg | `var(--status-error-bg)` |
| Pending chip | `var(--status-warning-bg)` / `var(--status-warning-text)` |
| Active chip | `var(--status-success-bg)` / `var(--status-success-text)` |
| Error chip | `var(--status-error-bg)` / `var(--status-error-text)` |
| Mono font | `var(--font-mono)` |
| Audit log action badge | `var(--status-info-bg)` / `var(--text-link)` |

---

## SECTION 4 — Data State Coverage

| Component | Loading | Empty | Error |
|-----------|---------|-------|-------|
| KpiTile × 4 | SkeletonRows | "N/A" | Red border + "—" |
| chart/bar retention | SkeletonChart | "No policies configured" | ErrorState |
| chart/donut consent | SkeletonChart | "No consent data" | ErrorState |
| table/deletion-queue | SkeletonRows × 5 | "No deletion requests" (check icon) | ErrorState |
| table/audit-log | SkeletonRows × 5 | "No audit events recorded" | ErrorState |

---

## SECTION 5 — API Endpoints

```
GET /wp-json/zeryon/v1/gdpr/summary
  → { subjects: number, pendingDeletions: number, activeConsents: number, avgRetentionDays: number }

GET /wp-json/zeryon/v1/gdpr/retention-policies
  → RetentionPolicy[] { category, days, maxDays }

GET /wp-json/zeryon/v1/gdpr/consent-distribution
  → ConsentSegment[] { name, value, color }

GET /wp-json/zeryon/v1/gdpr/deletion-queue?status=all&page=1&per_page=8
  → { items: DeletionRequest[], total: number }

GET /wp-json/zeryon/v1/gdpr/audit-log?page=1&per_page=10
  → { items: AuditEntry[], total: number }

POST /wp-json/zeryon/v1/gdpr/deletion-queue/{id}/process
  → { success: boolean }
  Header: X-WP-Nonce
```

---

## SECTION 6 — QA Checklist

- [x] All token values use `var(--...)` — no hardcoded colors or sizes
- [x] Layout uses fixed sidebar + sticky topbar from AppShell
- [x] All 5 components implement loading / empty / error states
- [x] Role gating: Process button visible only to `management` + `hr_ld`
- [x] Overdue row highlighting uses status token, not hardcoded red
- [x] Audit log is read-only (immutable) for all roles
- [x] Anonymized identifiers only — no real PII in table display
- [x] Deletion SLA due date colored `var(--status-error-text)` when overdue
- [x] Consent donut center label uses `var(--text-primary)` + `var(--text-tertiary)`
- [x] Pagination implemented for both tables

**QA RESULT: 10/10 PASS**
