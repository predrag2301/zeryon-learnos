import React from 'react';

interface Props {
  trainingId: string;
}

export default function CohortView({ trainingId }: Props) {
  return (
    <div style={{ color: '#94a3b8', padding: 24 }}>
      Cohort Analysis for training {trainingId}
    </div>
  );
}
