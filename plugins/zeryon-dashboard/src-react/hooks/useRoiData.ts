import { useState, useEffect } from 'react';
import { zeryonApi } from '../api/zeryonApiClient';

export function useRoiData(trainingId: string) {
  const [data, setData] = useState<any>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    if (!trainingId) return;
    setLoading(true);
    setError(null);
    zeryonApi
      .getTrainingRoi(trainingId)
      .then(setData)
      .catch((e) => setError(e.message))
      .finally(() => setLoading(false));
  }, [trainingId]);

  return { data, loading, error };
}
