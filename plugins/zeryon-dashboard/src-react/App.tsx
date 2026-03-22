import React, { useState } from 'react';
import Shell from './components/layout/Shell';
import Sidebar from './components/layout/Sidebar';
import Header from './components/layout/Header';
import OverviewView from './views/OverviewView';
import TrainingDetailView from './views/TrainingDetailView';
import CohortView from './views/CohortView';
import KpiManagementView from './views/KpiManagementView';
import ConfigView from './views/ConfigView';
import RankingView from './views/RankingView';

type View = 'overview' | 'training-detail' | 'cohort' | 'kpi' | 'config' | 'ranking';

export default function App() {
  const [activeView, setActiveView] = useState<View>('overview');
  const [activeTrainingId, setActiveTrainingId] = useState<string | null>(null);

  const navigateTo = (view: View, trainingId?: string) => {
    setActiveView(view);
    if (trainingId) setActiveTrainingId(trainingId);
  };

  const renderView = () => {
    switch (activeView) {
      case 'overview':
        return <OverviewView onSelectTraining={(id) => navigateTo('training-detail', id)} />;
      case 'training-detail':
        return activeTrainingId ? (
          <TrainingDetailView trainingId={activeTrainingId} />
        ) : (
          <OverviewView onSelectTraining={(id) => navigateTo('training-detail', id)} />
        );
      case 'ranking':
        return <RankingView onSelectTraining={(id) => navigateTo('training-detail', id)} />;
      case 'cohort':
        return <CohortView trainingId={activeTrainingId ?? ''} />;
      case 'kpi':
        return <KpiManagementView />;
      case 'config':
        return <ConfigView />;
      default:
        return <OverviewView onSelectTraining={(id) => navigateTo('training-detail', id)} />;
    }
  };

  return (
    <Shell
      sidebar={<Sidebar activeView={activeView} onNavigate={navigateTo} />}
      header={<Header title="ZERYON Analytics" />}
    >
      {renderView()}
    </Shell>
  );
}
