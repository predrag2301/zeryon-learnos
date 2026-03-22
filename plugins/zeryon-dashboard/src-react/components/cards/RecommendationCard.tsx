import React from 'react';

interface RecommendationCardProps {
  title: string;
  message: string;
  severity: 'INFO' | 'WARNING' | 'CRITICAL';
  flagType: string;
}

const severityColors = {
  INFO: '#3b82f6',
  WARNING: '#f59e0b',
  CRITICAL: '#ef4444',
};

const severityBg = {
  INFO: '#1e3a5f',
  WARNING: '#451a03',
  CRITICAL: '#450a0a',
};

export default function RecommendationCard({
  title,
  message,
  severity,
}: RecommendationCardProps) {
  return (
    <div
      style={{
        backgroundColor: severityBg[severity],
        border: `1px solid ${severityColors[severity]}33`,
        borderRadius: 10,
        padding: 16,
      }}
    >
      <div
        style={{
          display: 'flex',
          alignItems: 'center',
          gap: 8,
          marginBottom: 6,
        }}
      >
        <span
          style={{
            backgroundColor: severityColors[severity],
            borderRadius: 4,
            padding: '2px 8px',
            fontSize: 11,
            fontWeight: 600,
            color: '#fff',
          }}
        >
          {severity}
        </span>
        <span
          style={{
            fontSize: 14,
            fontWeight: 600,
            color: '#f1f5f9',
          }}
        >
          {title}
        </span>
      </div>
      <p
        style={{
          margin: 0,
          fontSize: 13,
          color: '#94a3b8',
          lineHeight: 1.5,
        }}
      >
        {message}
      </p>
    </div>
  );
}
