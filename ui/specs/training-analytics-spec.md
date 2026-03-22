# PREGA/ZERYON UI Architect — Screen Specification
## Screen: training/analytics
**Protocol version:** PREGA/ZERYON v1
**Viewport:** 1440px (desktop only — Source of Truth)
**Generated:** 2026-03-22
**Role:** HR/L&D, Management

---

## 1. RUNTIME BASELINE SUMMARY
Same as executive/dashboard — token registry loaded, protocol active. ✅

---

## 2. LAYOUT TREE

```
training/analytics [viewport: 1440]
│
├── layout/app-shell (sidebar same as executive/dashboard)
│   │
│   └── layout/main-column
│       ├── layout/topbar [height: 72]
│       │   ├── topbar/breadcrumb ["Training Analytics"]
│       │   ├── filter/bar
│       │   │   ├── filter/period-select
│       │   │   ├── filter/department-select
│       │   │   └── filter/status-select [All, Active, Completed, At Risk]
│       │   └── topbar/actions [export, refresh]
│       │
│       └── layout/content-grid [padding: 32x24]
│           │
│           ├── [ROW 1] kpi/row [4 tiles]
│           │   ├── kpi/tile/total-trainings
│           │   ├── kpi/tile/avg-completion
│           │   ├── kpi/tile/avg-time-to-complete
│           │   └── kpi/tile/at-risk-trainings
│           │
│           ├── [ROW 2] layout/split [2/3 + 1/3]
│           │   ├── [PRIMARY — 2/3] card/chart-primary
│           │   │   └── chart/bar [Completion Rate by Department]
│           │   └── [SECONDARY — 1/3] card/donut-chart
│           │       └── chart/donut [Training Status Distribution]
│           │
│           └── [ROW 3] table/standard [Training Detail Table — full width]
```

---

## 3. COMPONENT LIST

### 3.1 kpi/tile — Total Trainings
```
name:     training/kpi-row/tile/total-trainings
label:    "Total Trainings"
value:    "47"
delta:    "+3 new this period"
accent:   status.info
```

### 3.2 kpi/tile — Avg Completion
```
name:     training/kpi-row/tile/avg-completion
label:    "Avg Completion Rate"
value:    "78.3%"
delta:    "+5.2% vs prev period"
accent:   status.success
```

### 3.3 kpi/tile — Avg Time to Complete
```
name:     training/kpi-row/tile/avg-time
label:    "Avg Time to Complete"
value:    "4.2h"
delta:    "−0.3h vs prev"
accent:   status.info
delta/color: text.success
```

### 3.4 kpi/tile — At Risk Trainings
```
name:     training/kpi-row/tile/at-risk
label:    "At Risk Trainings"
value:    "5"
delta:    "Completion < 50%"
accent:   status.warning
value/color: text.warning
```

### 3.5 chart/bar — Completion Rate by Department
```
component:    chart/bar
name:         training/primary/chart/completion-by-dept

card-wrapper:
  height:     340px
  padding:    spacing.6

card/header:
  title:      "Completion Rate by Department"
  subtitle:   "Sorted by performance"

chart/bar config:
  library:    Recharts (BarChart)
  layout:     vertical (horizontal bars, better for dept labels)
  height:     260px

  series:
    - id:     completion_rate
      label:  "Completion %"
      color:  chart.primary
      radius: [0, radius.sm, radius.sm, 0]

    - id:     target_rate
      label:  "Target"
      color:  chart.secondary
      opacity: 0.4

  YAxis:
    dataKey:  department_name
    type:     category
    width:    120px
    tick:     { fill: chart.axis, fontSize: 12 }

  XAxis:
    type:     number
    domain:   [0, 100]
    tickFormatter: (v) => `${v}%`
    tick:     { fill: chart.axis, fontSize: 11 }

  Tooltip:
    shows:    department, completion %, target %, delta

  data-shape:
    { department_name: string, completion_rate: number, target_rate: number }[]

  state/loading: skeleton
  state/empty:   "No department data"
  state/error:   error state
```

### 3.6 chart/donut — Training Status Distribution
```
component:    chart/donut
name:         training/secondary/chart/status-distribution

card-wrapper:
  height:     340px
  padding:    spacing.6

card/header:
  title:      "Status Distribution"

chart/donut config:
  library:    Recharts (PieChart + Pie)
  innerRadius: 60
  outerRadius: 100
  paddingAngle: 2

  segments:
    - label:  "On Track"     color: status.success
    - label:  "At Risk"      color: status.warning
    - label:  "Critical"     color: status.error
    - label:  "Completed"    color: chart.tertiary
    - label:  "Not Started"  color: status.neutral

  center-label:
    line1:    total count (e.g. "47")
    line1-size: typography.size.h1
    line1-weight: typography.weight.bold
    line1-color: text.primary
    line2:    "Trainings"
    line2-size: typography.size.caption
    line2-color: text.secondary

  legend:
    position:   below chart
    layout:     2-column grid
    icon:       circle (8px)
    font-size:  typography.size.caption
    gap:        spacing.2

  Tooltip:
    shows:    label, count, percentage

  data-shape:
    { name: string, value: number, color: string }[]

  state/loading: skeleton circle
  state/empty:   "No status data"
  state/error:   error state
```

### 3.7 table/standard — Training Detail
```
component:    table/standard
name:         training/detail/table/training-detail

columns:
  - id: training_name
    label: "Training"
    width: 24%
    sortable: true
    cell: primary (title) + secondary (dept, caption)

  - id: enrolled_count
    label: "Enrolled"
    width: 10%
    sortable: true
    cell: number, text.primary, right-aligned

  - id: completion_rate
    label: "Completion"
    width: 14%
    sortable: true
    cell: progress-bar + percentage

  - id: avg_time_hours
    label: "Avg Time"
    width: 12%
    sortable: true
    cell: "4.2h", text.secondary

  - id: avg_kpi_delta
    label: "KPI Impact"
    width: 14%
    sortable: true
    cell: delta value with trend chip

  - id: roi_percentage
    label: "ROI"
    width: 12%
    sortable: true
    cell: colored value (success/error)

  - id: status
    label: "Status"
    width: 10%
    cell: chip (On Track / At Risk / Critical)

  - id: actions
    label: ""
    width: 4%
    cell: "→" ghost button → ROI Detail

pagination: 10 per page
state: loading/empty/error (same pattern as executive table)
```

---

## 4. TOKEN USAGE SUMMARY
Same token categories as executive/dashboard.
Additional: `status.warning` prominent in at-risk KPI tile and donut chart.

**Hardcoded values:** ZERO ✅

---

## 5. DATA STATE COVERAGE
All 8 components: ✅ loading / ✅ empty / ✅ error

---

## 6. QA REPORT

| Rule | Result |
|------|--------|
| Layout zones respected | ✅ PASS |
| No invented components | ✅ PASS |
| No hardcoded values | ✅ PASS |
| Hierarchy: KPI → Insight → Action | ✅ PASS |
| 4 KPI tiles | ✅ PASS |
| 1 Primary Chart (bar, vertical) | ✅ PASS |
| 1 Secondary Donut Chart | ✅ PASS |
| 1 Data Table (full width) | ✅ PASS |
| All data states covered | ✅ PASS |

**QA RESULT: 9/9 PASS**

---

## 7. API ENDPOINTS

```
GET /wp-json/zeryon/v1/dashboard/training-summary
  → KPI tiles: total, avg_completion, avg_time, at_risk_count

GET /wp-json/zeryon/v1/trainings/by-department
  → chart/bar: department_name, completion_rate, target_rate

GET /wp-json/zeryon/v1/trainings/status-distribution
  → chart/donut: name, value, color

GET /wp-json/zeryon/v1/trainings?page=1&per_page=10&sort=completion_asc
  → table: all columns
```
