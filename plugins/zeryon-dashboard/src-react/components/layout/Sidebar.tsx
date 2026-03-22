import React from 'react';

type View = 'overview' | 'training-detail' | 'cohort' | 'kpi' | 'config' | 'ranking';

interface SidebarProps {
  activeView: View;
  onNavigate: (view: View) => void;
}

const navItems: Array<{ view: View; label: string; capability?: string }> = [
  { view: 'overview', label: 'Overview' },
  { view: 'ranking', label: 'Training Ranking' },
  { view: 'kpi', label: 'KPI Management', capability: 'manage_kpi' },
  { view: 'config', label: 'Configuration', capability: 'manage_config' },
];

export default function Sidebar({ activeView, onNavigate }: SidebarProps) {
  const caps = window.ZERYON_CONFIG?.capabilities ?? {};

  return (
    <nav style={{ padding: '24px 0' }}>
      <div
        style={{
          padding: '0 16px 24px',
          borderBottom: '1px solid #334155',
        }}
      >
        <div style={{ fontSize: 18, fontWeight: 700, letterSpacing: '-0.025em', color: '#f1f5f9' }}>
          ZERYON
        </div>
        <div
          style={{
            fontSize: 12,
            color: '#64748b',
            display: 'block',
            marginTop: 2,
          }}
        >
          Learning Analytics
        </div>
      </div>
      <ul
        style={{
          listStyle: 'none',
          margin: 0,
          padding: '16px 8px 0',
        }}
      >
        {navItems.map(({ view, label, capability }) => {
          if (capability && !caps[capability]) return null;
          const isActive = activeView === view;
          return (
            <li key={view}>
              <button
                onClick={() => onNavigate(view)}
                style={{
                  display: 'block',
                  width: '100%',
                  textAlign: 'left',
                  padding: '8px 12px',
                  borderRadius: 8,
                  border: 'none',
                  cursor: 'pointer',
                  fontSize: 14,
                  backgroundColor: isActive ? '#1d4ed8' : 'transparent',
                  color: isActive ? '#f1f5f9' : '#94a3b8',
                  fontWeight: isActive ? 600 : 400,
                  transition: 'all 0.15s ease',
                }}
              >
                {label}
              </button>
            </li>
          );
        })}
      </ul>
    </nav>
  );
}
