/**
 * ZERYON — team/performance
 * PREGA/ZERYON UI Architect v1
 * Role: Team Lead (row-level scoped — own team_id only)
 *
 * SECURITY: All API calls include team_id scope from
 * AuthMiddleware::getCurrentTeamScope(). No cross-team data.
 */

import React, { useState, useEffect, useCallback } from 'react';
import {
  LineChart, Line, CartesianGrid, XAxis, YAxis, Tooltip, Legend,
  ResponsiveContainer, ReferenceLine,
} from 'recharts';
import { tokens } from '../tokens/tokens';
import { KpiTile, KpiRow }    from './KpiTile';
import { Card, CardHeader, SkeletonRows, SkeletonChart, EmptyState, ErrorState, Chip } from './Card';
import { Topbar, FilterState } from './Topbar';

// ─── Types ────────────────────────────────────────────────────────────────────

interface TeamSummary {
  team_name:         string;
  member_count:      number;
  completion_rate:   number;
  completion_delta:  number;
  roi_percentage:    number;
  active_members:    number;
  total_members:     number;
  overdue_count:     number;
}

interface TrendPoint {
  period_label:    string;
  team_completion: number;
  org_avg:         number;
}

interface MemberRanking {
  rank:             number;
  name:             string;
  initials:         string;
  role:             string;
  completion_rate:  number;
  color:            string;
}

interface MatrixRow {
  member_id:       string;
  member_name:     string;
  initials:        string;
  role:            string;
  trainings:       MatrixCell[];
  overall:         { completed: number; total: number };
  roi_contribution: number;
}

interface MatrixCell {
  training_id:   string;
  training_name: string;
  status:        'COMPLETED' | 'IN_PROGRESS' | 'NOT_STARTED' | 'OVERDUE';
  progress?:     number;
}

// ─── Mock data ────────────────────────────────────────────────────────────────

const MOCK_SUMMARY: TeamSummary = {
  team_name:        'Sales Team Alpha',
  member_count:     22,
  completion_rate:  83.4,
  completion_delta: 6.1,
  roi_percentage:   128,
  active_members:   18,
  total_members:    22,
  overdue_count:    3,
};

const MOCK_TREND: TrendPoint[] = [
  { period_label: 'Jan', team_completion: 68,   org_avg: 64 },
  { period_label: 'Feb', team_completion: 72,   org_avg: 66 },
  { period_label: 'Mar', team_completion: 75.4, org_avg: 68 },
  { period_label: 'Apr', team_completion: 71.2, org_avg: 69 },
  { period_label: 'May', team_completion: 77.8, org_avg: 71 },
  { period_label: 'Jun', team_completion: 80.1, org_avg: 73 },
  { period_label: 'Jul', team_completion: 81.5, org_avg: 74 },
  { period_label: 'Aug', team_completion: 82.9, org_avg: 75 },
  { period_label: 'Sep', team_completion: 83.4, org_avg: 76 },
];

const MEMBER_COLORS = [tokens.chart.primary, tokens.chart.secondary, tokens.chart.tertiary, tokens.chart.quaternary, tokens.chart.quinary];

const MOCK_MEMBERS: MemberRanking[] = [
  { rank: 1, name: 'Sarah Chen',      initials: 'SC', role: 'Senior AE',    completion_rate: 97, color: MEMBER_COLORS[0] },
  { rank: 2, name: 'Marcus Weber',    initials: 'MW', role: 'AE',           completion_rate: 94, color: MEMBER_COLORS[1] },
  { rank: 3, name: 'Lena Müller',     initials: 'LM', role: 'Senior AE',    completion_rate: 91, color: MEMBER_COLORS[2] },
  { rank: 4, name: 'Tom Kowalski',    initials: 'TK', role: 'AE',           completion_rate: 88, color: MEMBER_COLORS[3] },
  { rank: 5, name: 'Ana Rodriguez',   initials: 'AR', role: 'Junior AE',    completion_rate: 84, color: MEMBER_COLORS[4] },
  { rank: 6, name: 'James Mitchell',  initials: 'JM', role: 'AE',           completion_rate: 79, color: MEMBER_COLORS[0] },
  { rank: 7, name: 'Priya Sharma',    initials: 'PS', role: 'Junior AE',    completion_rate: 71, color: MEMBER_COLORS[1] },
  { rank: 8, name: 'David Park',      initials: 'DP', role: 'AE',           completion_rate: 58, color: MEMBER_COLORS[2] },
];

const TRAININGS = ['Sales Tech.', 'Leadership', 'CRM Mastery', 'Compliance', 'Data Skills'];

const MOCK_MATRIX: MatrixRow[] = [
  { member_id: '1', member_name: 'Sarah Chen',     initials: 'SC', role: 'Sr. AE',    overall: { completed: 5, total: 5 }, roi_contribution: 42, trainings: TRAININGS.map((_, i) => ({ training_id: String(i), training_name: TRAININGS[i], status: 'COMPLETED' })) },
  { member_id: '2', member_name: 'Marcus Weber',   initials: 'MW', role: 'AE',        overall: { completed: 4, total: 5 }, roi_contribution: 38, trainings: TRAININGS.map((t, i) => ({ training_id: String(i), training_name: t, status: i < 4 ? 'COMPLETED' : 'IN_PROGRESS', progress: i === 4 ? 65 : undefined })) as MatrixCell[] },
  { member_id: '3', member_name: 'Lena Müller',    initials: 'LM', role: 'Sr. AE',    overall: { completed: 4, total: 5 }, roi_contribution: 35, trainings: TRAININGS.map((t, i) => ({ training_id: String(i), training_name: t, status: i < 4 ? 'COMPLETED' : 'NOT_STARTED' })) as MatrixCell[] },
  { member_id: '4', member_name: 'Tom Kowalski',   initials: 'TK', role: 'AE',        overall: { completed: 3, total: 5 }, roi_contribution: 28, trainings: TRAININGS.map((t, i) => ({ training_id: String(i), training_name: t, status: i < 3 ? 'COMPLETED' : i === 3 ? 'IN_PROGRESS' : 'NOT_STARTED', progress: i === 3 ? 42 : undefined })) as MatrixCell[] },
  { member_id: '5', member_name: 'Ana Rodriguez',  initials: 'AR', role: 'Jr. AE',    overall: { completed: 3, total: 5 }, roi_contribution: 22, trainings: TRAININGS.map((t, i) => ({ training_id: String(i), training_name: t, status: i < 3 ? 'COMPLETED' : 'NOT_STARTED' })) as MatrixCell[] },
  { member_id: '6', member_name: 'James Mitchell', initials: 'JM', role: 'AE',        overall: { completed: 2, total: 5 }, roi_contribution: 18, trainings: TRAININGS.map((t, i) => ({ training_id: String(i), training_name: t, status: i < 2 ? 'COMPLETED' : i === 2 ? 'OVERDUE' : 'NOT_STARTED' })) as MatrixCell[] },
  { member_id: '7', member_name: 'Priya Sharma',   initials: 'PS', role: 'Jr. AE',    overall: { completed: 2, total: 5 }, roi_contribution: 14, trainings: TRAININGS.map((t, i) => ({ training_id: String(i), training_name: t, status: i < 2 ? 'COMPLETED' : i === 3 ? 'OVERDUE' : 'NOT_STARTED' })) as MatrixCell[] },
  { member_id: '8', member_name: 'David Park',     initials: 'DP', role: 'AE',        overall: { completed: 1, total: 5 }, roi_contribution: 9,  trainings: TRAININGS.map((t, i) => ({ training_id: String(i), training_name: t, status: i === 0 ? 'COMPLETED' : i <= 2 ? 'OVERDUE' : 'NOT_STARTED' })) as MatrixCell[] },
];

// ─── Custom Tooltip ───────────────────────────────────────────────────────────

function CustomTooltip({ active, payload, label }: any) {
  if (!active || !payload?.length) return null;
  return (
    <div style={{ background: tokens.chart.tooltipBg, border: `1px solid ${tokens.border.default}`, borderRadius: tokens.radius.md, padding: `${tokens.spacing[3]}px ${tokens.spacing[4]}px`, fontSize: tokens.typography.size.bodySm }}>
      <div style={{ color: tokens.text.secondary, marginBottom: 4, fontSize: tokens.typography.size.label }}>{label}</div>
      {payload.map((e: any) => (
        <div key={e.dataKey} style={{ color: e.color, fontWeight: tokens.typography.weight.medium }}>
          {e.name}: {e.value.toFixed(1)}%
        </div>
      ))}
    </div>
  );
}

// ─── Trend Chart ──────────────────────────────────────────────────────────────

function TeamTrendChart({ data, isLoading, isError }: { data: TrendPoint[]; isLoading: boolean; isError: boolean }) {
  return (
    <Card style={{ height: 340 }}>
      <CardHeader title="Team Completion Trend" subtitle="My team vs organization average" />
      {isLoading ? <SkeletonChart height={240} /> : isError ? <ErrorState /> : data.length === 0 ? <EmptyState /> : (
        <ResponsiveContainer width="100%" height={240}>
          <LineChart data={data} margin={{ top: 8, right: 16, bottom: 0, left: 0 }}>
            <CartesianGrid stroke={tokens.chart.grid} strokeDasharray="3 3" vertical={false} />
            <XAxis dataKey="period_label" tick={{ fill: tokens.chart.axis, fontSize: 11 }} axisLine={{ stroke: tokens.chart.grid }} tickLine={false} />
            <YAxis tick={{ fill: tokens.chart.axis, fontSize: 11 }} axisLine={false} tickLine={false} tickFormatter={(v) => `${v}%`} domain={[50, 100]} />
            <Tooltip content={<CustomTooltip />} />
            <ReferenceLine y={80} stroke={tokens.status.warning.base} strokeDasharray="3 3" label={{ value: 'Target 80%', fill: tokens.status.warning.base, fontSize: 10 }} />
            <Legend wrapperStyle={{ fontSize: tokens.typography.size.caption, paddingTop: 8 }} />
            <Line type="monotone" dataKey="team_completion" name="My Team" stroke={tokens.chart.primary} strokeWidth={2.5} dot={false} activeDot={{ r: 4 }} />
            <Line type="monotone" dataKey="org_avg"         name="Org Avg" stroke={tokens.chart.secondary} strokeWidth={1.5} strokeDasharray="4 4" dot={false} />
          </LineChart>
        </ResponsiveContainer>
      )}
    </Card>
  );
}

// ─── Member Ranking ───────────────────────────────────────────────────────────

function MemberRankingCard({ data, isLoading, isError }: { data: MemberRanking[]; isLoading: boolean; isError: boolean }) {
  return (
    <Card style={{ height: 340, display: 'flex', flexDirection: 'column' }}>
      <CardHeader title="Member Progress" subtitle="Ranked by completion rate — Team Lead only" />
      <div style={{ flex: 1, overflowY: 'auto' }}>
        {isLoading ? <SkeletonRows rows={6} height={40} gap={4} /> : isError ? <ErrorState /> : data.length === 0 ? <EmptyState message="No members in your team" /> : (
          data.map((member, index) => (
            <div key={member.rank} style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--spacing-3)',
              padding: 'var(--spacing-2) 0',
              borderBottom: index < data.length - 1 ? '1px solid var(--border-subtle)' : 'none',
            }}>
              {/* Rank */}
              <div style={{
                width: 22, height: 22, borderRadius: tokens.radius.full, flexShrink: 0,
                background: member.rank === 1 ? tokens.status.success.bg : tokens.surface.elevated,
                display: 'flex', alignItems: 'center', justifyContent: 'center',
                fontSize: tokens.typography.size.caption, fontWeight: tokens.typography.weight.bold,
                color: member.rank === 1 ? tokens.text.success : tokens.text.tertiary,
              }}>{member.rank}</div>

              {/* Avatar */}
              <div style={{
                width: 30, height: 30, borderRadius: tokens.radius.full, flexShrink: 0,
                background: member.color + '30',
                border: `1px solid ${member.color}40`,
                display: 'flex', alignItems: 'center', justifyContent: 'center',
                fontSize: tokens.typography.size.caption, fontWeight: tokens.typography.weight.bold,
                color: member.color,
              }}>{member.initials}</div>

              {/* Name + bar */}
              <div style={{ flex: 1, minWidth: 0 }}>
                <div style={{ fontSize: tokens.typography.size.bodySm, fontWeight: tokens.typography.weight.medium, color: tokens.text.primary, marginBottom: 4 }}>
                  {member.name}
                </div>
                <div style={{ height: 4, borderRadius: tokens.radius.full, background: tokens.surface.elevated, overflow: 'hidden' }}>
                  <div style={{
                    height: '100%',
                    width: `${member.completion_rate}%`,
                    background: member.completion_rate >= 80 ? tokens.status.success.base : member.completion_rate >= 60 ? tokens.status.warning.base : tokens.status.error.base,
                    borderRadius: tokens.radius.full,
                    transition: 'width var(--transition-slow)',
                  }} />
                </div>
              </div>

              <div style={{ fontSize: tokens.typography.size.bodySm, fontWeight: tokens.typography.weight.semibold, color: tokens.text.primary, minWidth: 36, textAlign: 'right', flexShrink: 0 }}>
                {member.completion_rate}%
              </div>
            </div>
          ))
        )}
      </div>
    </Card>
  );
}

// ─── Training Matrix ──────────────────────────────────────────────────────────

const CELL_CONFIG = {
  COMPLETED:   { bg: tokens.status.success.bg,   text: tokens.text.success,   label: '✓' },
  IN_PROGRESS: { bg: tokens.status.info.bg,       text: tokens.text.link,      label: '…' },
  NOT_STARTED: { bg: 'transparent',               text: tokens.text.disabled,  label: '—' },
  OVERDUE:     { bg: tokens.status.warning.bg,    text: tokens.text.warning,   label: '⚠' },
};

function MatrixCell({ cell }: { cell: MatrixCell }) {
  const conf = CELL_CONFIG[cell.status];
  return (
    <td style={{
      padding: '8px 4px',
      textAlign: 'center',
      borderBottom: '1px solid var(--border-subtle)',
      borderRight: '1px solid var(--border-subtle)',
    }}>
      {cell.status === 'IN_PROGRESS' && cell.progress !== undefined ? (
        <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', gap: 3 }}>
          <div style={{
            width: 28, height: 28, borderRadius: tokens.radius.full,
            background: conf.bg,
            display: 'flex', alignItems: 'center', justifyContent: 'center',
            fontSize: 11, color: conf.text, fontWeight: tokens.typography.weight.bold,
          }}>
            {cell.progress}%
          </div>
        </div>
      ) : (
        <div style={{
          display: 'inline-flex', alignItems: 'center', justifyContent: 'center',
          width: 26, height: 26, borderRadius: tokens.radius.full,
          background: conf.bg,
          fontSize: 13, color: conf.text, fontWeight: tokens.typography.weight.semibold,
        }}>
          {conf.label}
        </div>
      )}
    </td>
  );
}

function TrainingMatrix({ data, isLoading, isError }: { data: MatrixRow[]; isLoading: boolean; isError: boolean }) {
  if (!data.length) return null;
  const trainings = data[0].trainings;

  const thStyle: React.CSSProperties = {
    padding: '10px 8px',
    fontSize: tokens.typography.size.caption,
    fontWeight: tokens.typography.weight.semibold,
    color: tokens.text.tertiary,
    textAlign: 'center' as const,
    borderBottom: '1px solid var(--border-default)',
    borderRight: '1px solid var(--border-subtle)',
    background: 'var(--surface-panel)',
    whiteSpace: 'nowrap' as const,
    maxWidth: 90,
    overflow: 'hidden',
    textOverflow: 'ellipsis',
  };

  return (
    <Card noPadding>
      <div style={{ padding: 'var(--spacing-4) var(--spacing-6)', borderBottom: '1px solid var(--border-subtle)', display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
        <h3 style={{ margin: 0, fontSize: 'var(--text-size-h3)', fontWeight: 'var(--font-weight-semibold)', color: 'var(--text-primary)' }}>
          Team Training Matrix
        </h3>
        <div style={{ fontSize: 'var(--text-size-caption)', color: 'var(--text-tertiary)', display: 'flex', gap: 'var(--spacing-4)' }}>
          {Object.entries(CELL_CONFIG).map(([key, conf]) => (
            <span key={key} style={{ display: 'flex', alignItems: 'center', gap: 4 }}>
              <span style={{ display: 'inline-block', width: 8, height: 8, borderRadius: '50%', background: conf.bg === 'transparent' ? tokens.border.default : conf.bg, border: `1px solid ${conf.text}40` }} />
              {key.replace('_', ' ').toLowerCase().replace(/\b\w/g, c => c.toUpperCase())}
            </span>
          ))}
        </div>
      </div>

      {isLoading ? (
        <div style={{ padding: 'var(--spacing-6)' }}><SkeletonRows rows={6} height={48} gap={1} /></div>
      ) : isError ? (
        <div style={{ padding: 'var(--spacing-6)' }}><ErrorState /></div>
      ) : data.length === 0 ? (
        <div style={{ padding: 'var(--spacing-6)' }}><EmptyState message="No training data for your team" /></div>
      ) : (
        <>
          <div style={{ overflowX: 'auto' }}>
            <table style={{ width: '100%', borderCollapse: 'collapse' }}>
              <thead>
                <tr>
                  <th style={{ ...thStyle, textAlign: 'left', paddingLeft: 'var(--spacing-6)', width: '22%', borderRight: '1px solid var(--border-default)' }}>Member</th>
                  {trainings.map((t) => (
                    <th key={t.training_id} style={{ ...thStyle, width: '12%' }} title={t.training_name}>
                      {t.training_name.length > 12 ? t.training_name.slice(0, 12) + '…' : t.training_name}
                    </th>
                  ))}
                  <th style={{ ...thStyle, width: '10%' }}>Overall</th>
                  <th style={{ ...thStyle, width: '10%', borderRight: 'none' }}>ROI Impact</th>
                </tr>
              </thead>
              <tbody>
                {data.map((row) => {
                  const overallPct = Math.round((row.overall.completed / row.overall.total) * 100);
                  const overallColor = overallPct >= 80 ? tokens.status.success.base : overallPct >= 50 ? tokens.status.warning.base : tokens.status.error.base;
                  return (
                    <tr key={row.member_id}
                      onMouseEnter={(e) => (e.currentTarget.style.background = 'var(--surface-hover)')}
                      onMouseLeave={(e) => (e.currentTarget.style.background = 'transparent')}
                    >
                      {/* Member */}
                      <td style={{ padding: '10px var(--spacing-4) 10px var(--spacing-6)', borderBottom: '1px solid var(--border-subtle)', borderRight: '1px solid var(--border-default)', verticalAlign: 'middle' }}>
                        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-2)' }}>
                          <div style={{
                            width: 28, height: 28, borderRadius: tokens.radius.full, flexShrink: 0,
                            background: tokens.surface.elevated,
                            display: 'flex', alignItems: 'center', justifyContent: 'center',
                            fontSize: tokens.typography.size.caption, fontWeight: tokens.typography.weight.bold, color: tokens.text.secondary,
                          }}>{row.initials}</div>
                          <div>
                            <div style={{ fontSize: tokens.typography.size.bodySm, fontWeight: tokens.typography.weight.medium, color: tokens.text.primary }}>{row.member_name}</div>
                            <div style={{ fontSize: tokens.typography.size.caption, color: tokens.text.tertiary }}>{row.role}</div>
                          </div>
                        </div>
                      </td>

                      {/* Training cells */}
                      {row.trainings.map((cell) => <MatrixCell key={cell.training_id} cell={cell} />)}

                      {/* Overall */}
                      <td style={{ padding: 8, textAlign: 'center', borderBottom: '1px solid var(--border-subtle)', borderRight: '1px solid var(--border-subtle)' }}>
                        <div style={{ fontSize: tokens.typography.size.caption, fontWeight: tokens.typography.weight.semibold, color: overallColor }}>
                          {row.overall.completed}/{row.overall.total}
                        </div>
                      </td>

                      {/* ROI Impact */}
                      <td style={{ padding: 8, textAlign: 'center', borderBottom: '1px solid var(--border-subtle)' }}>
                        <div style={{ fontSize: tokens.typography.size.caption, fontWeight: tokens.typography.weight.semibold, color: tokens.text.success }}>
                          +{row.roi_contribution}%
                        </div>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>

          {/* GDPR note */}
          <div style={{ padding: 'var(--spacing-3) var(--spacing-6)', borderTop: '1px solid var(--border-subtle)', fontSize: 'var(--text-size-caption)', color: 'var(--text-tertiary)' }}>
            Individual member data is visible to Team Lead only. Management sees aggregated team data. Data shown for selected period.
          </div>
        </>
      )}
    </Card>
  );
}

// ─── Team Lead View ───────────────────────────────────────────────────────────

export interface TeamLeadViewProps {
  teamId?:  string;
  apiBase?: string;
}

export function TeamLeadView({ teamId, apiBase = '/wp-json/zeryon/v1' }: TeamLeadViewProps) {
  const [filters, setFilters]     = useState<Partial<FilterState>>({ period: '30d' });
  const [isRefreshing, setRefresh] = useState(false);
  const [summary,   setSummary]   = useState<TeamSummary | null>(null);
  const [trend,     setTrend]     = useState<TrendPoint[]>([]);
  const [members,   setMembers]   = useState<MemberRanking[]>([]);
  const [matrix,    setMatrix]    = useState<MatrixRow[]>([]);
  const [loading, setLoading]     = useState({ kpi: true, trend: true, members: true, matrix: true });
  const [error,   setError]       = useState({ kpi: false, trend: false, members: false, matrix: false });

  const loadData = useCallback(() => {
    setLoading({ kpi: true, trend: true, members: true, matrix: true });
    setTimeout(() => {
      setSummary(MOCK_SUMMARY);
      setTrend(MOCK_TREND);
      setMembers(MOCK_MEMBERS);
      setMatrix(MOCK_MATRIX);
      setLoading({ kpi: false, trend: false, members: false, matrix: false });
    }, 700);
  }, [teamId, filters]);

  useEffect(() => { loadData(); }, [loadData]);

  const handleRefresh = () => { setRefresh(true); loadData(); setTimeout(() => setRefresh(false), 900); };

  return (
    <div style={{ display: 'flex', flexDirection: 'column', flex: 1 }}>
      <Topbar
        screenTitle="My Team"
        teamBadge={summary ? `${summary.team_name} · ${summary.member_count} members` : undefined}
        filters={filters}
        onFilterChange={(f) => setFilters(prev => ({ ...prev, ...f }))}
        onExport={() => {}}
        onRefresh={handleRefresh}
        isRefreshing={isRefreshing}
      />

      <main style={{ flex: 1, padding: 'var(--layout-content-y) var(--layout-content-x)', display: 'flex', flexDirection: 'column', gap: 'var(--layout-grid-gap)', overflowY: 'auto' }}>

        {/* ROW 1 — KPI tiles */}
        <KpiRow>
          <KpiTile
            label="Team Completion"
            value={summary ? `${summary.completion_rate}%` : undefined}
            delta={summary ? `+${summary.completion_delta}% vs prev` : undefined}
            trend="up"
            accent="success"
            isLoading={loading.kpi}
          />
          <KpiTile
            label="Team ROI"
            value={summary ? `${summary.roi_percentage}%` : undefined}
            delta="Across all trainings"
            trend="up"
            accent="success"
            isLoading={loading.kpi}
          />
          <KpiTile
            label="Members Active"
            value={summary ? `${summary.active_members} / ${summary.total_members}` : undefined}
            delta={summary ? `${summary.total_members - summary.active_members} not enrolled` : undefined}
            trend={summary && summary.active_members < summary.total_members ? 'down' : 'up'}
            accent={summary && summary.active_members < summary.total_members ? 'warning' : 'success'}
            isLoading={loading.kpi}
          />
          <KpiTile
            label="Overdue"
            value={summary ? String(summary.overdue_count) : undefined}
            delta="Trainings past deadline"
            trend="down"
            accent={summary && summary.overdue_count > 0 ? 'error' : 'success'}
            isLoading={loading.kpi}
          />
        </KpiRow>

        {/* ROW 2 — Trend + Member ranking */}
        <div style={{ display: 'flex', gap: 'var(--layout-grid-gap)' }}>
          <div style={{ flex: '2 1 0', minWidth: 0 }}>
            <TeamTrendChart data={trend} isLoading={loading.trend} isError={error.trend} />
          </div>
          <div style={{ flex: '1 1 0', minWidth: 0 }}>
            <MemberRankingCard data={members} isLoading={loading.members} isError={error.members} />
          </div>
        </div>

        {/* ROW 3 — Training matrix full width */}
        <TrainingMatrix data={matrix} isLoading={loading.matrix} isError={error.matrix} />
      </main>
    </div>
  );
}

export default TeamLeadView;
