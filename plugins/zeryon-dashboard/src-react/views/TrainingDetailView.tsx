import React, { useState } from 'react';
import { useRoiData } from '../hooks/useRoiData';
import { useKpiTrend } from '../hooks/useKpiTrend';

interface Props {
  trainingId: string;
}

type Tab = 'roi' | 'kpi' | 'cohort' | 'correlation' | 'recommendations';

export default function TrainingDetailView({ trainingId }: Props) {
  const [activeTab, setActiveTab] = useState<Tab>('roi');
  const { data: roiData, loading: roiLoading } = useRoiData(trainingId);

  const tabs: Array<{ key: Tab; label: string }> = [
    { key: 'roi', label: 'ROI' },
    { key: 'kpi', label: 'KPI Trends' },
    { key: 'cohort', label: 'Cohorts' },
    { key: 'correlation', label: 'Correlation' },
    { key: 'recommendations', label: 'Recommendations' },
  ];

  return (
    <div>
      <div
        style={{
          display: 'flex',
          gap: 4,
          marginBottom: 24,
          borderBottom: '1px solid #334155',
          paddingBottom: 0,
        }}
      >
        {tabs.map((tab) => (
          <button
            key={tab.key}
            onClick={() => setActiveTab(tab.key)}
            style={{
              padding: '8px 16px',
              border: 'none',
              background: 'none',
              cursor: 'pointer',
              fontSize: 14,
              color: activeTab === tab.key ? '#f1f5f9' : '#64748b',
              fontWeight: activeTab === tab.key ? 600 : 400,
              borderBottom:
                activeTab === tab.key ? '2px solid #3b82f6' : '2px solid transparent',
            }}
          >
            {tab.label}
          </button>
        ))}
      </div>
      {activeTab === 'roi' &&
        (roiLoading ? (
          <div style={{ color: '#64748b' }}>Loading ROI data...</div>
        ) : roiData ? (
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fill, minmax(200px, 1fr))',
              gap: 16,
            }}
          >
            {[
              { label: 'ROI', value: `${(roiData.roi_percentage ?? 0).toFixed(1)}%` },
              {
                label: 'Total Benefit',
                value: `€${(roiData.total_benefit_eur ?? 0).toLocaleString()}`,
              },
              { label: 'Total Cost', value: `€${(roiData.total_cost_eur ?? 0).toLocaleString()}` },
              { label: 'Users Included', value: roiData.included_users ?? 0 },
            ].map((stat) => (
              <div
                key={stat.label}
                style={{
                  backgroundColor: '#1e293b',
                  borderRadius: 10,
                  padding: 20,
                  border: '1px solid #334155',
                }}
              >
                <div
                  style={{
                    fontSize: 12,
                    color: '#64748b',
                    marginBottom: 4,
                  }}
                >
                  {stat.label}
                </div>
                <div
                  style={{
                    fontSize: 22,
                    fontWeight: 700,
                    color: '#f1f5f9',
                  }}
                >
                  {stat.value}
                </div>
              </div>
            ))}
          </div>
        ) : (
          <div style={{ color: '#ef4444' }}>No ROI data available.</div>
        ))}
      {activeTab !== 'roi' && (
        <div
          style={{
            color: '#64748b',
            padding: 24,
            textAlign: 'center',
          }}
        >
          {activeTab.charAt(0).toUpperCase() + activeTab.slice(1)} data loading...
        </div>
      )}
    </div>
  );
}
