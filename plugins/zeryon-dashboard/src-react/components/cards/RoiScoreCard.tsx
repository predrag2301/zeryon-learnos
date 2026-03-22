import React from 'react';

interface RoiScoreCardProps {
  trainingTitle: string;
  roiPercentage: number;
  flag: 'HIGH' | 'NORMAL' | 'LOW';
  onClick?: () => void;
}

const flagColors = {
  HIGH: '#10b981',
  NORMAL: '#3b82f6',
  LOW: '#ef4444',
};

const flagLabels = {
  HIGH: '↑ High ROI',
  NORMAL: 'ROI',
  LOW: '↓ Low ROI',
};

export default function RoiScoreCard({
  trainingTitle,
  roiPercentage,
  flag,
  onClick,
}: RoiScoreCardProps) {
  return (
    <div
      onClick={onClick}
      style={{
        backgroundColor: '#1e293b',
        borderRadius: 12,
        padding: '20px',
        border: '1px solid #334155',
        cursor: onClick ? 'pointer' : 'default',
        minWidth: 200,
        transition: 'border-color 0.15s',
      }}
    >
      <div
        style={{
          fontSize: 12,
          color: '#64748b',
          marginBottom: 8,
          textOverflow: 'ellipsis',
          overflow: 'hidden',
          whiteSpace: 'nowrap',
        }}
      >
        {trainingTitle}
      </div>
      <div
        style={{
          fontSize: 28,
          fontWeight: 700,
          color: flagColors[flag],
          fontVariantNumeric: 'tabular-nums',
        }}
      >
        {roiPercentage.toFixed(1)}%
      </div>
      <div
        style={{
          fontSize: 11,
          color: flagColors[flag],
          marginTop: 4,
        }}
      >
        {flagLabels[flag]}
      </div>
    </div>
  );
}
