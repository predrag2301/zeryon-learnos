/**
 * ZERYON — executive/dashboard
 * PREGA/ZERYON UI Architect v1
 *
 * Full screen implementation.
 * All components from allowlist, all styling from tokens.
 */

import React, { useState, useEffect, useCallback } from 'react';
import {
  LineChart, Line, BarChart, Bar, PieChart, Pie, Cell,
  XAxis, YAxis, CartesianGrid, Tooltip, Legend,
  ResponsiveContainer, Area, AreaChart, ReferenceLine,
} from 'recharts';
import { tokens } from '../tokens/tokens';
import { KpiTile, KpiRow }    from './KpiTile';
import { Card, CardHeader, SkeletonRows, SkeletonChart, EmptyState, ErrorState, Chip, CountBadge } from './Card';
import { Topbar, FilterState } from './Topbar';

// ─── Types ────────────────────────────────────────────────────────────────────

interface OverviewData {
  roi_percentage:    number;
  roi_delta:         number;
  completion_rate:   number;
  completion_delta:  number;
  avg_kpi_delta:     number;
  active_learners:   number;
  learner_delta:     number;
}

interface TrendPoint {
  period_label:       string;
  roi_percentage:     number;
  completion_rate:    number;
}

interface RankingItem {
  rank:           number;
  training_title: string;
  roi_percentage: number;
}

interface Recommendation {
  rule:          string;
  severity:      'HIGH_ROI' | 'LOW_ROI' | 'LOW_COMPLETION' | 'NEGATIVE_KPI_IMPACT' | 'OVER_TIME';
  training_name: string;
  action_url:    string;
}

interface TrainingRow {
  id:              string;
  training_name:   string;
  department:      string;
  completion_rate: number;
  roi_percentage:  number;
  avg_kpi_delta:   number;
  learner_count:   number;
  status:          'on_track' | 'at_risk' | 'critical';
}

// ─── Mock data (replaced by API calls in production) ─────────────────────────

const MOCK_OVERVIEW: OverviewData = {
  roi_percentage:   142,   roi_delta:        18.4,
  completion_rate:  78.3,  completion_delta:  5.2,
  avg_kpi_delta:    12.6,
  active_learners:  1247,  learner_delta:     89,
};

const MOCK_TREND: TrendPoint[] = [
  { period_label: 'Jan', roi_percentage: 98,  completion_rate: 68 },
  { period_label: 'Feb', roi_percentage: 112, completion_rate: 71 },
  { period_label: 'Mar', roi_percentage: 119, completion_rate: 73 },
  { period_label: 'Apr', roi_percentage: 108, completion_rate: 70 },
  { period_label: 'May', roi_percentage: 127, completion_rate: 74 },
  { period_label: 'Jun', roi_percentage: 134, completion_rate: 76 },
  { period_label: 'Jul', roi_percentage: 131, completion_rate: 75 },
  { period_label: 'Aug', roi_percentage: 138, completion_rate: 77 },
  { period_label: 'Sep', roi_percentage: 142, completion_rate: 78.3 },
];

const MOCK_RANKING: RankingItem[] = [
  { rank: 1, training_title: 'Advanced Sales Techniques',   roi_percentage: 218 },
  { rank: 2, training_title: 'Leadership Fundamentals',     roi_percentage: 187 },
  { rank: 3, training_title: 'Customer Success Mastery',    roi_percentage: 164 },
  { rank: 4, training_title: 'Data-Driven Decision Making', roi_percentage: 142 },
  { rank: 5, training_title: 'Agile Project Management',    roi_percentage: 128 },
];

const MOCK_RECOMMENDATIONS: Recommendation[] = [
  { rule: 'LOW_COMPLETION',    severity: 'LOW_COMPLETION',    training_name: 'Compliance Basics 2024', action_url: '#' },
  { rule: 'NEGATIVE_KPI_IMPACT', severity: 'NEGATIVE_KPI_IMPACT', training_name: 'Old Process Training',  action_url: '#' },
  { rule: 'HIGH_ROI',          severity: 'HIGH_ROI',          training_name: 'Sales Techniques Pro',   action_url: '#' },
];

const MOCK_TABLE: TrainingRow[] = [
  { id: '1', training_name: 'Advanced Sales Techniques',   department: 'Sales',      completion_rate: 94, roi_percentage: 218, avg_kpi_delta: 22.4, learner_count: 48,  status: 'on_track' },
  { id: '2', training_name: 'Leadership Fundamentals',     department: 'Management', completion_rate: 88, roi_percentage: 187, avg_kpi_delta: 18.1, learner_count: 24,  status: 'on_track' },
  { id: '3', training_name: 'Customer Success Mastery',    department: 'CS',         completion_rate: 79, roi_percentage: 164, avg_kpi_delta: 15.6, learner_count: 62,  status: 'on_track' },
  { id: '4', training_name: 'Data-Driven Decision Making', department: 'Analytics',  completion_rate: 71, roi_percentage: 142, avg_kpi_delta: 12.3, learner_count: 35,  status: 'on_track' },
  { id: '5', training_name: 'Agile Project Management',    department: 'Eng',        completion_rate: 66, roi_percentage: 128, avg_kpi_delta: 10.8, learner_count: 41,  status: 'at_risk'  },
  { id: '6', training_name: 'Compliance Basics 2024',      department: 'All',        completion_rate: 41, roi_percentage: 52,  avg_kpi_delta: 3.2,  learner_count: 220, status: 'critical' },
  { id: '7', training_name: 'Old Process Training',        department: 'Ops',        completion_rate: 55, roi_percentage: -12, avg_kpi_delta: -4.1, learner_count: 18,  status: 'at_risk'  },
];

// ─── Severity config ──────────────────────────────────────────────────────────

const SEVERITY_COLOR: Record<Recommendation['severity'], string> = {
  HIGH_ROI:           tokens.status.success.base,
  LOW_ROI:            tokens.status.warning.base,
  LOW_COMPLETION:     tokens.status.warning.base,
  NEGATIVE_KPI_IMPACT: tokens.status.error.base,
  OVER_TIME:          tokens.status.info.base,
};

const SEVERITY_LABEL: Record<Recommendation['severity'], string> = {
  HIGH_ROI:            'High ROI',
  LOW_ROI:             'Low ROI',
  LOW_COMPLETION:      'Low Completion',
  NEGATIVE_KPI_IMPACT: 'Negative KPI',
  OVER_TIME:           'Over Time',
};

const STATUS_CHIP_MAP: Record<TrainingRow['status'], 'success' | 'warning' | 'error'> = {
  on_track: 'success',
  at_risk:  'warning',
  critical: 'error',
};

const STATUS_LABEL: Record<TrainingRow['status'], string> = {
  on_track: 'On Track',
  at_risk:  'At Risk',
  critical: 'Critical',
};

// ─── Custom Recharts tooltip ──────────────────────────────────────────────────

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
      <div style={{ color: tokens.text.secondary, marginBottom: 4, fontSize: tokens.typography.size.label }}>
        {label}
      </div>
      {payload.map((entry: any) => (
        <div key={entry.dataKey} style={{ color: entry.color, fontWeight: tokens.typography.weight.medium }}>
          {entry.name}: {typeof entry.value === 'number' ? `${entry.value.toFixed(1)}%` : entry.value}
        </div>
      ))}
    </div>
  );
}

// ─── ROI Trend Chart ──────────────────────────────────────────────────────────

function RoiTrendChart({ data, isLoading, isError }: { data: TrendPoint[]; isLoading: boolean; isError: boolean }) {
  return (
    <Card style={{ height: 340 }}>
      <CardHeader
        title="ROI Trend"
        subtitle="Rolling average over selected period"
      />
      {isLoading ? (
        <SkeletonChart height={220} />
      ) : isError ? (
        <ErrorState />
      ) : data.length === 0 ? (
        <EmptyState message="No trend data for selected period" />
      ) : (
        <ResponsiveContainer width="100%" height={220}>
          <AreaChart data={data} margin={{ top: 8, right: 16, bottom: 0, left: 0 }}>
            <defs>
              <linearGradient id="roiGradient" x1="0" y1="0" x2="0" y2="1">
                <stop offset="5%"  stopColor={tokens.chart.primary} stopOpacity={0.2} />
                <stop offset="95%" stopColor={tokens.chart.primary} stopOpacity={0} />
              </linearGradient>
            </defs>
            <CartesianGrid stroke={tokens.chart.grid} strokeDasharray="3 3" vertical={false} />
            <XAxis dataKey="period_label" tick={{ fill: tokens.chart.axis, fontSize: 11 }} axisLine={{ stroke: tokens.chart.grid }} tickLine={false} />
            <YAxis tick={{ fill: tokens.chart.axis, fontSize: 11 }} axisLine={false} tickLine={false} tickFormatter={(v) => `${v}%`} />
            <Tooltip content={<CustomTooltip />} />
            <Legend wrapperStyle={{ fontSize: tokens.typography.size.caption, paddingTop: 8 }} />
            <Area
              type="monotone"
              dataKey="roi_percentage"
              name="ROI %"
              stroke={tokens.chart.primary}
              strokeWidth={2}
              fill="url(#roiGradient)"
              dot={false}
              activeDot={{ r: 4, fill: tokens.chart.primary }}
            />
            <Line
              type="monotone"
              dataKey="completion_rate"
              name="Completion %"
              stroke={tokens.chart.secondary}
              strokeWidth={2}
              strokeDasharray="4 4"
              dot={false}
              activeDot={{ r: 4, fill: tokens.chart.secondary }}
            />
          </AreaChart>
        </ResponsiveContainer>
      )}
    </Card>
  );
}

// ─── Ranking List ─────────────────────────────────────────────────────────────

function RankingList({ data, isLoading, isError }: { data: RankingItem[]; isLoading: boolean; isError: boolean }) {
  const maxRoi = Math.max(...data.map(d => d.roi_percentage));

  return (
    <Card style={{ height: 340 }}>
      <CardHeader title="Top Trainings" subtitle="Ranked by ROI score" />
      {isLoading ? (
        <SkeletonRows rows={5} height={44} gap={8} />
      ) : isError ? (
        <ErrorState />
      ) : data.length === 0 ? (
        <EmptyState message="No training data available" />
      ) : (
        <div style={{ display: 'flex', flexDirection: 'column', gap: 0 }}>
          {data.map((item, index) => (
            <div key={item.rank} style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--spacing-3)',
              padding: 'var(--spacing-2) 0',
              borderBottom: index < data.length - 1 ? '1px solid var(--border-subtle)' : 'none',
            }}>
              {/* Rank badge */}
              <div style={{
                width: 24,
                height: 24,
                borderRadius: tokens.radius.full,
                background: item.rank === 1 ? tokens.status.success.bg : tokens.surface.elevated,
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                fontSize: tokens.typography.size.caption,
                fontWeight: tokens.typography.weight.bold,
                color: item.rank === 1 ? tokens.text.success : tokens.text.secondary,
                flexShrink: 0,
              }}>
                {item.rank}
              </div>

              {/* Name + bar */}
              <div style={{ flex: 1, minWidth: 0 }}>
                <div style={{
                  fontSize: tokens.typography.size.bodySm,
                  fontWeight: tokens.typography.weight.medium,
                  color: tokens.text.primary,
                  overflow: 'hidden',
                  textOverflow: 'ellipsis',
                  whiteSpace: 'nowrap',
                  marginBottom: 4,
                }}>
                  {item.training_title}
                </div>
                <div style={{
                  height: 4,
                  borderRadius: tokens.radius.full,
                  background: tokens.surface.elevated,
                  overflow: 'hidden',
                }}>
                  <div style={{
                    height: '100%',
                    width: `${(item.roi_percentage / maxRoi) * 100}%`,
                    background: tokens.chart.primary,
                    borderRadius: tokens.radius.full,
                    transition: 'width var(--transition-slow)',
                  }} />
                </div>
              </div>

              {/* Value */}
              <div style={{
                fontSize: tokens.typography.size.bodySm,
                fontWeight: tokens.typography.weight.semibold,
                color: tokens.text.primary,
                minWidth: 48,
                textAlign: 'right',
                flexShrink: 0,
              }}>
                {item.roi_percentage}%
              </div>
            </div>
          ))}
        </div>
      )}
    </Card>
  );
}

// ─── Risk Panel ───────────────────────────────────────────────────────────────

function RiskPanel({ data, isLoading, isError }: { data: Recommendation[]; isLoading: boolean; isError: boolean }) {
  return (
    <Card>
      <CardHeader
        title="Recommendations"
        badge={<CountBadge count={data.length} variant="warning" />}
      />
      {isLoading ? (
        <SkeletonRows rows={3} height={52} gap={0} />
      ) : isError ? (
        <ErrorState />
      ) : data.length === 0 ? (
        <EmptyState message="No recommendations — all metrics healthy" icon="check" />
      ) : (
        <div>
          {data.map((item, index) => (
            <div key={index} style={{
              display: 'flex',
              alignItems: 'flex-start',
              gap: 'var(--spacing-3)',
              padding: 'var(--spacing-4) 0',
              borderBottom: index < data.length - 1 ? '1px solid var(--border-subtle)' : 'none',
            }}>
              {/* Severity dot */}
              <div style={{
                width: 8,
                height: 8,
                borderRadius: tokens.radius.full,
                background: SEVERITY_COLOR[item.severity],
                marginTop: 5,
                flexShrink: 0,
                boxShadow: `0 0 6px ${SEVERITY_COLOR[item.severity]}60`,
              }} />

              <div style={{ flex: 1 }}>
                <div style={{
                  fontSize: tokens.typography.size.bodySm,
                  fontWeight: tokens.typography.weight.medium,
                  color: tokens.text.primary,
                  marginBottom: 2,
                }}>
                  {SEVERITY_LABEL[item.severity]}
                </div>
                <div style={{
                  fontSize: tokens.typography.size.caption,
                  color: tokens.text.secondary,
                  marginBottom: 4,
                }}>
                  {item.training_name}
                </div>
                <a href={item.action_url} style={{
                  fontSize: tokens.typography.size.caption,
                  color: tokens.text.link,
                  textDecoration: 'none',
                }}>
                  View Details →
                </a>
              </div>
            </div>
          ))}
        </div>
      )}
    </Card>
  );
}

// ─── Training Table ───────────────────────────────────────────────────────────

function TrainingTable({ data, isLoading, isError }: { data: TrainingRow[]; isLoading: boolean; isError: boolean }) {
  const [search, setSearch] = useState('');
  const [page, setPage]     = useState(1);
  const perPage = 7;

  const filtered = data.filter(row =>
    row.training_name.toLowerCase().includes(search.toLowerCase()) ||
    row.department.toLowerCase().includes(search.toLowerCase())
  );
  const paged     = filtered.slice((page - 1) * perPage, page * perPage);
  const totalPages = Math.ceil(filtered.length / perPage);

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
    whiteSpace: 'nowrap',
  };

  const tdStyle: React.CSSProperties = {
    padding: 'var(--spacing-3) var(--spacing-4)',
    fontSize: 'var(--text-size-body-sm)',
    color: 'var(--text-primary)',
    borderBottom: '1px solid var(--border-subtle)',
    verticalAlign: 'middle',
  };

  return (
    <Card noPadding>
      {/* Header */}
      <div style={{
        display: 'flex',
        justifyContent: 'space-between',
        alignItems: 'center',
        padding: 'var(--spacing-4) var(--spacing-6)',
        borderBottom: '1px solid var(--border-subtle)',
      }}>
        <h3 style={{ margin: 0, fontSize: 'var(--text-size-h3)', fontWeight: 'var(--font-weight-semibold)', color: 'var(--text-primary)' }}>
          Training Performance
        </h3>
        <input
          type="text"
          placeholder="Search trainings…"
          value={search}
          onChange={(e) => { setSearch(e.target.value); setPage(1); }}
          style={{
            width: 240,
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
          <SkeletonRows rows={5} height={56} gap={1} />
        </div>
      ) : isError ? (
        <div style={{ padding: 'var(--spacing-6)' }}>
          <ErrorState message="Failed to load training data." />
        </div>
      ) : filtered.length === 0 ? (
        <div style={{ padding: 'var(--spacing-6)' }}>
          <EmptyState message="No trainings found for selected filters" icon="search" />
        </div>
      ) : (
        <>
          <div style={{ overflowX: 'auto' }}>
            <table style={{ width: '100%', borderCollapse: 'collapse' }}>
              <thead>
                <tr>
                  <th style={{ ...thStyle, paddingLeft: 'var(--spacing-6)', width: '28%' }}>Training</th>
                  <th style={{ ...thStyle, width: '14%' }}>Completion</th>
                  <th style={{ ...thStyle, width: '10%' }}>ROI %</th>
                  <th style={{ ...thStyle, width: '12%' }}>KPI Delta</th>
                  <th style={{ ...thStyle, width: '8%' }}>Learners</th>
                  <th style={{ ...thStyle, width: '10%' }}>Status</th>
                  <th style={{ ...thStyle, width: '8%', textAlign: 'right', paddingRight: 'var(--spacing-6)' }}></th>
                </tr>
              </thead>
              <tbody>
                {paged.map((row) => {
                  const completionColor =
                    row.completion_rate >= 80 ? tokens.status.success.base :
                    row.completion_rate >= 50 ? tokens.status.warning.base :
                    tokens.status.error.base;

                  return (
                    <tr key={row.id} style={{ transition: 'background var(--transition-fast)' }}
                      onMouseEnter={(e) => (e.currentTarget.style.background = 'var(--surface-hover)')}
                      onMouseLeave={(e) => (e.currentTarget.style.background = 'transparent')}
                    >
                      {/* Training name */}
                      <td style={{ ...tdStyle, paddingLeft: 'var(--spacing-6)' }}>
                        <div style={{ fontWeight: 'var(--font-weight-medium)', color: 'var(--text-primary)', marginBottom: 2 }}>
                          {row.training_name}
                        </div>
                        <div style={{ fontSize: 'var(--text-size-caption)', color: 'var(--text-tertiary)' }}>
                          {row.department}
                        </div>
                      </td>

                      {/* Completion */}
                      <td style={tdStyle}>
                        <div style={{ marginBottom: 4, fontSize: 'var(--text-size-caption)', color: 'var(--text-secondary)' }}>
                          {row.completion_rate}%
                        </div>
                        <div style={{ height: 4, borderRadius: 'var(--radius-full)', background: 'var(--surface-elevated)' }}>
                          <div style={{
                            height: '100%',
                            width: `${row.completion_rate}%`,
                            background: completionColor,
                            borderRadius: 'var(--radius-full)',
                          }} />
                        </div>
                      </td>

                      {/* ROI */}
                      <td style={tdStyle}>
                        <span style={{
                          fontWeight: 'var(--font-weight-semibold)',
                          color: row.roi_percentage > 0 ? 'var(--text-success)' : 'var(--text-error)',
                        }}>
                          {row.roi_percentage > 0 ? '+' : ''}{row.roi_percentage}%
                        </span>
                      </td>

                      {/* KPI Delta */}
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

                      {/* Learners */}
                      <td style={{ ...tdStyle, color: 'var(--text-secondary)' }}>
                        {row.learner_count.toLocaleString()}
                      </td>

                      {/* Status */}
                      <td style={tdStyle}>
                        <Chip label={STATUS_LABEL[row.status]} variant={STATUS_CHIP_MAP[row.status]} />
                      </td>

                      {/* Action */}
                      <td style={{ ...tdStyle, paddingRight: 'var(--spacing-6)', textAlign: 'right' }}>
                        <button style={{
                          background: 'transparent',
                          border: 'none',
                          color: 'var(--text-link)',
                          cursor: 'pointer',
                          fontSize: 'var(--text-size-body-sm)',
                          padding: 'var(--spacing-1) var(--spacing-2)',
                        }}>
                          →
                        </button>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>

          {/* Pagination */}
          <div style={{
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'center',
            padding: 'var(--spacing-3) var(--spacing-6)',
            borderTop: '1px solid var(--border-default)',
          }}>
            <span style={{ fontSize: 'var(--text-size-caption)', color: 'var(--text-tertiary)' }}>
              Showing {Math.min((page - 1) * perPage + 1, filtered.length)}–{Math.min(page * perPage, filtered.length)} of {filtered.length}
            </span>
            <div style={{ display: 'flex', gap: 'var(--spacing-2)' }}>
              {[
                { label: '←', disabled: page <= 1,          onClick: () => setPage(p => p - 1) },
                { label: '→', disabled: page >= totalPages,  onClick: () => setPage(p => p + 1) },
              ].map((btn) => (
                <button
                  key={btn.label}
                  onClick={btn.onClick}
                  disabled={btn.disabled}
                  style={{
                    width: 32,
                    height: 32,
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    background: 'var(--surface-elevated)',
                    border: '1px solid var(--border-default)',
                    borderRadius: 'var(--radius-md)',
                    color: btn.disabled ? 'var(--text-disabled)' : 'var(--text-secondary)',
                    cursor: btn.disabled ? 'not-allowed' : 'pointer',
                    fontSize: 14,
                    opacity: btn.disabled ? 0.5 : 1,
                  }}
                >
                  {btn.label}
                </button>
              ))}
            </div>
          </div>
        </>
      )}
    </Card>
  );
}

// ─── Executive Dashboard ──────────────────────────────────────────────────────

export interface ExecutiveDashboardProps {
  apiBase?: string;
}

export function ExecutiveDashboard({ apiBase = '/wp-json/zeryon/v1' }: ExecutiveDashboardProps) {
  const [filters, setFilters] = useState<Partial<FilterState>>({ period: '30d' });
  const [isRefreshing, setIsRefreshing] = useState(false);

  // Data states
  const [overview,        setOverview]        = useState<OverviewData | null>(null);
  const [trend,           setTrend]           = useState<TrendPoint[]>([]);
  const [ranking,         setRanking]         = useState<RankingItem[]>([]);
  const [recommendations, setRecommendations] = useState<Recommendation[]>([]);
  const [tableData,       setTableData]       = useState<TrainingRow[]>([]);

  const [loadingState, setLoadingState] = useState({ overview: true, trend: true, ranking: true, rec: true, table: true });
  const [errorState,   setErrorState]   = useState({ overview: false, trend: false, ranking: false, rec: false, table: false });

  const loadData = useCallback(() => {
    // In production: fetch from REST API with filters
    // For now: use mock data with simulated delay
    setLoadingState({ overview: true, trend: true, ranking: true, rec: true, table: true });
    setTimeout(() => {
      setOverview(MOCK_OVERVIEW);
      setTrend(MOCK_TREND);
      setRanking(MOCK_RANKING);
      setRecommendations(MOCK_RECOMMENDATIONS);
      setTableData(MOCK_TABLE);
      setLoadingState({ overview: false, trend: false, ranking: false, rec: false, table: false });
    }, 800);
  }, [filters]);

  useEffect(() => { loadData(); }, [loadData]);

  const handleRefresh = () => {
    setIsRefreshing(true);
    loadData();
    setTimeout(() => setIsRefreshing(false), 1000);
  };

  const handleFilterChange = (newFilters: Partial<FilterState>) => {
    setFilters(prev => ({ ...prev, ...newFilters }));
  };

  return (
    <div style={{ display: 'flex', flexDirection: 'column', flex: 1 }}>
      {/* Topbar */}
      <Topbar
        screenTitle="Overview"
        filters={filters}
        onFilterChange={handleFilterChange}
        onExport={() => console.log('Export triggered')}
        onRefresh={handleRefresh}
        isRefreshing={isRefreshing}
      />

      {/* Content */}
      <main style={{
        flex: 1,
        padding: 'var(--layout-content-y) var(--layout-content-x)',
        display: 'flex',
        flexDirection: 'column',
        gap: 'var(--layout-grid-gap)',
        overflowY: 'auto',
      }}>

        {/* ROW 1 — KPI tiles */}
        <KpiRow>
          <KpiTile
            label="ROI Score"
            value={overview ? `${overview.roi_percentage}%` : undefined}
            delta={overview ? `+${overview.roi_delta}% vs prev period` : undefined}
            trend="up"
            subtitle="((Benefit − Cost) / Cost) × 100"
            accent="success"
            isLoading={loadingState.overview}
            isError={errorState.overview}
          />
          <KpiTile
            label="Completion Rate"
            value={overview ? `${overview.completion_rate}%` : undefined}
            delta={overview ? `+${overview.completion_delta}% vs prev` : undefined}
            trend="up"
            accent="success"
            isLoading={loadingState.overview}
            isError={errorState.overview}
          />
          <KpiTile
            label="Avg KPI Delta"
            value={overview ? `+${overview.avg_kpi_delta}` : undefined}
            delta="Normalized score (0–100)"
            trend="up"
            subtitle="Post-training vs baseline"
            accent="info"
            isLoading={loadingState.overview}
            isError={errorState.overview}
          />
          <KpiTile
            label="Active Learners"
            value={overview ? overview.active_learners.toLocaleString() : undefined}
            delta={overview ? `+${overview.learner_delta} this period` : undefined}
            trend="up"
            accent="info"
            isLoading={loadingState.overview}
            isError={errorState.overview}
          />
        </KpiRow>

        {/* ROW 2 — Primary chart + Ranking */}
        <div style={{ display: 'flex', gap: 'var(--layout-grid-gap)' }}>
          <div style={{ flex: '2 1 0', minWidth: 0 }}>
            <RoiTrendChart
              data={trend}
              isLoading={loadingState.trend}
              isError={errorState.trend}
            />
          </div>
          <div style={{ flex: '1 1 0', minWidth: 0 }}>
            <RankingList
              data={ranking}
              isLoading={loadingState.ranking}
              isError={errorState.ranking}
            />
          </div>
        </div>

        {/* ROW 3 — Risk panel + Table */}
        <div style={{ display: 'flex', gap: 'var(--layout-grid-gap)' }}>
          <div style={{ flex: '1 1 0', minWidth: 0 }}>
            <RiskPanel
              data={recommendations}
              isLoading={loadingState.rec}
              isError={errorState.rec}
            />
          </div>
          <div style={{ flex: '2 1 0', minWidth: 0 }}>
            <TrainingTable
              data={tableData}
              isLoading={loadingState.table}
              isError={errorState.table}
            />
          </div>
        </div>
      </main>
    </div>
  );
}

export default ExecutiveDashboard;
