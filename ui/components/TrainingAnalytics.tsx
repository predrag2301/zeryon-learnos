/**
 * ZERYON — training/analytics
 * PREGA/ZERYON UI Architect v1
 * Role: HR/L&D, Management
 */

import React, { useState, useEffect, useCallback } from 'react';
import {
  BarChart, Bar, PieChart, Pie, Cell,
  XAxis, YAxis, CartesianGrid, Tooltip, Legend,
  ResponsiveContainer,
} from 'recharts';
import { tokens } from '../tokens/tokens';
import { KpiTile, KpiRow }    from './KpiTile';
import { Card, CardHeader, SkeletonRows, SkeletonChart, EmptyState, ErrorState, Chip, CountBadge } from './Card';
import { Topbar, FilterState } from './Topbar';

// ─── Types ────────────────────────────────────────────────────────────────────

interface TrainingSummary {
  total_trainings:   number;
  avg_completion:    number;
  completion_delta:  number;
  avg_time_hours:    number;
  time_delta:        number;
  at_risk_count:     number;
}

interface DeptCompletion {
  department_name: string;
  completion_rate: number;
  target_rate:     number;
}

interface StatusDist {
  name:  string;
  value: number;
  color: string;
}

interface TrainingDetailRow {
  id:              string;
  training_name:   string;
  department:      string;
  enrolled_count:  number;
  completion_rate: number;
  avg_time_hours:  number;
  avg_kpi_delta:   number;
  roi_percentage:  number;
  status:          'on_track' | 'at_risk' | 'critical';
}

// ─── Mock data ────────────────────────────────────────────────────────────────

const MOCK_SUMMARY: TrainingSummary = {
  total_trainings:  47,
  avg_completion:   78.3,
  completion_delta: 5.2,
  avg_time_hours:   4.2,
  time_delta:       -0.3,
  at_risk_count:    5,
};

const MOCK_DEPT: DeptCompletion[] = [
  { department_name: 'Sales',      completion_rate: 94, target_rate: 85 },
  { department_name: 'Management', completion_rate: 88, target_rate: 85 },
  { department_name: 'Customer Success', completion_rate: 79, target_rate: 80 },
  { department_name: 'Engineering', completion_rate: 74, target_rate: 80 },
  { department_name: 'Analytics',  completion_rate: 71, target_rate: 75 },
  { department_name: 'Operations', completion_rate: 63, target_rate: 75 },
  { department_name: 'HR',         completion_rate: 58, target_rate: 70 },
  { department_name: 'Finance',    completion_rate: 52, target_rate: 70 },
];

const MOCK_STATUS: StatusDist[] = [
  { name: 'On Track',   value: 28, color: tokens.status.success.base },
  { name: 'Completed',  value: 9,  color: tokens.chart.tertiary },
  { name: 'At Risk',    value: 5,  color: tokens.status.warning.base },
  { name: 'Critical',   value: 3,  color: tokens.status.error.base },
  { name: 'Not Started',value: 2,  color: tokens.status.neutral.base },
];

const MOCK_TABLE: TrainingDetailRow[] = [
  { id: '1', training_name: 'Advanced Sales Techniques',   department: 'Sales',      enrolled_count: 48,  completion_rate: 94, avg_time_hours: 3.2, avg_kpi_delta: 22.4, roi_percentage: 218, status: 'on_track' },
  { id: '2', training_name: 'Leadership Fundamentals',     department: 'Management', enrolled_count: 24,  completion_rate: 88, avg_time_hours: 6.1, avg_kpi_delta: 18.1, roi_percentage: 187, status: 'on_track' },
  { id: '3', training_name: 'Customer Success Mastery',    department: 'CS',         enrolled_count: 62,  completion_rate: 79, avg_time_hours: 4.8, avg_kpi_delta: 15.6, roi_percentage: 164, status: 'on_track' },
  { id: '4', training_name: 'Data-Driven Decision Making', department: 'Analytics',  enrolled_count: 35,  completion_rate: 71, avg_time_hours: 5.5, avg_kpi_delta: 12.3, roi_percentage: 142, status: 'on_track' },
  { id: '5', training_name: 'Agile Project Management',    department: 'Eng',        enrolled_count: 41,  completion_rate: 66, avg_time_hours: 4.1, avg_kpi_delta: 10.8, roi_percentage: 128, status: 'at_risk'  },
  { id: '6', training_name: 'Compliance Basics 2024',      department: 'All',        enrolled_count: 220, completion_rate: 41, avg_time_hours: 1.5, avg_kpi_delta: 3.2,  roi_percentage: 52,  status: 'critical' },
  { id: '7', training_name: 'Old Process Training',        department: 'Ops',        enrolled_count: 18,  completion_rate: 55, avg_time_hours: 3.8, avg_kpi_delta: -4.1, roi_percentage: -12, status: 'at_risk'  },
  { id: '8', training_name: 'Finance Fundamentals',        department: 'Finance',    enrolled_count: 15,  completion_rate: 49, avg_time_hours: 7.2, avg_kpi_delta: 6.4,  roi_percentage: 88,  status: 'at_risk'  },
];

// ─── Custom Tooltip ───────────────────────────────────────────────────────────

function CustomTooltip({ active, payload, label }: any) {
  if (!active || !payload?.length) return null;
  return (
    <div style={{
      background: tokens.chart.tooltipBg,
      border: `1px solid ${tokens.border.default}`,
      borderRadius: tokens.radius.md,
      padding: `${tokens.spacing[3]}px ${tokens.spacing[4]}px`,
      fontSize: tokens.typography.size.bodySm,
    }}>
      <div style={{ color: tokens.text.secondary, marginBottom: 4, fontSize: tokens.typography.size.label }}>{label}</div>
      {payload.map((entry: any) => (
        <div key={entry.dataKey} style={{ color: entry.color, fontWeight: tokens.typography.weight.medium }}>
          {entry.name}: {entry.value}%
        </div>
      ))}
    </div>
  );
}

// ─── Donut center label ───────────────────────────────────────────────────────

function DonutCenterLabel({ total }: { total: number }) {
  return (
    <text x="50%" y="50%" textAnchor="middle" dominantBaseline="middle">
      <tspan x="50%" dy="-6" fontSize={tokens.typography.size.h1} fontWeight={tokens.typography.weight.bold} fill={tokens.text.primary}>
        {total}
      </tspan>
      <tspan x="50%" dy="20" fontSize={tokens.typography.size.caption} fill={tokens.text.secondary}>
        Trainings
      </tspan>
    </text>
  );
}

// ─── Dept Chart ───────────────────────────────────────────────────────────────

function DeptCompletionChart({ data, isLoading, isError }: { data: DeptCompletion[]; isLoading: boolean; isError: boolean }) {
  return (
    <Card style={{ height: 340 }}>
      <CardHeader title="Completion Rate by Department" subtitle="Sorted by performance · Target line shown" />
      {isLoading ? (
        <SkeletonChart height={240} />
      ) : isError ? (
        <ErrorState />
      ) : data.length === 0 ? (
        <EmptyState message="No department data available" />
      ) : (
        <ResponsiveContainer width="100%" height={240}>
          <BarChart data={[...data].sort((a, b) => b.completion_rate - a.completion_rate)} layout="vertical" margin={{ top: 4, right: 16, bottom: 0, left: 8 }}>
            <CartesianGrid stroke={tokens.chart.grid} strokeDasharray="3 3" horizontal={false} />
            <XAxis type="number" domain={[0, 100]} tick={{ fill: tokens.chart.axis, fontSize: 11 }} tickLine={false} tickFormatter={(v) => `${v}%`} />
            <YAxis type="category" dataKey="department_name" width={110} tick={{ fill: tokens.chart.axis, fontSize: 12 }} axisLine={false} tickLine={false} />
            <Tooltip content={<CustomTooltip />} />
            <Legend wrapperStyle={{ fontSize: tokens.typography.size.caption, paddingTop: 8 }} />
            <Bar dataKey="completion_rate" name="Completion %" fill={tokens.chart.primary} radius={[0, tokens.radius.sm, tokens.radius.sm, 0]} maxBarSize={14} />
            <Bar dataKey="target_rate"     name="Target %"     fill={tokens.chart.secondary} radius={[0, tokens.radius.sm, tokens.radius.sm, 0]} maxBarSize={14} opacity={0.35} />
          </BarChart>
        </ResponsiveContainer>
      )}
    </Card>
  );
}

// ─── Status Donut ─────────────────────────────────────────────────────────────

function StatusDonut({ data, isLoading, isError }: { data: StatusDist[]; isLoading: boolean; isError: boolean }) {
  const total = data.reduce((sum, d) => sum + d.value, 0);

  return (
    <Card style={{ height: 340 }}>
      <CardHeader title="Status Distribution" subtitle="All trainings this period" />
      {isLoading ? (
        <SkeletonChart height={200} />
      ) : isError ? (
        <ErrorState />
      ) : data.length === 0 ? (
        <EmptyState message="No status data" />
      ) : (
        <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
          <ResponsiveContainer width="100%" height={160}>
            <PieChart>
              <Pie
                data={data}
                cx="50%"
                cy="50%"
                innerRadius={52}
                outerRadius={74}
                paddingAngle={2}
                dataKey="value"
                strokeWidth={0}
              >
                {data.map((entry, index) => (
                  <Cell key={index} fill={entry.color} />
                ))}
                <DonutCenterLabel total={total} />
              </Pie>
              <Tooltip
                content={({ active, payload }) => {
                  if (!active || !payload?.length) return null;
                  const d = payload[0].payload;
                  return (
                    <div style={{
                      background: tokens.chart.tooltipBg,
                      border: `1px solid ${tokens.border.default}`,
                      borderRadius: tokens.radius.md,
                      padding: `${tokens.spacing[2]}px ${tokens.spacing[3]}px`,
                      fontSize: tokens.typography.size.bodySm,
                    }}>
                      <span style={{ color: d.color, fontWeight: tokens.typography.weight.medium }}>{d.name}: </span>
                      <span style={{ color: tokens.text.primary }}>{d.value} ({((d.value / total) * 100).toFixed(0)}%)</span>
                    </div>
                  );
                }}
              />
            </PieChart>
          </ResponsiveContainer>

          {/* Legend grid */}
          <div style={{
            display: 'grid',
            gridTemplateColumns: '1fr 1fr',
            gap: `${tokens.spacing[2]}px ${tokens.spacing[6]}px`,
            width: '100%',
            marginTop: tokens.spacing[3],
          }}>
            {data.map((item) => (
              <div key={item.name} style={{ display: 'flex', alignItems: 'center', gap: tokens.spacing[2] }}>
                <div style={{
                  width: 8,
                  height: 8,
                  borderRadius: tokens.radius.full,
                  background: item.color,
                  flexShrink: 0,
                }} />
                <span style={{ fontSize: tokens.typography.size.caption, color: tokens.text.secondary }}>
                  {item.name}
                </span>
                <span style={{ fontSize: tokens.typography.size.caption, color: tokens.text.primary, fontWeight: tokens.typography.weight.semibold, marginLeft: 'auto' }}>
                  {item.value}
                </span>
              </div>
            ))}
          </div>
        </div>
      )}
    </Card>
  );
}

// ─── Detail Table ─────────────────────────────────────────────────────────────

const STATUS_CHIP_MAP: Record<TrainingDetailRow['status'], 'success' | 'warning' | 'error'> = {
  on_track: 'success', at_risk: 'warning', critical: 'error',
};
const STATUS_LABEL: Record<TrainingDetailRow['status'], string> = {
  on_track: 'On Track', at_risk: 'At Risk', critical: 'Critical',
};

function TrainingDetailTable({ data, isLoading, isError, onViewRoi }: {
  data: TrainingDetailRow[];
  isLoading: boolean;
  isError: boolean;
  onViewRoi?: (id: string) => void;
}) {
  const [search, setSearch] = useState('');
  const [sortKey, setSortKey] = useState<keyof TrainingDetailRow>('completion_rate');
  const [sortDir, setSortDir] = useState<'asc' | 'desc'>('desc');
  const [page, setPage]     = useState(1);
  const perPage = 8;

  const filtered = data
    .filter(r => r.training_name.toLowerCase().includes(search.toLowerCase()) || r.department.toLowerCase().includes(search.toLowerCase()))
    .sort((a, b) => {
      const va = a[sortKey] as number;
      const vb = b[sortKey] as number;
      return sortDir === 'asc' ? va - vb : vb - va;
    });

  const paged      = filtered.slice((page - 1) * perPage, page * perPage);
  const totalPages = Math.ceil(filtered.length / perPage);

  const handleSort = (key: keyof TrainingDetailRow) => {
    if (sortKey === key) setSortDir(d => d === 'asc' ? 'desc' : 'asc');
    else { setSortKey(key); setSortDir('desc'); }
    setPage(1);
  };

  const thStyle: React.CSSProperties = {
    padding: 'var(--spacing-3) var(--spacing-4)',
    fontSize: 'var(--text-size-label)',
    fontWeight: 'var(--font-weight-semibold)',
    color: 'var(--text-tertiary)',
    textAlign: 'left',
    textTransform: 'uppercase',
    letterSpacing: '0.06em',
    borderBottom: '1px solid var(--border-default)',
    background: 'var(--surface-panel)',
    cursor: 'pointer',
    userSelect: 'none',
    whiteSpace: 'nowrap',
  };

  const tdStyle: React.CSSProperties = {
    padding: 'var(--spacing-3) var(--spacing-4)',
    fontSize: 'var(--text-size-body-sm)',
    color: 'var(--text-primary)',
    borderBottom: '1px solid var(--border-subtle)',
    verticalAlign: 'middle',
  };

  const SortIndicator = ({ col }: { col: keyof TrainingDetailRow }) => (
    <span style={{ marginLeft: 4, opacity: sortKey === col ? 1 : 0.3, fontSize: 10 }}>
      {sortKey === col ? (sortDir === 'asc' ? '↑' : '↓') : '↕'}
    </span>
  );

  return (
    <Card noPadding>
      {/* Header + search */}
      <div style={{
        display: 'flex',
        justifyContent: 'space-between',
        alignItems: 'center',
        padding: 'var(--spacing-4) var(--spacing-6)',
        borderBottom: '1px solid var(--border-subtle)',
      }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-3)' }}>
          <h3 style={{ margin: 0, fontSize: 'var(--text-size-h3)', fontWeight: 'var(--font-weight-semibold)', color: 'var(--text-primary)' }}>
            Training Detail
          </h3>
          <CountBadge count={filtered.length} variant="info" />
        </div>
        <input
          type="text"
          placeholder="Search by name or department…"
          value={search}
          onChange={(e) => { setSearch(e.target.value); setPage(1); }}
          style={{
            width: 260,
            height: 36,
            padding: '0 var(--spacing-4)',
            background: 'var(--surface-input)',
            border: '1px solid var(--border-default)',
            borderRadius: 'var(--radius-md)',
            color: 'var(--text-primary)',
            fontSize: 'var(--text-size-body-sm)',
            outline: 'none',
            fontFamily: 'var(--font-sans)',
          }}
        />
      </div>

      {isLoading ? (
        <div style={{ padding: 'var(--spacing-6)' }}>
          <SkeletonRows rows={6} height={52} gap={1} />
        </div>
      ) : isError ? (
        <div style={{ padding: 'var(--spacing-6)' }}><ErrorState /></div>
      ) : filtered.length === 0 ? (
        <div style={{ padding: 'var(--spacing-6)' }}><EmptyState message="No trainings found" icon="search" /></div>
      ) : (
        <>
          <div style={{ overflowX: 'auto' }}>
            <table style={{ width: '100%', borderCollapse: 'collapse' }}>
              <thead>
                <tr>
                  <th style={{ ...thStyle, paddingLeft: 'var(--spacing-6)', width: '24%' }}>Training</th>
                  <th style={{ ...thStyle, width: '8%'  }} onClick={() => handleSort('enrolled_count')}>Enrolled<SortIndicator col="enrolled_count" /></th>
                  <th style={{ ...thStyle, width: '14%' }} onClick={() => handleSort('completion_rate')}>Completion<SortIndicator col="completion_rate" /></th>
                  <th style={{ ...thStyle, width: '10%' }} onClick={() => handleSort('avg_time_hours')}>Avg Time<SortIndicator col="avg_time_hours" /></th>
                  <th style={{ ...thStyle, width: '12%' }} onClick={() => handleSort('avg_kpi_delta')}>KPI Impact<SortIndicator col="avg_kpi_delta" /></th>
                  <th style={{ ...thStyle, width: '10%' }} onClick={() => handleSort('roi_percentage')}>ROI<SortIndicator col="roi_percentage" /></th>
                  <th style={{ ...thStyle, width: '10%' }}>Status</th>
                  <th style={{ ...thStyle, width: '4%', paddingRight: 'var(--spacing-6)' }}></th>
                </tr>
              </thead>
              <tbody>
                {paged.map((row) => {
                  const completionColor =
                    row.completion_rate >= 80 ? tokens.status.success.base :
                    row.completion_rate >= 50 ? tokens.status.warning.base :
                    tokens.status.error.base;

                  return (
                    <tr key={row.id}
                      onMouseEnter={(e) => (e.currentTarget.style.background = 'var(--surface-hover)')}
                      onMouseLeave={(e) => (e.currentTarget.style.background = 'transparent')}
                      style={{ transition: 'background var(--transition-fast)' }}
                    >
                      <td style={{ ...tdStyle, paddingLeft: 'var(--spacing-6)' }}>
                        <div style={{ fontWeight: 'var(--font-weight-medium)' }}>{row.training_name}</div>
                        <div style={{ fontSize: 'var(--text-size-caption)', color: 'var(--text-tertiary)', marginTop: 2 }}>{row.department}</div>
                      </td>
                      <td style={{ ...tdStyle, color: 'var(--text-secondary)' }}>{row.enrolled_count}</td>
                      <td style={tdStyle}>
                        <div style={{ marginBottom: 4, fontSize: 'var(--text-size-caption)', color: 'var(--text-secondary)' }}>{row.completion_rate}%</div>
                        <div style={{ height: 4, borderRadius: 'var(--radius-full)', background: 'var(--surface-elevated)' }}>
                          <div style={{ height: '100%', width: `${row.completion_rate}%`, background: completionColor, borderRadius: 'var(--radius-full)' }} />
                        </div>
                      </td>
                      <td style={{ ...tdStyle, color: 'var(--text-secondary)', fontFamily: 'var(--font-mono)' }}>{row.avg_time_hours.toFixed(1)}h</td>
                      <td style={tdStyle}>
                        <span style={{
                          padding: '2px 8px',
                          borderRadius: 'var(--radius-full)',
                          fontSize: 'var(--text-size-caption)',
                          fontWeight: 'var(--font-weight-medium)',
                          background: row.avg_kpi_delta > 0 ? 'var(--status-success-bg)' : 'var(--status-error-bg)',
                          color: row.avg_kpi_delta > 0 ? 'var(--text-success)' : 'var(--text-error)',
                        }}>
                          {row.avg_kpi_delta > 0 ? '+' : ''}{row.avg_kpi_delta.toFixed(1)}
                        </span>
                      </td>
                      <td style={tdStyle}>
                        <span style={{ fontWeight: 'var(--font-weight-semibold)', color: row.roi_percentage > 0 ? 'var(--text-success)' : 'var(--text-error)' }}>
                          {row.roi_percentage > 0 ? '+' : ''}{row.roi_percentage}%
                        </span>
                      </td>
                      <td style={tdStyle}><Chip label={STATUS_LABEL[row.status]} variant={STATUS_CHIP_MAP[row.status]} /></td>
                      <td style={{ ...tdStyle, paddingRight: 'var(--spacing-6)', textAlign: 'right' }}>
                        <button
                          onClick={() => onViewRoi?.(row.id)}
                          style={{ background: 'transparent', border: 'none', color: 'var(--text-link)', cursor: 'pointer', fontSize: 'var(--text-size-body-sm)' }}
                        >→</button>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
          {/* Pagination */}
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: 'var(--spacing-3) var(--spacing-6)', borderTop: '1px solid var(--border-default)' }}>
            <span style={{ fontSize: 'var(--text-size-caption)', color: 'var(--text-tertiary)' }}>
              {Math.min((page - 1) * perPage + 1, filtered.length)}–{Math.min(page * perPage, filtered.length)} of {filtered.length}
            </span>
            <div style={{ display: 'flex', gap: 'var(--spacing-2)' }}>
              {[{ label: '←', disabled: page <= 1, onClick: () => setPage(p => p - 1) },
                { label: '→', disabled: page >= totalPages, onClick: () => setPage(p => p + 1) }].map(btn => (
                <button key={btn.label} onClick={btn.onClick} disabled={btn.disabled} style={{
                  width: 32, height: 32, display: 'flex', alignItems: 'center', justifyContent: 'center',
                  background: 'var(--surface-elevated)', border: '1px solid var(--border-default)',
                  borderRadius: 'var(--radius-md)', color: btn.disabled ? 'var(--text-disabled)' : 'var(--text-secondary)',
                  cursor: btn.disabled ? 'not-allowed' : 'pointer', fontSize: 14, opacity: btn.disabled ? 0.5 : 1,
                }}>{btn.label}</button>
              ))}
            </div>
          </div>
        </>
      )}
    </Card>
  );
}

// ─── Training Analytics View ──────────────────────────────────────────────────

export interface TrainingAnalyticsProps {
  apiBase?:    string;
  onViewRoi?:  (trainingId: string) => void;
}

export function TrainingAnalytics({ apiBase = '/wp-json/zeryon/v1', onViewRoi }: TrainingAnalyticsProps) {
  const [filters, setFilters]       = useState<Partial<FilterState>>({ period: '30d' });
  const [isRefreshing, setRefreshing] = useState(false);
  const [summary,   setSummary]     = useState<TrainingSummary | null>(null);
  const [deptData,  setDeptData]    = useState<DeptCompletion[]>([]);
  const [statusData,setStatusData]  = useState<StatusDist[]>([]);
  const [tableData, setTableData]   = useState<TrainingDetailRow[]>([]);
  const [loading, setLoading]       = useState({ kpi: true, dept: true, status: true, table: true });
  const [error,   setError]         = useState({ kpi: false, dept: false, status: false, table: false });

  const loadData = useCallback(() => {
    setLoading({ kpi: true, dept: true, status: true, table: true });
    setTimeout(() => {
      setSummary(MOCK_SUMMARY);
      setDeptData(MOCK_DEPT);
      setStatusData(MOCK_STATUS);
      setTableData(MOCK_TABLE);
      setLoading({ kpi: false, dept: false, status: false, table: false });
    }, 700);
  }, [filters]);

  useEffect(() => { loadData(); }, [loadData]);

  const handleRefresh = () => { setRefreshing(true); loadData(); setTimeout(() => setRefreshing(false), 900); };

  return (
    <div style={{ display: 'flex', flexDirection: 'column', flex: 1 }}>
      <Topbar
        screenTitle="Training Analytics"
        filters={filters}
        onFilterChange={(f) => setFilters(prev => ({ ...prev, ...f }))}
        onExport={() => {}}
        onRefresh={handleRefresh}
        isRefreshing={isRefreshing}
      />

      <main style={{ flex: 1, padding: 'var(--layout-content-y) var(--layout-content-x)', display: 'flex', flexDirection: 'column', gap: 'var(--layout-grid-gap)', overflowY: 'auto' }}>

        {/* ROW 1 — KPI tiles */}
        <KpiRow>
          <KpiTile label="Total Trainings"    value={summary ? String(summary.total_trainings) : undefined}          delta="+3 new this period"  trend="up"   accent="info"    isLoading={loading.kpi} isError={error.kpi} />
          <KpiTile label="Avg Completion"     value={summary ? `${summary.avg_completion}%` : undefined}              delta={summary ? `+${summary.completion_delta}% vs prev` : undefined} trend="up" accent="success" isLoading={loading.kpi} isError={error.kpi} />
          <KpiTile label="Avg Time to Complete" value={summary ? `${summary.avg_time_hours}h` : undefined}            delta={summary ? `${summary.time_delta > 0 ? '+' : ''}${summary.time_delta}h vs prev` : undefined} trend={summary?.time_delta < 0 ? 'down' : 'up'} accent="info" isLoading={loading.kpi} isError={error.kpi} />
          <KpiTile label="At Risk Trainings"  value={summary ? String(summary.at_risk_count) : undefined}             delta="Completion < 50%"    trend="down" accent="warning" isLoading={loading.kpi} isError={error.kpi} />
        </KpiRow>

        {/* ROW 2 — Bar chart + Donut */}
        <div style={{ display: 'flex', gap: 'var(--layout-grid-gap)' }}>
          <div style={{ flex: '2 1 0', minWidth: 0 }}>
            <DeptCompletionChart data={deptData} isLoading={loading.dept} isError={error.dept} />
          </div>
          <div style={{ flex: '1 1 0', minWidth: 0 }}>
            <StatusDonut data={statusData} isLoading={loading.status} isError={error.status} />
          </div>
        </div>

        {/* ROW 3 — Full-width detail table */}
        <TrainingDetailTable data={tableData} isLoading={loading.table} isError={error.table} onViewRoi={onViewRoi} />
      </main>
    </div>
  );
}

export default TrainingAnalytics;
