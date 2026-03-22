const config = window.ZERYON_CONFIG;

async function request<T>(path: string, options: RequestInit = {}): Promise<T> {
  const res = await fetch(`${config.apiBase}/${path}`, {
    headers: {
      'Content-Type': 'application/json',
      'X-WP-Nonce': config.nonce,
      ...((options.headers as Record<string, string>) ?? {}),
    },
    ...options,
  });

  if (!res.ok) {
    const err = await res
      .json()
      .catch(() => ({ message: 'Unknown error' }));
    throw new Error(err.message ?? `HTTP ${res.status}`);
  }

  const json = await res.json();
  return json.data as T;
}

export const zeryonApi = {
  getDashboardOverview: () => request<any>('dashboard/overview'),
  getTrainings: (params?: Record<string, string>) =>
    request<any>(`training?${new URLSearchParams(params ?? {})}`),
  getTrainingRoi: (id: string) => request<any>(`training/${id}/roi`),
  getKpiTrends: (id: string) => request<any>(`training/${id}/kpi-trends`),
  getCohort: (id: string) => request<any>(`training/${id}/cohort`),
  getCorrelation: (id: string) =>
    request<any>(`training/${id}/correlation`),
  getRecommendations: (id: string) =>
    request<any>(`training/${id}/recommendations`),
  getRanking: (params?: Record<string, string>) =>
    request<any>(`ranking?${new URLSearchParams(params ?? {})}`),
  getKpis: () => request<any>('kpi'),
  createKpi: (data: any) =>
    request<any>('kpi', {
      method: 'POST',
      body: JSON.stringify(data),
    }),
  updateKpi: (id: string, data: any) =>
    request<any>(`kpi/${id}`, {
      method: 'PUT',
      body: JSON.stringify(data),
    }),
  getCostModel: () => request<any>('config/cost-model'),
  updateCostModel: (data: any) =>
    request<any>('config/cost-model', {
      method: 'PUT',
      body: JSON.stringify(data),
    }),
  triggerRoi: (trainingId: string) =>
    request<any>(`jobs/trigger-roi/${trainingId}`, {
      method: 'POST',
    }),
  getAuditLog: (page = 1) =>
    request<any>(`audit-log?page=${page}`),
  getIngestionStatus: () => request<any>('ingestion/status'),
};
