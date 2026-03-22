/**
 * ZERYON — Cohort Analysis Screen
 * PREGA/ZERYON UI Architect v1 | spec: cohort-analysis-spec.md
 *
 * Roles: management, hr_ld, analyst (full), team_lead (scoped to own team)
 * Displays: multi-cohort comparison, completion trend, ROI bar chart,
 *            skill acquisition heatmap, cohort performance summary table
 */

import React, { useState, useEffect } from 'react';
import {
  LineChart, Line, BarChart, Bar, XAxis, YAxis,
  Tooltip, ResponsiveContainer, CartesianGrid, Legend,
} from 'recharts';
import { Card, CardHeader, SkeletonRows, SkeletonChart, EmptyState, ErrorState, Chip } from './Card';
import { KpiTile, KpiRow } from './KpiTile';

// ─── Types ────────────────────────────────────────────────────────────────────

interface Cohort {
  id:           string;
  name:         string;
  trainingName: string;
  startDate:    string;
  memberCount:  number;
  status:       'Active' | 'Completed' | 'Scheduled';
  completionRate: number;
  avgKpiDelta:    number;
  avgRoi:         number;
}

interface TrendPoint { month: string; [cohortId: string]: number | string }
interface RoiBar     { cohort: string; before: number; after: number }

interface SkillRow {
  skill:   string;
  [cohortId: string]: number | string;
}

// ─── Mock Data ────────────────────────────────────────────────────────────────

const ALL_COHORTS: Cohort[] = [
  { id: 'c1', name: 'Q1 2025 Leadership',   trainingName: 'Leadership Essentials', startDate: '2025-01-15', memberCount: 24, status: 'Completed', completionRate: 92, avgKpiDelta: 18.4, avgRoi: 31.2 },
  { id: 'c2', name: 'Q2 2025 Digital',      trainingName: 'Digital Transformation', startDate: '2025-04-01', memberCount: 31, status: 'Completed', completionRate: 87, avgKpiDelta: 14.1, avgRoi: 24.8 },
  { id: 'c3', name: 'Q3 2025 Sales',        trainingName: 'Sales Excellence',       startDate: '2025-07-10', memberCount: 18, status: 'Completed', completionRate: 94, avgKpiDelta: 22.7, avgRoi: 38.5 },
  { id: 'c4', name: 'Q4 2025 Data Lit.',    trainingName: 'Data Literacy',          startDate: '2025-10-01', memberCount: 27, status: 'Active',    completionRate: 71, avgKpiDelta: 11.3, avgRoi: 19.4 },
  { id: 'c5', name: 'Q1 2026 Innovation',   trainingName: 'Innovation Methods',     startDate: '2026-01-20', memberCount: 22, status: 'Active',    completionRate: 48, avgKpiDelta:  7.8, avgRoi: 12.1 },
];

const TREND_DATA: TrendPoint[] = [
  { month: 'Jan', c1: 22, c2: 0,  c3: 0,  c4: 0  },
  { month: 'Feb', c1: 45, c2: 0,  c3: 0,  c4: 0  },
  { month: 'Mar', c1: 68, c2: 0,  c3: 0,  c4: 0  },
  { month: 'Apr', c1: 85, c2: 18, c3: 0,  c4: 0  },
  { month: 'May', c1: 92, c2: 44, c3: 0,  c4: 0  },
  { month: 'Jun', c1: 92, c2: 71, c3: 0,  c4: 0  },
  { month: 'Jul', c1: 92, c2: 87, c3: 21, c4: 0  },
  { month: 'Aug', c1: 92, c2: 87, c3: 55, c4: 0  },
  { month: 'Sep', c1: 92, c2: 87, c3: 82, c4: 0  },
  { month: 'Oct', c1: 92, c2: 87, c3: 94, c4: 15 },
  { month: 'Nov', c1: 92, c2: 87, c3: 94, c4: 42 },
  { month: 'Dec', c1: 92, c2: 87, c3: 94, c4: 67 },
];

const ROI_DATA: RoiBar[] = [
  { cohort: 'Q1 Leadership',  before: 0, after: 31.2 },
  { cohort: 'Q2 Digital',     before: 0, after: 24.8 },
  { cohort: 'Q3 Sales',       before: 0, after: 38.5 },
  { cohort: 'Q4 Data Lit.',   before: 0, after: 19.4 },
];

const SKILLS = ['Strategic Thinking', 'Data Analysis', 'Communication', 'Leadership', 'Innovation', 'Digital Tools'];
const SKILL_HEAT: SkillRow[] = [
  { skill: 'Strategic Thinking', c1: 88, c2: 62, c3: 45, c4: 71 },
  { skill: 'Data Analysis',      c1: 54, c2: 91, c3: 38, c4: 85 },
  { skill: 'Communication',      c1: 92, c2: 78, c3: 89, c4: 66 },
  { skill: 'Leadership',         c1: 95, c2: 41, c3: 72, c4: 33 },
  { skill: 'Innovation',         c1: 67, c2: 55, c3: 58, c4: 49 },
  { skill: 'Digital Tools',      c1: 44, c2: 88, c3: 31, c4: 77 },
];

// ─── Constants ────────────────────────────────────────────────────────────────

const CHART_PALETTE = [
  'var(--chart-primary)',
  'var(--chart-secondary)',
  'var(--chart-series-3)',
  'var(--chart-series-4)',
];

const PALETTE_FALLBACK = ['#60a5fa', '#a78bfa', '#34d399', '#fb923c'];

const STATUS_CHIP: Record<Cohort['status'], 'success' | 'info' | 'neutral'> = {
  Completed: 'success',
  Active:    'info',
  Scheduled: 'neutral',
};

// ─── Heatmap Cell ─────────────────────────────────────────────────────────────

function heatStyle(val: number): React.CSSProperties {
  if (val >= 81) return { background: 'var(--status-success-bg)', color: 'var(--status-success-text)' };
  if (val >= 61) return { background: 'var(--status-info-bg)',    color: 'var(--text-link)' };
  if (val >= 31) return { background: 'var(--status-warning-bg)', color: 'var(--status-warning-text)' };
  return           { background: 'var(--status-error-bg)',   color: 'var(--status-error-text)' };
}

// ─── Custom Tooltip ───────────────────────────────────────────────────────────

function TrendTooltip({ active, payload, label, selectedCohorts }: any) {
  if (!active || !payload?.length) return null;
  return (
    <div style={{
      background: 'var(--surface-elevated)',
      border: '1px solid var(--border-default)',
      borderRadius: 'var(--radius-md)',
      padding: 'var(--spacing-3)',
      minWidth: 140,
      fontSize: 'var(--text-size-body-sm)',
    }}>
      <div style={{ color: 'var(--text-tertiary)', marginBottom: 6, fontSize: 'var(--text-size-caption)' }}>{label}</div>
      {payload.map((p: any, i: number) => (
        <div key={i} style={{ display: 'flex', alignItems: 'center', gap: 6, marginBottom: 2 }}>
          <div style={{ width: 8, height: 8, borderRadius: '50%', background: p.stroke, flexShrink: 0 }} />
          <span style={{ color: 'var(--text-secondary)' }}>{p.name}</span>
          <span style={{ marginLeft: 'auto', color: 'var(--text-primary)', fontWeight: 'var(--font-weight-medium)', fontFamily: 'var(--font-mono)' }}>
            {p.value}%
          </span>
        </div>
      ))}
    </div>
  );
}

// ─── Cohort Selector ──────────────────────────────────────────────────────────

function CohortSelector({ cohorts, selected, onToggle }: {
  cohorts: Cohort[];
  selected: string[];
  onToggle: (id: string) => void;
}) {
  return (
    <div style={{ display: 'flex', gap: 'var(--spacing-2)', flexWrap: 'wrap' }}>
      {cohorts.slice(0, 4).map((c, i) => {
        const isActive = selected.includes(c.id);
        return (
          <button
            key={c.id}
            onClick={() => onToggle(c.id)}
            style={{
              display: 'flex', alignItems: 'center', gap: 6,
              padding: '4px 12px',
              borderRadius: 'var(--radius-full)',
              border: '1px solid',
              borderColor: isActive ? 'var(--border-accent)' : 'var(--border-default)',
              background: isActive ? 'var(--surface-accent)' : 'transparent',
              cursor: 'pointer',
              fontFamily: 'var(--font-sans)',
              fontSize: 'var(--text-size-body-sm)',
              color: isActive ? 'var(--text-link)' : 'var(--text-secondary)',
              transition: 'all var(--transition-fast)',
            }}
          >
            <div style={{
              width: 8, height: 8, borderRadius: '50%',
              background: isActive ? PALETTE_FALLBACK[i] : 'var(--border-default)',
              flexShrink: 0,
            }} />
            {c.name}
          </button>
        );
      })}
    </div>
  );
}

// ─── Progress Bar ─────────────────────────────────────────────────────────────

function ProgressBar({ value }: { value: number }) {
  return (
    <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
      <div style={{ flex: 1, height: 6, borderRadius: 3, background: 'var(--border-default)', overflow: 'hidden' }}>
        <div style={{
          height: '100%',
          width: `${Math.min(value, 100)}%`,
          borderRadius: 3,
          background: value >= 80 ? 'var(--status-success-text)' : value >= 50 ? 'var(--chart-primary)' : 'var(--status-warning-text)',
          transition: 'width 0.4s ease',
        }} />
      </div>
      <span style={{ fontSize: 'var(--text-size-body-sm)', color: 'var(--text-secondary)', fontFamily: 'var(--font-mono)', width: 36, textAlign: 'right' }}>
        {value}%
      </span>
    </div>
  );
}

// ─── Expandable Row ───────────────────────────────────────────────────────────

const MEMBER_DETAILS: Record<string, Array<{ name: string; rate: number; kpi: number }>> = {
  c1: [
    { name: 'MBR-****-001', rate: 100, kpi: 22 },
    { name: 'MBR-****-002', rate: 96,  kpi: 18 },
    { name: 'MBR-****-003', rate: 88,  kpi: 15 },
    { name: 'MBR-****-004', rate: 92,  kpi: 20 },
    { name: 'MBR-****-005', rate: 84,  kpi: 14 },
  ],
};

function CohortRow({ cohort, isExpanded, onToggle }: {
  cohort: Cohort;
  isExpanded: boolean;
  onToggle: () => void;
}) {
  const members = MEMBER_DETAILS[cohort.id] ?? [];

  return (
    <>
      <tr
        style={{ borderBottom: '1px solid var(--border-subtle)', cursor: 'pointer', transition: 'background var(--transition-fast)' }}
        onMouseEnter={e => { (e.currentTarget as HTMLElement).style.background = 'var(--surface-elevated)'; }}
        onMouseLeave={e => { (e.currentTarget as HTMLElement).style.background = isExpanded ? 'var(--surface-elevated)' : 'transparent'; }}
        onClick={onToggle}
      >
        <td style={{ padding: '10px 12px' }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
            <svg
              width={12} height={12} viewBox="0 0 24 24" fill="none" stroke="var(--text-tertiary)" strokeWidth="2"
              style={{ transform: isExpanded ? 'rotate(90deg)' : 'rotate(0deg)', transition: 'transform 0.2s ease', flexShrink: 0 }}
            >
              <polyline points="9 18 15 12 9 6" />
            </svg>
            <span style={{ color: 'var(--text-primary)', fontWeight: 'var(--font-weight-medium)' }}>{cohort.name}</span>
          </div>
        </td>
        <td style={{ padding: '10px 12px', color: 'var(--text-secondary)', fontSize: 'var(--text-size-body-sm)' }}>{cohort.trainingName}</td>
        <td style={{ padding: '10px 12px', color: 'var(--text-secondary)', fontSize: 'var(--text-size-body-sm)' }}>{cohort.startDate}</td>
        <td style={{ padding: '10px 12px', color: 'var(--text-primary)', fontFamily: 'var(--font-mono)', fontSize: 'var(--text-size-body-sm)' }}>{cohort.memberCount}</td>
        <td style={{ padding: '10px 12px', minWidth: 140 }}>
          <ProgressBar value={cohort.completionRate} />
        </td>
        <td style={{ padding: '10px 12px' }}>
          <span style={{
            padding: '2px 8px',
            borderRadius: 'var(--radius-sm)',
            background: cohort.avgKpiDelta > 0 ? 'var(--status-success-bg)' : 'var(--status-error-bg)',
            color: cohort.avgKpiDelta > 0 ? 'var(--status-success-text)' : 'var(--status-error-text)',
            fontSize: 'var(--text-size-caption)',
            fontFamily: 'var(--font-mono)',
            fontWeight: 'var(--font-weight-medium)',
          }}>
            {cohort.avgKpiDelta > 0 ? '+' : ''}{cohort.avgKpiDelta}%
          </span>
        </td>
        <td style={{ padding: '10px 12px' }}>
          <span style={{
            padding: '2px 8px',
            borderRadius: 'var(--radius-sm)',
            background: 'var(--status-success-bg)',
            color: 'var(--status-success-text)',
            fontSize: 'var(--text-size-caption)',
            fontFamily: 'var(--font-mono)',
            fontWeight: 'var(--font-weight-medium)',
          }}>
            +{cohort.avgRoi}%
          </span>
        </td>
        <td style={{ padding: '10px 12px' }}>
          <Chip variant={STATUS_CHIP[cohort.status]}>{cohort.status}</Chip>
        </td>
      </tr>

      {isExpanded && members.length > 0 && (
        <tr>
          <td colSpan={8} style={{ padding: 0, background: 'var(--surface-elevated)' }}>
            <div style={{ padding: '12px 24px 12px 48px' }}>
              <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: 'var(--text-size-body-sm)' }}>
                <thead>
                  <tr>
                    {['Member ID', 'Completion', 'KPI Delta'].map(h => (
                      <th key={h} style={{ padding: '4px 8px', textAlign: 'left', color: 'var(--text-tertiary)', fontSize: 'var(--text-size-caption)', fontWeight: 'var(--font-weight-medium)' }}>{h}</th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {members.map((m, i) => (
                    <tr key={i}>
                      <td style={{ padding: '4px 8px', fontFamily: 'var(--font-mono)', color: 'var(--text-tertiary)', fontSize: 'var(--text-size-caption)' }}>{m.name}</td>
                      <td style={{ padding: '4px 8px', width: 120 }}><ProgressBar value={m.rate} /></td>
                      <td style={{ padding: '4px 8px', color: 'var(--status-success-text)', fontFamily: 'var(--font-mono)', fontSize: 'var(--text-size-caption)' }}>+{m.kpi}%</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </td>
        </tr>
      )}
    </>
  );
}

// ─── Main Component ───────────────────────────────────────────────────────────

export interface CohortAnalysisProps {
  apiBase?: string;
  role?:    string;
}

export function CohortAnalysis({ apiBase: _apiBase, role: _role = 'management' }: CohortAnalysisProps) {
  const [isLoading, setIsLoading] = useState(true);
  const [selected,  setSelected]  = useState<string[]>(['c1', 'c2', 'c3']);
  const [expanded,  setExpanded]  = useState<string | null>(null);

  useEffect(() => {
    const t = setTimeout(() => setIsLoading(false), 800);
    return () => clearTimeout(t);
  }, []);

  const toggleCohort = (id: string) => {
    setSelected(prev =>
      prev.includes(id)
        ? prev.filter(x => x !== id)
        : prev.length < 4 ? [...prev, id] : prev
    );
  };

  // Filter trend data to selected cohorts
  const selectedCohorts = ALL_COHORTS.filter(c => selected.includes(c.id));

  // Computed KPIs
  const avgCompletion = selectedCohorts.length
    ? (selectedCohorts.reduce((s, c) => s + c.completionRate, 0) / selectedCohorts.length).toFixed(1)
    : '—';
  const avgKpiDelta = selectedCohorts.length
    ? (selectedCohorts.reduce((s, c) => s + c.avgKpiDelta, 0) / selectedCohorts.length).toFixed(1)
    : '—';
  const avgRoi = selectedCohorts.length
    ? (selectedCohorts.reduce((s, c) => s + c.avgRoi, 0) / selectedCohorts.length).toFixed(1)
    : '—';

  return (
    <div style={{ display: 'flex', flexDirection: 'column', flex: 1 }}>
      {/* Topbar */}
      <div style={{
        height:       'var(--layout-topbar-height)',
        background:   'var(--surface-topbar)',
        borderBottom: '1px solid var(--border-subtle)',
        display:      'flex',
        alignItems:   'center',
        justifyContent: 'space-between',
        padding:      '0 var(--spacing-8)',
        flexShrink:   0,
        gap:          'var(--spacing-6)',
      }}>
        <div style={{ flexShrink: 0 }}>
          <h2 style={{ margin: 0, fontSize: 'var(--text-size-h3)', fontWeight: 'var(--font-weight-semibold)', color: 'var(--text-primary)' }}>
            Cohort Analysis
          </h2>
          <p style={{ margin: 0, fontSize: 'var(--text-size-body-sm)', color: 'var(--text-tertiary)', marginTop: 2 }}>
            Compare training cohorts across time and skills
          </p>
        </div>

        <CohortSelector cohorts={ALL_COHORTS} selected={selected} onToggle={toggleCohort} />

        <div style={{ display: 'flex', gap: 'var(--spacing-3)', flexShrink: 0 }}>
          <select style={{
            padding: '6px 12px', borderRadius: 'var(--radius-md)',
            border: '1px solid var(--border-default)',
            background: 'var(--surface-elevated)', color: 'var(--text-secondary)',
            fontSize: 'var(--text-size-body-sm)', cursor: 'pointer', fontFamily: 'var(--font-sans)',
          }}>
            <option>12 months</option>
            <option>6 months</option>
            <option>24 months</option>
          </select>
          <button style={{
            padding: '6px 14px', borderRadius: 'var(--radius-md)',
            border: '1px solid var(--border-default)', background: 'transparent',
            color: 'var(--text-secondary)', fontSize: 'var(--text-size-body-sm)',
            cursor: 'pointer', fontFamily: 'var(--font-sans)',
          }}>
            Export
          </button>
        </div>
      </div>

      {/* Content */}
      <div style={{ flex: 1, overflowY: 'auto', padding: 'var(--spacing-8)' }}>

        {/* KPI Row */}
        <KpiRow>
          <KpiTile
            label="Cohorts Selected"
            value={isLoading ? '—' : String(selectedCohorts.length)}
            delta={`of ${ALL_COHORTS.length} total`}
            trend="neutral"
            accent="neutral"
            isLoading={isLoading}
          />
          <KpiTile
            label="Avg. Completion Rate"
            value={isLoading ? '—' : `${avgCompletion}%`}
            delta="+4.2pp vs prev period"
            trend="up"
            accent="blue"
            isLoading={isLoading}
          />
          <KpiTile
            label="Avg. ROI Delta"
            value={isLoading ? '—' : `+${avgRoi}%`}
            delta="+3.8pp"
            trend="up"
            accent="green"
            isLoading={isLoading}
          />
          <KpiTile
            label="Skill Acquisition"
            value={isLoading ? '—' : '71.2%'}
            delta="+2.9pp"
            trend="up"
            accent="violet"
            isLoading={isLoading}
          />
        </KpiRow>

        {/* Primary / Secondary Row */}
        <div style={{
          display: 'grid',
          gridTemplateColumns: '1fr minmax(0, 380px)',
          gap: 'var(--spacing-6)',
          marginBottom: 'var(--spacing-6)',
        }}>
          {/* Completion Trend */}
          <Card>
            <CardHeader
              title="Completion Rate Over Time"
              subtitle="% of cohort members completed — by month"
            />
            {isLoading ? (
              <SkeletonChart height={220} />
            ) : selected.length === 0 ? (
              <EmptyState message="Select cohorts above to compare" icon="search" />
            ) : (
              <ResponsiveContainer width="100%" height={220}>
                <LineChart data={TREND_DATA} margin={{ top: 8, right: 16, bottom: 0, left: -16 }}>
                  <CartesianGrid stroke="var(--border-subtle)" strokeDasharray="4 4" vertical={false} />
                  <XAxis dataKey="month" tick={{ fill: 'var(--text-tertiary)', fontSize: 11 }} tickLine={false} axisLine={false} />
                  <YAxis domain={[0, 100]} tick={{ fill: 'var(--text-tertiary)', fontSize: 11 }} tickLine={false} axisLine={false} tickFormatter={v => `${v}%`} />
                  <Tooltip content={<TrendTooltip selectedCohorts={selectedCohorts} />} />
                  {selectedCohorts.map((c, i) => (
                    <Line
                      key={c.id}
                      type="monotone"
                      dataKey={c.id}
                      name={c.name}
                      stroke={PALETTE_FALLBACK[i]}
                      strokeWidth={2}
                      dot={{ r: 3, fill: PALETTE_FALLBACK[i], strokeWidth: 0 }}
                      activeDot={{ r: 5, strokeWidth: 0 }}
                      connectNulls
                    />
                  ))}
                </LineChart>
              </ResponsiveContainer>
            )}
          </Card>

          {/* ROI Comparison */}
          <Card>
            <CardHeader title="ROI Comparison by Cohort" subtitle="KPI improvement after training" />
            {isLoading ? (
              <SkeletonChart height={220} />
            ) : (
              <ResponsiveContainer width="100%" height={220}>
                <BarChart data={ROI_DATA.filter(d => selected.some(s => ALL_COHORTS.find(c => c.id === s)?.name.includes(d.cohort.split(' ')[1])))} margin={{ top: 8, right: 8, bottom: 0, left: -16 }}>
                  <CartesianGrid stroke="var(--border-subtle)" strokeDasharray="4 4" vertical={false} />
                  <XAxis dataKey="cohort" tick={{ fill: 'var(--text-tertiary)', fontSize: 10 }} tickLine={false} axisLine={false} />
                  <YAxis tick={{ fill: 'var(--text-tertiary)', fontSize: 11 }} tickLine={false} axisLine={false} tickFormatter={v => `${v}%`} />
                  <Tooltip
                    contentStyle={{
                      background: 'var(--surface-elevated)',
                      border: '1px solid var(--border-default)',
                      borderRadius: 'var(--radius-md)',
                      fontSize: 'var(--text-size-body-sm)',
                    }}
                    formatter={(v: number) => [`+${v}%`, 'ROI after training']}
                  />
                  <Bar dataKey="after" name="ROI (after)" fill="#60a5fa" opacity={0.85} radius={[4, 4, 0, 0]} />
                </BarChart>
              </ResponsiveContainer>
            )}
          </Card>
        </div>

        {/* Skill Heatmap */}
        <Card style={{ marginBottom: 'var(--spacing-6)' }}>
          <CardHeader
            title="Skill Acquisition Heatmap"
            subtitle="% of cohort members who reached target skill level"
          />
          {isLoading ? (
            <SkeletonRows rows={6} />
          ) : selected.length === 0 ? (
            <EmptyState message="No skill data for selected cohorts" icon="data" />
          ) : (
            <div style={{ overflowX: 'auto' }}>
              <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: 'var(--text-size-body-sm)' }}>
                <thead>
                  <tr style={{ borderBottom: '1px solid var(--border-subtle)' }}>
                    <th style={{ padding: '8px 12px', textAlign: 'left', color: 'var(--text-tertiary)', fontSize: 'var(--text-size-caption)', fontWeight: 'var(--font-weight-medium)', width: 160 }}>
                      Skill
                    </th>
                    {selectedCohorts.map(c => (
                      <th key={c.id} style={{ padding: '8px 12px', textAlign: 'center', color: 'var(--text-tertiary)', fontSize: 'var(--text-size-caption)', fontWeight: 'var(--font-weight-medium)', whiteSpace: 'nowrap' }}>
                        {c.name}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {SKILL_HEAT.map((row) => (
                    <tr key={row.skill} style={{ borderBottom: '1px solid var(--border-subtle)' }}>
                      <td style={{ padding: '8px 12px', color: 'var(--text-secondary)', fontFamily: 'var(--font-mono)', fontSize: 'var(--text-size-caption)' }}>
                        {row.skill}
                      </td>
                      {selectedCohorts.map(c => {
                        const val = (row[c.id] as number) ?? 0;
                        const style = heatStyle(val);
                        return (
                          <td key={c.id} style={{ padding: '6px 12px', textAlign: 'center' }}>
                            <div style={{
                              ...style,
                              borderRadius: 'var(--radius-sm)',
                              padding: '3px 8px',
                              display: 'inline-block',
                              fontFamily: 'var(--font-mono)',
                              fontSize: 'var(--text-size-caption)',
                              fontWeight: 'var(--font-weight-medium)',
                              minWidth: 44,
                              textAlign: 'center',
                            }}>
                              {val}%
                            </div>
                          </td>
                        );
                      })}
                    </tr>
                  ))}
                </tbody>
              </table>

              {/* Heat scale legend */}
              <div style={{ display: 'flex', gap: 'var(--spacing-4)', marginTop: 'var(--spacing-4)', paddingLeft: 12 }}>
                {[
                  { label: '0–30%',  ...heatStyle(20) },
                  { label: '31–60%', ...heatStyle(45) },
                  { label: '61–80%', ...heatStyle(70) },
                  { label: '81–100%',...heatStyle(90) },
                ].map(s => (
                  <div key={s.label} style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
                    <div style={{ width: 12, height: 12, borderRadius: 2, background: s.background as string, flexShrink: 0 }} />
                    <span style={{ fontSize: 'var(--text-size-caption)', color: 'var(--text-tertiary)' }}>{s.label}</span>
                  </div>
                ))}
              </div>
            </div>
          )}
        </Card>

        {/* Cohort Summary Table */}
        <Card>
          <CardHeader
            title="Cohort Performance Summary"
            subtitle="Click a row to expand member details"
          />
          {isLoading ? (
            <SkeletonRows rows={5} />
          ) : (
            <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: 'var(--text-size-body-sm)' }}>
              <thead>
                <tr style={{ borderBottom: '1px solid var(--border-subtle)' }}>
                  {['Cohort', 'Training', 'Start Date', 'Members', 'Completion', 'Avg. KPI Δ', 'Avg. ROI', 'Status'].map(h => (
                    <th key={h} style={{ padding: '8px 12px', textAlign: 'left', color: 'var(--text-tertiary)', fontWeight: 'var(--font-weight-medium)', fontSize: 'var(--text-size-caption)', whiteSpace: 'nowrap' }}>
                      {h}
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {ALL_COHORTS.map(c => (
                  <CohortRow
                    key={c.id}
                    cohort={c}
                    isExpanded={expanded === c.id}
                    onToggle={() => setExpanded(prev => prev === c.id ? null : c.id)}
                  />
                ))}
              </tbody>
            </table>
          )}
        </Card>

      </div>
    </div>
  );
}

export default CohortAnalysis;
