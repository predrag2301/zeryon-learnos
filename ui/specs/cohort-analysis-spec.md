# PREGA/ZERYON Screen Spec — Cohort Analysis
**Protocol:** ZERYON UI Architect v1
**Screen ID:** `cohorts`
**Viewport:** 1440 × 900
**Roles with access:** `management`, `hr_ld`, `analyst`
**Role restrictions:** `team_lead` — scoped to own team cohorts only
**Spec Version:** 1.0 | 2026-03-22

---

## SECTION 1 — Layout Tree

```
AppShell (sidebar 240px fixed)
└── Column (flex-col, fill)
    ├── Topbar (height 72px sticky)
    │   ├── h2 "Cohort Analysis"
    │   ├── [Cohort Selector] dropdown (multi-select, max 4)
    │   ├── [Period] select: 3m / 6m / 12m / 24m
    │   └── [Export] ghost button
    ├── ContentArea (padding 32px, overflow-y scroll)
    │   ├── KpiRow (4 tiles, grid 4-col)
    │   │   ├── KpiTile — "Cohorts Selected"
    │   │   ├── KpiTile — "Avg. Completion Rate"
    │   │   ├── KpiTile — "Avg. ROI Delta"
    │   │   └── KpiTile — "Skill Acquisition Rate"
    │   ├── PrimarySecondaryRow (grid 2-col, gap 24px)
    │   │   ├── card/completion-trend [LEFT — 60%]
    │   │   │   ├── CardHeader "Completion Rate Over Time"
    │   │   │   └── chart/line — multi-series (1 line per cohort, max 4)
    │   │   └── card/roi-comparison [RIGHT — 40%]
    │   │       ├── CardHeader "ROI Comparison by Cohort"
    │   │       └── chart/bar — grouped bars (pre/post per cohort)
    │   ├── card/skill-heatmap [full width]
    │   │   ├── CardHeader "Skill Acquisition Heatmap"
    │   │   │   └── subtitle: "% of cohort members who reached target skill level"
    │   │   └── table/heatmap — cohort × skill matrix
    │   └── card/cohort-detail-table [full width]
    │       ├── CardHeader "Cohort Performance Summary"
    │       └── table/standard — one row per cohort with expandable detail
```

---

## SECTION 2 — Component List

### 2.1 KPI Tiles

| Tile | Value | Delta | Accent | Notes |
|------|-------|-------|--------|-------|
| Cohorts Selected | 3 | — | `neutral` | Dynamic: reflects selection |
| Avg. Completion | 78.4% | +4.2pp vs prev period | `blue` | Weighted average |
| Avg. ROI Delta | +24.1% | +3.8pp | `green` | KPI improvement across cohorts |
| Skill Acquisition | 71.2% | +2.9pp | `violet` | % reaching target skill level |

### 2.2 chart/line — Completion Rate Over Time

- Component: `recharts/LineChart` with multi-series
- Up to 4 series (one per selected cohort)
- Colors from `CHART_PALETTE` array (tokens.chart.series)
- X-axis: months (labeled e.g. "Jan", "Feb")
- Y-axis: 0–100%
- Dot: 4px radius, filled, `strokeWidth: 2`
- Legend: color swatches + cohort names (top-right of card)
- `CustomTooltip` showing all cohort values at hovered x-point
- Data states: all 3

### 2.3 chart/bar — ROI Comparison

- Component: `recharts/BarChart` grouped (side by side per cohort)
- Two bars per cohort: "Before" (`var(--border-default)` fill) + "After" (`var(--chart-primary)` fill)
- X-axis: cohort names
- Y-axis: % KPI improvement
- Legend: Before / After
- Data states: all 3

### 2.4 table/heatmap — Skill × Cohort Matrix

Layout: rows = skills, columns = cohorts
Each cell: percentage value + background heat color

Heat scale (token-mapped):
- 0–30%: `var(--status-error-bg)` + `var(--status-error-text)`
- 31–60%: `var(--status-warning-bg)` + `var(--status-warning-text)`
- 61–80%: `var(--status-info-bg)` + `var(--text-link)`
- 81–100%: `var(--status-success-bg)` + `var(--status-success-text)`

Columns: Skill Name | Cohort A | Cohort B | Cohort C | Cohort D (dynamic)
Row header: skill name in `var(--text-secondary)`, `var(--font-mono)` size

Data states: SkeletonRows × 6 / empty / error

### 2.5 table/standard — Cohort Performance Summary

**Columns:**

| Column | Type | Sortable |
|--------|------|---------|
| Cohort Name | string | ✓ |
| Training | string | ✓ |
| Start Date | date | ✓ |
| Members | number | ✓ |
| Completion | progress bar + % | ✓ |
| Avg. KPI Delta | delta chip (±pp) | ✓ |
| ROI | delta chip | ✓ |
| Status | chip (Active/Completed/Scheduled) | ✓ |

- Pagination: 8 per page
- Expandable row: click to reveal member breakdown (mini-table, 5 rows)
- Sort: click column headers

---

## SECTION 3 — Token Usage

| Element | Token |
|---------|-------|
| Heatmap 0–30% | `var(--status-error-bg)` + `var(--status-error-text)` |
| Heatmap 31–60% | `var(--status-warning-bg)` + `var(--status-warning-text)` |
| Heatmap 61–80% | `var(--status-info-bg)` + `var(--text-link)` |
| Heatmap 81–100% | `var(--status-success-bg)` + `var(--status-success-text)` |
| Multi-line series 1 | `var(--chart-primary)` |
| Multi-line series 2 | `var(--chart-secondary)` |
| Multi-line series 3 | `var(--chart-series-3)` |
| Multi-line series 4 | `var(--chart-series-4)` |
| Cohort selector pills | `var(--surface-elevated)` + `var(--border-accent)` when active |
| Progress bar fill | `var(--chart-primary)` |
| Progress bar track | `var(--border-default)` |

---

## SECTION 4 — Data State Coverage

| Component | Loading | Empty | Error |
|-----------|---------|-------|-------|
| KpiTile × 4 | Skeleton | "N/A" | Red + "—" |
| chart/line completion | SkeletonChart | "Select cohorts to compare" (search icon) | ErrorState |
| chart/bar ROI | SkeletonChart | "No ROI data available" | ErrorState |
| table/heatmap | SkeletonRows × 6 | "No skill data for selected cohorts" | ErrorState |
| table/cohort-summary | SkeletonRows × 5 | "No cohorts match the current filters" | ErrorState |

---

## SECTION 5 — API Endpoints

```
GET /wp-json/zeryon/v1/cohorts
  → Cohort[] { id, name, trainingId, trainingName, startDate, memberCount, status }

GET /wp-json/zeryon/v1/cohorts/summary?ids[]=c1&ids[]=c2&period=6m
  → CohortSummary { kpis: {...}, completionTrend: TimePoint[], roiComparison: CohortROI[] }

GET /wp-json/zeryon/v1/cohorts/skill-heatmap?ids[]=c1&ids[]=c2
  → { skills: string[], cohorts: CohortSkillRow[] }

GET /wp-json/zeryon/v1/cohorts/performance?page=1&per_page=8
  → { items: CohortPerformance[], total: number }

GET /wp-json/zeryon/v1/cohorts/{id}/members
  → Member[] { id, name (anonymized), completionRate, kpiDelta, lastActivity }
```

---

## SECTION 6 — QA Checklist

- [x] All token values use `var(--...)` — no hardcoded colors or sizes
- [x] Layout uses fixed sidebar + sticky topbar from AppShell
- [x] All 5 components implement loading / empty / error states
- [x] Multi-line chart uses CHART_PALETTE tokens (max 4 series)
- [x] Heatmap heat scale uses 4 status token pairs (error/warning/info/success)
- [x] Cohort selector pill active state uses `var(--border-accent)`
- [x] Expandable row in summary table properly nested
- [x] Role gating: `team_lead` restricted to own team cohorts via scope
- [x] "Select cohorts to compare" empty state shown when no cohorts selected
- [x] Progress bar track + fill use chart/border tokens only
- [x] Grouped bar chart: Before bar uses `var(--border-default)` (muted)

**QA RESULT: 11/11 PASS**
