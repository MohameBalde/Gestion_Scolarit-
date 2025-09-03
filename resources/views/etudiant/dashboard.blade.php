@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <!-- En-tête -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Tableau de bord</h1>
        <div class="d-flex">
            <a href="{{ route('etudiant.notes.export.pdf') }}" class="btn btn-sm btn-primary shadow-sm mr-2">
                <i class="fas fa-download fa-sm text-white-50"></i> Exporter les notes
            </a>
            <a href="{{ route('etudiant.presences.export.pdf') }}" class="btn btn-sm btn-success shadow-sm">
                <i class="fas fa-download fa-sm text-white-50"></i> Exporter les présences
            </a>
        </div>
    </div>

    <!-- Cartes d'information -->
    <div class="row">
        <!-- Carte Classe actuelle -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Classe actuelle</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $classeActuelle->nom ?? 'Non défini' }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-graduation-cap fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Carte Moyenne générale -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Moyenne générale</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($moyenneGenerale, 2) }}/20</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chart-line fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Carte Prochain cours -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Prochain cours</div>
                            @if($prochainCours)
                                <div class="h6 mb-0 font-weight-bold text-gray-800">
                                    {{ $prochainCours->matiere->nom }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ $prochainCours->jour_semaine }}, 
                                    {{ \Carbon\Carbon::parse($prochainCours->heure_debut)->format('H:i') }}
                                </div>
                            @else
                                <div class="h6 mb-0 font-weight-bold text-gray-800">Aucun cours à venir</div>
                            @endif
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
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
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $tauxPresence }}%</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-check fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Dernières notes -->
        <div class="col-xl-6 col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Dernières notes</h6>
                    <a href="{{ route('etudiant.notes.index') }}" class="btn btn-sm btn-primary">Voir tout</a>
                </div>
                <div class="card-body">
                    @if($dernieresNotes->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-bordered" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>Matière</th>
                                        <th>Note</th>
                                        <th>Date</th>
                                        <th>Type</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($dernieresNotes as $note)
                                        <tr>
                                            <td>{{ $note->matiere->nom }}</td>
                                            <td>
                                                <span class="badge {{ $note->valeur >= 10 ? 'badge-success' : 'badge-danger' }}">
                                                    {{ $note->valeur }}/20
                                                </span>
                                            </td>
                                            <td>{{ $note->date_evaluation->format('d/m/Y') }}</td>
                                            <td>{{ $note->type_evaluation }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-center text-muted">Aucune note disponible</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Prochains cours -->
        <div class="col-xl-6 col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Prochains cours</h6>
                    <a href="{{ route('etudiant.emploi-temps.index') }}" class="btn btn-sm btn-primary">Voir l'emploi du temps</a>
                </div>
                <div class="card-body">
                    @if($prochainsCours->count() > 0)
                        <div class="list-group">
                            @foreach($prochainsCours as $cours)
                                <div class="list-group-item list-group-item-action flex-column align-items-start">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1">{{ $cours->matiere->nom }}</h6>
                                        <small>{{ $cours->jour_semaine }}, {{ \Carbon\Carbon::parse($cours->heure_debut)->format('H:i') }} - {{ \Carbon\Carbon::parse($cours->heure_fin)->format('H:i') }}</small>
                                    </div>
                                    <p class="mb-1">
                                        <i class="fas fa-user-tie"></i> {{ $cours->enseignant->user->name }}
                                        <span class="ml-3"><i class="fas fa-door-open"></i> {{ $cours->salle->nom ?? 'Salle non définie' }}</span>
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-center text-muted">Aucun cours à venir cette semaine</p>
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
                    <a href="{{ route('etudiant.presences.index') }}" class="btn btn-sm btn-primary">Voir tout</a>
                </div>
                <div class="card-body">
                    @if($dernieresPresences->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-bordered" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Matière</th>
                                        <th>Statut</th>
                                        <th>Enseignant</th>
                                        <th>Commentaire</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($dernieresPresences as $presence)
                                        <tr>
                                            <td>{{ $presence->seance->date_seance->format('d/m/Y') }}</td>
                                            <td>{{ $presence->seance->matiere->nom }}</td>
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
                                            <td>{{ $presence->seance->enseignant->user->name }}</td>
                                            <td>{{ $presence->commentaire ?? 'Aucun commentaire' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-center text-muted">Aucune présence enregistrée</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Graphiques -->
    <div class="row">
        <!-- Évolution des notes -->
        <div class="col-xl-6 col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Évolution des notes</h6>
                </div>
                <div class="card-body">
                    <div class="chart-area">
                        <canvas id="evolutionNotesChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Répartition des présences -->
        <div class="col-xl-6 col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Statut des présences (30 derniers jours)</h6>
                </div>
                <div class="card-body">
                    <div class="chart-pie pt-4 pb-2">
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
    </div>
</div>

@push('scripts')
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Évolution des notes
var ctx = document.getElementById('evolutionNotesChart').getContext('2d');
var evolutionNotesChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: {!! json_encode($evolutionNotes['labels']) !!},
        datasets: [{
            label: 'Moyenne par évaluation',
            data: {!! json_encode($evolutionNotes['data']) !!},
            backgroundColor: 'rgba(78, 115, 223, 0.05)',
            borderColor: 'rgba(78, 115, 223, 1)',
            pointRadius: 3,
            pointBackgroundColor: 'rgba(78, 115, 223, 1)',
            pointBorderColor: 'rgba(78, 115, 223, 1)',
            pointHoverRadius: 3,
            pointHoverBackgroundColor: 'rgba(78, 115, 223, 1)',
            pointHoverBorderColor: 'rgba(78, 115, 223, 1)',
            pointHitRadius: 10,
            pointBorderWidth: 2,
            tension: 0.3,
            fill: true
        }]
    },
    options: {
        maintainAspectRatio: false,
        layout: {
            padding: {
                left: 10,
                right: 25,
                top: 25,
                bottom: 0
            }
        },
        scales: {
            x: {
                grid: {
                    display: false,
                    drawBorder: false
                },
                ticks: {
                    maxTicksLimit: 7
                }
            },
            y: {
                ticks: {
                    maxTicksLimit: 5,
                    padding: 10,
                    callback: function(value) {
                        return value + '/20';
                    }
                },
                grid: {
                    color: 'rgb(234, 236, 244)',
                    zeroLineColor: 'rgb(234, 236, 244)',
                    drawBorder: false,
                    borderDash: [2],
                    zeroLineBorderDash: [2]
                },
                min: 0,
                max: 20
            }
        },
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                backgroundColor: 'rgb(255,255,255)',
                bodyColor: '#858796',
                titleMarginBottom: 10,
                titleFontSize: 14,
                titleFontColor: '#6e707e',
                titleFontStyle: 'bold',
                borderColor: '#dddfeb',
                borderWidth: 1,
                xPadding: 15,
                yPadding: 15,
                displayColors: false,
                intersect: false,
                mode: 'index',
                caretPadding: 10,
                callbacks: {
                    label: function(context) {
                        var label = context.dataset.label || '';
                        if (label) {
                            label += ': ';
                        }
                        if (context.parsed.y !== null) {
                            label += context.parsed.y + '/20';
                        }
                        return label;
                    }
                }
            }
        }
    }
});

// Répartition des présences
var ctx2 = document.getElementById('presencePieChart').getContext('2d');
var presencePieChart = new Chart(ctx2, {
    type: 'doughnut',
    data: {
        labels: ['Présent', 'Absent non justifié', 'Absent justifié', 'Retard'],
        datasets: [{
            data: [
                {{ $statsPresences['present'] }}, 
                {{ $statsPresences['absent_non_justifie'] }}, 
                {{ $statsPresences['absent_justifie'] }}, 
                {{ $statsPresences['retard'] }}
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
        },
        legend: {
            display: false
        },
        cutout: '80%',
    },
});
</script>
@endpush

@endsection
