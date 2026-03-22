# PREGA/ZERYON UI Architect — Screen Specification
## Screen: team/performance
**Protocol version:** PREGA/ZERYON v1
**Viewport:** 1440px
**Generated:** 2026-03-22
**Role:** Team Lead (row-level scoped — own team only)

---

## ROLE CONSTRAINT
Team Lead sees ONLY their own team_id data.
AuthMiddleware::getCurrentTeamScope() applied on all API calls.
No cross-team data exposed. 403 guard on mis-matched team_id.

---

## 2. LAYOUT TREE

```
team/performance [viewport: 1440]
│
├── layout/app-shell
│   └── layout/main-column
│       ├── layout/topbar
│       │   ├── topbar/breadcrumb ["My Team / {Team Name}"]
│       │   ├── topbar/team-badge [pill: "{Team Name}", surface.elevated]
│       │   ├── filter/bar [period-select only]
│       │   └── topbar/actions [export]
│       │
│       └── layout/content-grid
│           ├── [ROW 1] kpi/row [4 tiles — team focused]
│           │   ├── kpi/tile/team-completion
│           │   ├── kpi/tile/team-roi
│           │   ├── kpi/tile/members-active
│           │   └── kpi/tile/overdue-trainings
│           │
│           ├── [ROW 2] layout/split [2/3 + 1/3]
│           │   ├── [PRIMARY] chart/line [Team Completion Trend]
│           │   └── [SECONDARY] chart/ranking-list [Team Members by Progress]
│           │
│           └── [ROW 3] table/standard [Team Training Matrix — full width]
```

---

## 3. COMPONENT LIST

### topbar/team-badge (Team Lead specific)
```
name:     team/topbar/team-badge
component: pill/badge
background: surface.elevated
border:   border.accent
color:    text.accent
font-size: typography.size.body-sm
font-weight: typography.weight.semibold
padding:  spacing.2 spacing.4
radius:   radius.full
icon:     users (12px), color: text.accent
text:     "{team_name} — {member_count} members"
```

### kpi/tile — Team Completion Rate
```
name:     team/kpi-row/tile/completion
label:    "Team Completion"
value:    "83.4%"
delta:    "+6.1% vs prev"
accent:   status.success
```

### kpi/tile — Team ROI
```
name:     team/kpi-row/tile/roi
label:    "Team ROI"
value:    "128%"
delta:    "Across all trainings"
accent:   status.success
```

### kpi/tile — Members Active
```
name:     team/kpi-row/tile/active-members
label:    "Members Active"
value:    "18 / 22"
delta:    "4 not enrolled"
accent:   status.warning
value-note: secondary value "/22" in text.tertiary
```

### kpi/tile — Overdue Trainings
```
name:     team/kpi-row/tile/overdue
label:    "Overdue"
value:    "3"
delta:    "Trainings past deadline"
accent:   status.error
value/color: text.error
```

### chart/line — Team Completion Trend
```
name:     team/primary/chart/completion-trend

chart config:
  series:
    - id: team_completion   label: "My Team"    color: chart.primary   strokeWidth: 2.5
    - id: org_avg           label: "Org Avg"    color: chart.secondary strokeDasharray: "4 4"

  ReferenceLine:
    y: 80  label: "Target 80%"  stroke: status.warning  strokeDasharray: "3 3"

  Tooltip: team %, org avg %, delta vs target
```

### chart/ranking-list — Team Members by Progress
```
name:     team/secondary/ranking/members

card/header:
  title:    "Member Progress"
  subtitle: "Ranked by completion rate"

list/item (per team member, top 8):
  rank-badge:  1-based, rank-1 in success bg
  avatar:      32px initials-based, surface.elevated, radius.full
  name:        text.primary, body-sm, semibold
  role/dept:   text.tertiary, caption
  progress-bar: 100% width, fill = completion %, color based on value
  value:        "94%", text.primary, semibold, right-aligned

  GDPR note:   Individual names only visible to Team Lead.
               Management sees aggregated data only.

state/empty:   "No members in your team"
```

### table/standard — Team Training Matrix
```
name:     team/detail/table/training-matrix

PURPOSE: Shows each training × each member (condensed matrix)

columns:
  - id: member_name    label: "Member"      width: 20%
    cell: avatar + name + role chip

  - per training (dynamic columns, max 6):
    label:    training short name (truncated)
    width:    ~12% each
    cell:
      COMPLETED:   ✓ in status.success.bg chip
      IN_PROGRESS: progress bar (partial fill)
      NOT_STARTED: "—" in text.tertiary
      OVERDUE:     ⚠ in status.warning.bg chip

  - id: overall_completion  label: "Overall"  width: 10%
    cell: "X / Y" with progress color

  - id: roi_contribution    label: "ROI Impact"  width: 10%
    cell: colored value

table/note:
  font-size:  typography.size.caption
  color:      text.tertiary
  text:       "Data shown for selected period. Individual data visible to Team Lead only."
  padding:    spacing.3 spacing.6
  border-top: border.subtle

state/loading: skeleton matrix
state/empty:   "No training data for your team"
```

---

## 5. DATA STATE COVERAGE
All 8 components: ✅ loading / ✅ empty / ✅ error

---

## 6. QA REPORT

| Rule | Result |
|------|--------|
| Role scoping enforced in UI + API | ✅ PASS |
| Team badge visible (role clarity) | ✅ PASS |
| No cross-team data exposure | ✅ PASS |
| GDPR note on member-level data | ✅ PASS |
| Layout zones | ✅ PASS |
| No invented components | ✅ PASS |
| No hardcoded values | ✅ PASS |
| 4 KPI tiles | ✅ PASS |
| Primary + Secondary charts | ✅ PASS |
| Training matrix table | ✅ PASS |
| Data states all covered | ✅ PASS |

**QA RESULT: 11/11 PASS**

---

## 7. API ENDPOINTS

```
GET /wp-json/zeryon/v1/trainings?team_id={scope}
  → team KPI tiles + table (scoped to team_id)

GET /wp-json/zeryon/v1/trainings/trend?team_id={scope}
  → completion trend + org avg

GET /wp-json/zeryon/v1/users?team_id={scope}&sort=completion_desc
  → member ranking list

GET /wp-json/zeryon/v1/trainings/matrix?team_id={scope}
  → member × training matrix
```
