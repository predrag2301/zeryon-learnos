import React, { useEffect, useState } from 'react';
import { zeryonApi } from '../api/zeryonApiClient';

interface Props {
  onSelectTraining: (id: string) => void;
}

export default function RankingView({ onSelectTraining }: Props) {
  const [rankings, setRankings] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    zeryonApi
      .getRanking()
      .then((d: any) => setRankings(d?.items ?? []))
      .finally(() => setLoading(false));
  }, []);

  if (loading)
    return <div style={{ color: '#64748b' }}>Loading rankings...</div>;

  return (
    <div>
      <h2
        style={{
          fontSize: 16,
          fontWeight: 600,
          color: '#f1f5f9',
          marginBottom: 16,
        }}
      >
        Training Ranking by ROI
      </h2>
      <table
        style={{
          width: '100%',
          borderCollapse: 'collapse',
        }}
      >
        <thead>
          <tr
            style={{
              borderBottom: '1px solid #334155',
            }}
          >
            {['Rank', 'Training', 'ROI %', 'Period', ''].map((h) => (
              <th
                key={h}
                style={{
                  textAlign: 'left',
                  padding: '8px 12px',
                  fontSize: 12,
                  color: '#64748b',
                  fontWeight: 600,
                }}
              >
                {h}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rankings.map((r: any, i: number) => (
            <tr
              key={r.training_id}
              style={{
                borderBottom: '1px solid #1e293b',
              }}
            >
              <td
                style={{
                  padding: '12px',
                  color: '#64748b',
                  fontSize: 14,
                }}
              >
                #{i + 1}
              </td>
              <td
                style={{
                  padding: '12px',
                  color: '#f1f5f9',
                  fontSize: 14,
                }}
              >
                {r.training_title}
              </td>
              <td
                style={{
                  padding: '12px',
                  fontSize: 14,
                  color: r.roi_percentage >= 0 ? '#10b981' : '#ef4444',
                  fontWeight: 600,
                }}
              >
                {(r.roi_percentage ?? 0).toFixed(1)}%
              </td>
              <td
                style={{
                  padding: '12px',
                  color: '#64748b',
                  fontSize: 12,
                }}
              >
                {r.period_label}
              </td>
              <td style={{ padding: '12px' }}>
                <button
                  onClick={() => onSelectTraining(r.training_id)}
                  style={{
                    backgroundColor: '#1d4ed8',
                    color: '#fff',
                    border: 'none',
                    borderRadius: 6,
                    padding: '4px 10px',
                    cursor: 'pointer',
                    fontSize: 12,
                  }}
                >
                  View
                </button>
              </td>
            </tr>
          ))}
          {rankings.length === 0 && (
            <tr>
              <td
                colSpan={5}
                style={{
                  padding: 24,
                  textAlign: 'center',
                  color: '#64748b',
                }}
              >
                No training data available yet.
              </td>
            </tr>
          )}
        </tbody>
      </table>
    </div>
  );
}
