import React from 'react';

interface ShellProps {
  sidebar: React.ReactNode;
  header: React.ReactNode;
  children: React.ReactNode;
}

export default function Shell({ sidebar, header, children }: ShellProps) {
  return (
    <div
      style={{
        display: 'flex',
        minHeight: '100vh',
        backgroundColor: '#0f172a',
        color: '#f1f5f9',
        fontFamily: 'Inter, system-ui, -apple-system, sans-serif',
      }}
    >
      <aside
        style={{
          width: 240,
          backgroundColor: '#1e293b',
          borderRight: '1px solid #334155',
          flexShrink: 0,
          position: 'sticky',
          top: 0,
          height: '100vh',
          overflowY: 'auto',
        }}
      >
        {sidebar}
      </aside>
      <div
        style={{
          flex: 1,
          display: 'flex',
          flexDirection: 'column',
          overflow: 'auto',
        }}
      >
        <div
          style={{
            borderBottom: '1px solid #334155',
            backgroundColor: '#1e293b',
            padding: '0 24px',
          }}
        >
          {header}
        </div>
        <main
          style={{
            flex: 1,
            padding: 24,
          }}
        >
          {children}
        </main>
      </div>
    </div>
  );
}
