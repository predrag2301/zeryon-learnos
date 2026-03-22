import React, { useEffect, useState } from 'react';
import RoiScoreCard from '../components/cards/RoiScoreCard';
import RecommendationCard from '../components/cards/RecommendationCard';
import { zeryonApi } from '../api/zeryonApiClient';

interface OverviewViewProps {
  onSelectTraining: (id: string) => void;
}

export default function OverviewView({ onSelectTraining }: OverviewViewProps) {
  const [overview, setOverview] = useState<any>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    zeryonApi
      .getDashboardOverview()
      .then(setOverview)
      .finally(() => setLoading(false));
  }, []);

  if (loading)
    return (
      <div style={{ color: '#64748b', padding: 24 }}>Loading overview...</div>
    );
  if (!overview)
    return (
      <div style={{ color: '#ef4444', padding: 24 }}>
        Failed to load overview.
      </div>
    );

  return (
    <div>
      <div
        style={{
          display: 'flex',
          gap: 16,
          marginBottom: 32,
          flexWrap: 'wrap',
        }}
      >
        {(overview.top_trainings ?? []).map((t: any) => (
          <RoiScoreCard
            key={t.training_id}
            trainingTitle={t.training_title}
            roiPercentage={t.roi_percentage ?? 0}
            flag={t.flag ?? 'NORMAL'}
            onClick={() => onSelectTraining(t.training_id)}
          />
        ))}
      </div>
      <div
        style={{
          display: 'flex',
          gap: 16,
          marginBottom: 32,
        }}
      >
        {[
          {
            label: 'Total Programs',
            value: overview.total_programs ?? 0,
          },
          {
            label: 'Active Flags',
            value: overview.active_recommendations ?? 0,
          },
          {
            label: 'Last Computed',
            value: overview.last_computed_at
              ? new Date(overview.last_computed_at * 1000).toLocaleDateString()
              : '—',
          },
        ].map((stat) => (
          <div
            key={stat.label}
            style={{
              backgroundColor: '#1e293b',
              borderRadius: 10,
              padding: 20,
              border: '1px solid #334155',
              minWidth: 160,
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
                fontSize: 24,
                fontWeight: 700,
                color: '#f1f5f9',
              }}
            >
              {stat.value}
            </div>
          </div>
        ))}
      </div>
      {(overview.recent_flags ?? []).length > 0 && (
        <div>
          <h2
            style={{
              fontSize: 14,
              fontWeight: 600,
              color: '#94a3b8',
              marginBottom: 12,
            }}
          >
            Active Critical Flags
          </h2>
          <div
            style={{
              display: 'flex',
              flexDirection: 'column',
              gap: 8,
            }}
          >
            {overview.recent_flags.map((r: any) => (
              <RecommendationCard
                key={r.id}
                title={r.title}
                message={r.message}
                severity={r.severity}
                flagType={r.flag_type}
              />
            ))}
          </div>
        </div>
      )}
    </div>
  );
}
