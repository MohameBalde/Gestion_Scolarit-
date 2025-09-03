@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <!-- En-tête -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Tableau de bord Employé</h1>
        <div class="d-flex">
            <a href="{{ route('employe.export.statistiques') }}" class="btn btn-sm btn-primary shadow-sm mr-2">
                <i class="fas fa-download fa-sm text-white-50"></i> Exporter les statistiques
            </a>
        </div>
    </div>

    <!-- Cartes d'information -->
    <div class="row">
        <!-- Carte Étudiants -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Étudiants</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($total_etudiants) }}</div>
                            <div class="text-xs text-muted mt-1">{{ $etudiants_actifs }} actifs</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-graduate fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Carte Enseignants -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Enseignants</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($total_enseignants) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chalkboard-teacher fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Carte Matières -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Matières</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($total_matieres) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-book fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Carte Taux de présence -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Taux de présence (30j)</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $taux_presence }}%</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-percentage fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Graphique des présences -->
        <div class="col-xl-6 col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Statistiques des présences (30 derniers jours)</h6>
                </div>
                <div class="card-body">
                    <div class="chart-pie pt-4">
                        <canvas id="presencePieChart"></canvas>
                    </div>
                    <div class="mt-4 text-center small">
                        <span class="mr-3">
                            <i class="fas fa-circle text-success"></i> Présent
                        </span>
                        <span class="mr-3">
                            <i class="fas fa-circle text-danger"></i> Absent non justifié
                        </span>
                        <span class="mr-3">
                            <i class="fas fa-circle text-info"></i> Absent justifié
                        </span>
                        <span class="mr-3">
                            <i class="fas fa-circle text-warning"></i> Retard
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dernières inscriptions -->
        <div class="col-xl-6 col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Dernières inscriptions</h6>
                    <a href="{{ route('employe.etudiants.index') }}" class="btn btn-sm btn-primary">Voir tout</a>
                </div>
                <div class="card-body">
                    @if($dernieres_inscriptions->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-bordered" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>Étudiant</th>
                                        <th>Classe</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($dernieres_inscriptions as $inscription)
                                        <tr>
                                            <td>{{ $inscription->etudiant->user->nom_complet ?? 'N/A' }}</td>
                                            <td>{{ $inscription->classe->nom ?? 'N/A' }}</td>
                                            <td>{{ $inscription->created_at->format('d/m/Y') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-center text-muted">Aucune inscription récente</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Dernières présences -->
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Dernières présences</h6>
                    <a href="{{ route('employe.presences.index') }}" class="btn btn-sm btn-primary">Voir tout</a>
                </div>
                <div class="card-body">
                    @if($presences_recentes->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-bordered" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>Étudiant</th>
                                        <th>Matière</th>
                                        <th>Enseignant</th>
                                        <th>Statut</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($presences_recentes as $presence)
                                        <tr>
                                            <td>{{ $presence->etudiant->user->nom_complet ?? 'N/A' }}</td>
                                            <td>{{ $presence->seance->matiere->nom ?? 'N/A' }}</td>
                                            <td>{{ $presence->seance->enseignant->user->nom_complet ?? 'N/A' }}</td>
                                            <td>
                                                @if($presence->statut == 'present')
                                                    <span class="badge badge-success">Présent</span>
                                                @elseif($presence->statut == 'absent')
                                                    @if($presence->est_justifie)
                                                        <span class="badge badge-info">Absent justifié</span>
                                                    @else
                                                        <span class="badge badge-danger">Absent non justifié</span>
                                                    @endif
                                                @elseif($presence->statut == 'retard')
                                                    <span class="badge badge-warning">En retard</span>
                                                @endif
                                            </td>
                                            <td>{{ $presence->created_at->format('d/m/Y H:i') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-center text-muted">Aucune présence récente</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Graphique des présences
var ctx = document.getElementById('presencePieChart').getContext('2d');
var presencePieChart = new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Présent', 'Absent non justifié', 'Absent justifié', 'Retard'],
        datasets: [{
            data: [
                {{ $statsPresences['present'] ?? 0 }}, 
                {{ $statsPresences['absent_non_justifie'] ?? 0 }}, 
                {{ $statsPresences['absent_justifie'] ?? 0 }}, 
                {{ $statsPresences['retard'] ?? 0 }}
            ],
            backgroundColor: ['#1cc88a', '#e74a3b', '#36b9cc', '#f6c23e'],
            hoverBackgroundColor: ['#17a673', '#be2617', '#2c9faf', '#dda20a'],
            hoverBorderColor: 'rgba(234, 236, 244, 1)',
        }],
    },
    options: {
        maintainAspectRatio: false,
        tooltips: {
            backgroundColor: 'rgb(255,255,255)',
            bodyFontColor: '#858796',
            borderColor: '#dddfeb',
            borderWidth: 1,
            xPadding: 15,
            yPadding: 15,
            displayColors: false,
            caretPadding: 10,
            callbacks: {
                label: function(tooltipItem, data) {
                    var label = data.labels[tooltipItem.index] || '';
                    if (label) {
                        label += ': ';
                    }
                    var value = data.datasets[0].data[tooltipItem.index];
                    var total = data.datasets[0].data.reduce((a, b) => a + b, 0);
                    var percentage = Math.round((value / total) * 100);
                    return label + percentage + '% (' + value + ')';
                }
            }
        },
        legend: {
            display: false
        },
        cutout: '70%',
    },
});
</script>
@endpush

@endsection
