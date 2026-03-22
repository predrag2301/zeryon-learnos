/**
 * ZERYON — layout/app-shell
 * PREGA/ZERYON UI Architect v1
 *
 * Fixed sidebar (240px) + scrollable main column.
 * Token-driven, no hardcoded values.
 */

import React, { useState } from 'react';

// ─── Icons (inline SVG — no external icon library dependency) ─────────────────

const Icon = ({ path, size = 16, color = 'currentColor' }: { path: string; size?: number; color?: string }) => (
  <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke={color} strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round">
    <path d={path} />
  </svg>
);

const ICONS = {
  home:          'M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z M9 22V12h6v10',
  trendingUp:    'M23 6l-9.5 9.5-5-5L1 18 M17 6h6v6',
  graduationCap: 'M22 10v6M2 10l10-5 10 5-10 5z M6 12v5c3 3 9 3 12 0v-5',
  users:         'M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2 M23 21v-2a4 4 0 00-3-3.87 M16 3.13a4 4 0 010 7.75',
  building:      'M6 22V2l6 4 6-4v20 M6 12h12 M6 7h12',
  fileText:      'M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z M14 2v6h6 M16 13H8 M16 17H8 M10 9H8',
  settings:      'M12 15a3 3 0 100-6 3 3 0 000 6z M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z',
  shield:        'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z',
  chevronRight:  'M9 18l6-6-6-6',
};

// ─── Types ────────────────────────────────────────────────────────────────────

export type Screen = 'overview' | 'roi' | 'training' | 'cohorts' | 'teams' | 'reports' | 'settings' | 'gdpr';

export interface AppUser {
  name: string;
  role: 'management' | 'team_lead' | 'hr_ld' | 'analyst';
  initials: string;
  teamName?: string;
}

interface NavItem {
  id: Screen;
  label: string;
  icon: keyof typeof ICONS;
}

interface NavGroup {
  label: string;
  items: NavItem[];
}

interface AppShellProps {
  activeScreen: Screen;
  onNavigate: (screen: Screen) => void;
  user: AppUser;
  children: React.ReactNode;
}

// ─── Nav config ───────────────────────────────────────────────────────────────

const NAV_GROUPS: NavGroup[] = [
  {
    label: 'Analytics',
    items: [
      { id: 'overview',  label: 'Overview',         icon: 'home' },
      { id: 'roi',       label: 'ROI Analysis',     icon: 'trendingUp' },
      { id: 'training',  label: 'Training',         icon: 'graduationCap' },
      { id: 'cohorts',   label: 'Cohorts',          icon: 'users' },
    ],
  },
  {
    label: 'Management',
    items: [
      { id: 'teams',    label: 'Teams',   icon: 'building' },
      { id: 'reports',  label: 'Reports', icon: 'fileText' },
    ],
  },
  {
    label: 'System',
    items: [
      { id: 'settings', label: 'Settings', icon: 'settings' },
      { id: 'gdpr',     label: 'GDPR',     icon: 'shield' },
    ],
  },
];

const ROLE_LABELS: Record<AppUser['role'], string> = {
  management:  'Executive',
  team_lead:   'Team Lead',
  hr_ld:       'HR / L&D',
  analyst:     'Analyst',
};

// ─── Sidebar component ────────────────────────────────────────────────────────

function Sidebar({ activeScreen, onNavigate, user }: Omit<AppShellProps, 'children'>) {
  return (
    <aside style={{
      width: 'var(--layout-sidebar-width)',
      minWidth: 'var(--layout-sidebar-width)',
      height: '100vh',
      position: 'fixed',
      top: 0,
      left: 0,
      background: 'var(--surface-sidebar)',
      borderRight: '1px solid var(--border-subtle)',
      display: 'flex',
      flexDirection: 'column',
      zIndex: 50,
      overflow: 'hidden',
    }}>

      {/* Logo */}
      <div style={{
        padding: '0 var(--spacing-6)',
        height: 'var(--layout-topbar-height)',
        display: 'flex',
        alignItems: 'center',
        borderBottom: '1px solid var(--border-subtle)',
        flexShrink: 0,
      }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-3)' }}>
          {/* Logo mark */}
          <div style={{
            width: 28,
            height: 28,
            background: 'linear-gradient(135deg, var(--chart-primary), var(--chart-secondary))',
            borderRadius: 'var(--radius-md)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
          }}>
            <span style={{ color: '#fff', fontSize: 12, fontWeight: 700, fontFamily: 'var(--font-mono)' }}>Z</span>
          </div>
          <div>
            <div style={{
              color: 'var(--text-primary)',
              fontSize: 'var(--text-size-h3)',
              fontWeight: 'var(--font-weight-bold)',
              letterSpacing: '0.04em',
            }}>ZERYON</div>
            <div style={{
              color: 'var(--text-tertiary)',
              fontSize: 'var(--text-size-caption)',
              letterSpacing: '0.06em',
            }}>LearnOS v1.0</div>
          </div>
        </div>
      </div>

      {/* Nav groups */}
      <nav style={{ flex: 1, overflowY: 'auto', padding: 'var(--spacing-4) 0' }}>
        {NAV_GROUPS.map((group) => (
          <div key={group.label} style={{ marginBottom: 'var(--spacing-2)' }}>
            <div style={{
              padding: 'var(--spacing-4) var(--spacing-6) var(--spacing-2)',
              fontSize: 'var(--text-size-caption)',
              fontWeight: 'var(--font-weight-semibold)',
              color: 'var(--text-tertiary)',
              letterSpacing: '0.08em',
              textTransform: 'uppercase',
            }}>
              {group.label}
            </div>
            {group.items.map((item) => {
              const isActive = activeScreen === item.id;
              return (
                <button
                  key={item.id}
                  onClick={() => onNavigate(item.id)}
                  style={{
                    width: '100%',
                    display: 'flex',
                    alignItems: 'center',
                    gap: 'var(--spacing-3)',
                    padding: 'var(--spacing-3) var(--spacing-4)',
                    margin: '1px var(--spacing-3)',
                    width: 'calc(100% - 24px)',
                    borderRadius: 'var(--radius-md)',
                    border: isActive ? '1px solid var(--border-accent)' : '1px solid transparent',
                    background: isActive ? 'var(--surface-accent)' : 'transparent',
                    borderLeft: isActive ? '3px solid var(--border-accent)' : '3px solid transparent',
                    cursor: 'pointer',
                    transition: 'var(--transition-fast)',
                    textAlign: 'left',
                  }}
                  onMouseEnter={(e) => {
                    if (!isActive) (e.currentTarget as HTMLElement).style.background = 'var(--surface-hover)';
                  }}
                  onMouseLeave={(e) => {
                    if (!isActive) (e.currentTarget as HTMLElement).style.background = 'transparent';
                  }}
                >
                  <Icon
                    path={ICONS[item.icon]}
                    size={16}
                    color={isActive ? 'var(--text-link)' : 'var(--text-secondary)'}
                  />
                  <span style={{
                    fontSize: 'var(--text-size-body)',
                    fontWeight: isActive ? 'var(--font-weight-medium)' : 'var(--font-weight-regular)',
                    color: isActive ? 'var(--text-primary)' : 'var(--text-secondary)',
                  }}>
                    {item.label}
                  </span>
                </button>
              );
            })}
          </div>
        ))}
      </nav>

      {/* User avatar — bottom */}
      <div style={{
        padding: 'var(--spacing-4) var(--spacing-5)',
        borderTop: '1px solid var(--border-subtle)',
        display: 'flex',
        alignItems: 'center',
        gap: 'var(--spacing-3)',
        flexShrink: 0,
      }}>
        <div style={{
          width: 32,
          height: 32,
          borderRadius: 'var(--radius-full)',
          background: 'linear-gradient(135deg, var(--chart-primary), var(--chart-secondary))',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          fontSize: 'var(--text-size-caption)',
          fontWeight: 'var(--font-weight-bold)',
          color: '#fff',
          flexShrink: 0,
        }}>
          {user.initials}
        </div>
        <div style={{ overflow: 'hidden' }}>
          <div style={{
            fontSize: 'var(--text-size-body-sm)',
            fontWeight: 'var(--font-weight-medium)',
            color: 'var(--text-primary)',
            whiteSpace: 'nowrap',
            overflow: 'hidden',
            textOverflow: 'ellipsis',
          }}>
            {user.name}
          </div>
          <div style={{
            fontSize: 'var(--text-size-caption)',
            color: 'var(--text-tertiary)',
          }}>
            {ROLE_LABELS[user.role]}
          </div>
        </div>
      </div>
    </aside>
  );
}

// ─── AppShell ─────────────────────────────────────────────────────────────────

export function AppShell({ activeScreen, onNavigate, user, children }: AppShellProps) {
  return (
    <div style={{
      display: 'flex',
      minHeight: '100vh',
      background: 'var(--surface-page)',
      fontFamily: 'var(--font-sans)',
    }}>
      <Sidebar activeScreen={activeScreen} onNavigate={onNavigate} user={user} />

      {/* Main column — offset by sidebar width */}
      <div style={{
        marginLeft: 'var(--layout-sidebar-width)',
        flex: 1,
        display: 'flex',
        flexDirection: 'column',
        minHeight: '100vh',
        overflow: 'hidden',
      }}>
        {children}
      </div>
    </div>
  );
}

export default AppShell;
