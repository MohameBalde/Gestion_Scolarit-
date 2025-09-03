@extends('layouts.app')

@section('title', 'Mes Notes')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .note-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-left: 4px solid #4e73df;
        }
        .note-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.3rem 0.75rem rgba(0, 0, 0, 0.1);
        }
        .note-examen { border-left-color: #e74a3b; }
        .note-devoir { border-left-color: #36b9cc; }
        .note-projet { border-left-color: #1cc88a; }
        .note-oral { border-left-color: #f6c23e; }
        .note-other { border-left-color: #858796; }
        .progress {
            height: 0.5rem;
            border-radius: 0.35rem;
        }
        .progress-bar {
            background-color: #4e73df;
        }
        .subject-avatar {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            color: white;
            font-weight: bold;
            font-size: 1.1rem;
        }
    </style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- En-tête -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Mes Notes</h1>
        <div class="d-flex">
            <button class="btn btn-sm btn-outline-primary mr-2" id="btnPrint">
                <i class="fas fa-print fa-sm"></i> Imprimer
            </button>
            <button class="btn btn-sm btn-primary" id="btnExport">
                <i class="fas fa-download fa-sm"></i> Exporter
            </button>
        </div>
    </div>

    <!-- Filtres -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Filtres</h6>
        </div>
        <div class="card-body">
            <form id="filtersForm">
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="matiere">Matière</label>
                        <select class="form-control select2" id="matiere" name="matiere">
                            <option value="">Toutes les matières</option>
                            @foreach($matieres as $matiere)
                                <option value="{{ $matiere->id }}" {{ request('matiere') == $matiere->id ? 'selected' : '' }}>
                                    {{ $matiere->nom }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="type">Type d'évaluation</label>
                        <select class="form-control select2" id="type" name="type">
                            <option value="">Tous les types</option>
                            <option value="examen" {{ request('type') == 'examen' ? 'selected' : '' }}>Examen</option>
                            <option value="devoir" {{ request('type') == 'devoir' ? 'selected' : '' }}>Devoir</option>
                            <option value="projet" {{ request('type') == 'projet' ? 'selected' : '' }}>Projet</option>
                            <option value="oral" {{ request('type') == 'oral' ? 'selected' : '' }}>Oral</option>
                            <option value="autre" {{ request('type') == 'autre' ? 'selected' : '' }}>Autre</option>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="periode">Période</label>
                        <select class="form-control select2" id="periode" name="periode">
                            <option value="">Toutes les périodes</option>
                            <option value="trimestre1" {{ request('periode') == 'trimestre1' ? 'selected' : '' }}>1er Trimestre</option>
                            <option value="trimestre2" {{ request('periode') == 'trimestre2' ? 'selected' : '' }}>2ème Trimestre</option>
                            <option value="trimestre3" {{ request('periode') == 'trimestre3' ? 'selected' : '' }}>3ème Trimestre</option>
                            <option value="semestre1" {{ request('periode') == 'semestre1' ? 'selected' : '' }}>1er Semestre</option>
                            <option value="semestre2" {{ request('periode') == 'semestre2' ? 'selected' : '' }}>2ème Semestre</option>
                            <option value="annuel" {{ request('periode') == 'annuel' ? 'selected' : '' }}>Annuel</option>
                        </select>
                    </div>
                    <div class="form-group col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter"></i> Filtrer
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Statistiques -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Moyenne Générale</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($moyenneGenerale, 2) }}/20</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chart-line fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Meilleure Note</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $meilleureNote ? $meilleureNote->valeur . '/20' : 'N/A' }}</div>
                            <div class="text-xs text-muted">{{ $meilleureNote ? $meilleureNote->matiere->nom : '' }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-trophy fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Moyenne de la Classe</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($moyenneClasse, 2) }}/20</div>
                            <div class="progress mt-2" style="height: 5px;">
                                <div class="progress-bar bg-info" role="progressbar" style="width: {{ ($moyenneClasse / 20) * 100 }}%" 
                                    aria-valuenow="{{ $moyenneClasse }}" aria-valuemin="0" aria-valuemax="20"></div>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Rang</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $rang ?? 'N/A' }}<small class="text-muted">/{{ $effectif ?? '?' }}</small></div>
                            <div class="text-xs text-muted">dans la classe</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-sort-numeric-down fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Liste des notes -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Détail des notes</h6>
            <div class="dropdown no-arrow">
                <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <i class="fas fa-ellipsis-v fa-sm fa-fw text-gray-400"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in" aria-labelledby="dropdownMenuLink">
                    <div class="dropdown-header">Options d'affichage :</div>
                    <a class="dropdown-item" href="#" id="showAllNotes">Toutes les notes</a>
                    <a class="dropdown-item" href="#" id="showLastMonthNotes">30 derniers jours</a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="#" id="showOnlyBelowAverage">En dessous de la moyenne</a>
                </div>
            </div>
        </div>
        <div class="card-body">
            @if($notes->isEmpty())
                <div class="text-center py-5">
                    <i class="far fa-star fa-4x text-gray-300 mb-3"></i>
                    <h5 class="text-gray-500">Aucune note disponible</h5>
                    <p class="text-muted">Vos notes apparaîtront ici dès qu'elles seront saisies par vos enseignants.</p>
                </div>
            @else
                @foreach($notes as $note)
                    <div class="card mb-3 note-card note-{{ $note->type }}">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-1 text-center">
                                    <div class="subject-avatar" style="background-color: {{ $note->matiere->couleur ?? '#4e73df' }}">
                                        {{ substr($note->matiere->nom, 0, 1) }}
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <h6 class="mb-1">{{ $note->matiere->nom }}</h6>
                                    <p class="mb-0 text-muted small">{{ ucfirst($note->type) }} - {{ $note->titre }}</p>
                                    <span class="badge badge-info">{{ $note->date_evaluation->format('d/m/Y') }}</span>
                                    @if($note->coefficient > 1)
                                        <span class="badge badge-secondary">Coef. {{ $note->coefficient }}</span>
                                    @endif
                                </div>
                                <div class="col-md-3">
                                    <div class="d-flex align-items-center">
                                        <div class="progress w-100 mr-2" style="height: 10px;">
                                            <div class="progress-bar {{ $note->valeur >= 10 ? 'bg-success' : 'bg-danger' }}" 
                                                 role="progressbar" 
                                                 style="width: {{ ($note->valeur / 20) * 100 }}%" 
                                                 aria-valuenow="{{ $note->valeur }}" 
                                                 aria-valuemin="0" 
                                                 aria-valuemax="20">
                                            </div>
                                        </div>
                                        <span class="font-weight-bold {{ $note->valeur >= 10 ? 'text-success' : 'text-danger' }}">
                                            {{ number_format($note->valeur, 2) }}
                                        </span>
                                        <small class="text-muted ml-1">/20</small>
                                    </div>
                                    <div class="small text-muted mt-1">
                                        Moy. classe: {{ number_format($note->moyenne_classe ?? 0, 2) }}/20
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    @if($note->commentaire)
                                        <p class="mb-0 small text-muted">
                                            <i class="far fa-comment-dots mr-1"></i> {{ Str::limit($note->commentaire, 60) }}
                                        </p>
                                    @else
                                        <p class="mb-0 small text-muted font-italic">Aucun commentaire</p>
                                    @endif
                                </div>
                                <div class="col-md-1 text-right">
                                    <button class="btn btn-sm btn-link text-primary" data-toggle="modal" data-target="#noteModal{{ $note->id }}">
                                        <i class="fas fa-search-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Détail de la note -->
                    <div class="modal fade" id="noteModal{{ $note->id }}" tabindex="-1" role="dialog" aria-labelledby="noteModalLabel{{ $note->id }}" aria-hidden="true">
                        <div class="modal-dialog" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="noteModalLabel{{ $note->id }}">Détail de la note</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    <div class="text-center mb-4">
                                        <div class="subject-avatar d-inline-flex mb-3" style="background-color: {{ $note->matiere->couleur ?? '#4e73df' }}; width: 60px; height: 60px; font-size: 1.5rem;">
                                            {{ substr($note->matiere->nom, 0, 1) }}
                                        </div>
                                        <h4>{{ $note->matiere->nom }}</h4>
                                        <h2 class="font-weight-bold {{ $note->valeur >= 10 ? 'text-success' : 'text-danger' }}">
                                            {{ number_format($note->valeur, 2) }}/20
                                        </h2>
                                        <p class="mb-1"><strong>{{ ucfirst($note->type) }}:</strong> {{ $note->titre }}</p>
                                        <p class="text-muted">Évalué le {{ $note->date_evaluation->format('d/m/Y') }}</p>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <div class="card border-left-primary h-100">
                                                <div class="card-body">
                                                    <h6 class="text-uppercase font-weight-bold text-primary mb-1">Ma note</h6>
                                                    <div class="h3 mb-0 font-weight-bold">{{ number_format($note->valeur, 2) }}/20</div>
                                                    <div class="small text-muted">
                                                        {{ $note->valeur >= 10 ? 'Au-dessus' : 'En dessous' }} de la moyenne
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="card border-left-info h-100">
                                                <div class="card-body">
                                                    <h6 class="text-uppercase font-weight-bold text-info mb-1">Moyenne de la classe</h6>
                                                    <div class="h3 mb-0 font-weight-bold">{{ number_format($note->moyenne_classe ?? 0, 2) }}/20</div>
                                                    <div class="small text-muted">
                                                        @if($note->moyenne_classe)
                                                            @php
                                                                $ecart = $note->valeur - $note->moyenne_classe;
                                                                $classeEcart = $ecart > 0 ? 'text-success' : ($ecart < 0 ? 'text-danger' : 'text-muted');
                                                                $iconeEcart = $ecart > 0 ? 'arrow-up' : ($ecart < 0 ? 'arrow-down' : 'equals');
                                                            @endphp
                                                            <i class="fas fa-{{ $iconeEcart }} {{ $classeEcart }}"></i>
                                                            <span class="{{ $classeEcart }}">
                                                                {{ number_format(abs($ecart), 2) }} point{{ abs($ecart) > 1 ? 's' : '' }} {{ $ecart > 0 ? 'au-dessus' : ($ecart < 0 ? 'en dessous' : 'égale') }} de la moyenne
                                                            </span>
                                                        @else
                                                            Non disponible
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <h6 class="font-weight-bold">Détails</h6>
                                        <table class="table table-sm">
                                            <tr>
                                                <th class="border-0" style="width: 40%;">Type d'évaluation</th>
                                                <td class="border-0">{{ ucfirst($note->type) }}</td>
                                            </tr>
                                            <tr>
                                                <th>Date d'évaluation</th>
                                                <td>{{ $note->date_evaluation->format('d/m/Y') }}</td>
                                            </tr>
                                            <tr>
                                                <th>Coefficient</th>
                                                <td>{{ $note->coefficient }}</td>
                                            </tr>
                                            <tr>
                                                <th>Note maximale</th>
                                                <td>20/20</td>
                                            </tr>
                                            <tr>
                                                <th>Note minimale</th>
                                                <td>0/20</td>
                                            </tr>
                                        </table>
                                    </div>

                                    @if($note->commentaire)
                                        <div class="mb-3">
                                            <h6 class="font-weight-bold">Commentaire</h6>
                                            <div class="card bg-light">
                                                <div class="card-body">
                                                    {{ $note->commentaire }}
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    @if($note->fichier_joint)
                                        <div class="mb-3">
                                            <h6 class="font-weight-bold">Fichier joint</h6>
                                            <a href="{{ Storage::url($note->fichier_joint) }}" class="btn btn-sm btn-outline-primary" target="_blank">
                                                <i class="fas fa-download mr-1"></i> Télécharger
                                            </a>
                                        </div>
                                    @endif
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

                <!-- Pagination -->
                @if($notes->hasPages())
                    <div class="mt-4">
                        {{ $notes->appends(request()->query())->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>

    <!-- Graphique d'évolution -->
    @if(!$notes->isEmpty())
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Évolution des notes</h6>
                <div class="dropdown no-arrow">
                    <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fas fa-ellipsis-v fa-sm fa-fw text-gray-400"></i>
                    </a>
                    <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in" aria-labelledby="dropdownMenuLink">
                        <div class="dropdown-header">Options du graphique :</div>
                        <a class="dropdown-item" href="#" id="showAllData">Toutes les données</a>
                        <a class="dropdown-item" href="#" id="showLastYearData">12 derniers mois</a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="#" id="exportChart">Exporter en image</a>
                    </div>
                </div>
            </div>
            <div class="card-body
                <div class="chart-area">
                    <canvas id="evolutionChart"></canvas>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        $(document).ready(function() {
            // Initialisation de Select2
            $('.select2').select2({
                theme: 'bootstrap-5',
                placeholder: 'Sélectionner une option',
                allowClear: true,
                width: '100%'
            });
            
            // Gestion des filtres
            $('#filtersForm').on('submit', function(e) {
                e.preventDefault();
                // Implémenter la logique de filtrage
                console.log('Filtrage des notes...');
            });
            
            // Initialisation du graphique d'évolution si nécessaire
            @if(!$notes->isEmpty())
                var ctx = document.getElementById('evolutionChart').getContext('2d');
                var evolutionChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: {!! json_encode($notes->pluck('date_evaluation_formatted')) !!},
                        datasets: [{
                            label: 'Mes notes',
                            data: {!! json_encode($notes->pluck('valeur')) !!},
                            borderColor: '#4e73df',
                            backgroundColor: 'rgba(78, 115, 223, 0.05)',
                            borderWidth: 2,
                            pointRadius: 4,
                            pointBackgroundColor: '#4e73df',
                            pointBorderColor: '#fff',
                            pointHoverRadius: 5,
                            pointHoverBackgroundColor: '#4e73df',
                            pointHitRadius: 10,
                            pointBorderWidth: 2,
                            fill: true,
                            tension: 0.3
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
                                beginAtZero: true,
                                max: 20,
                                ticks: {
                                    maxTicksLimit: 5,
                                    padding: 10,
                                    callback: function(value, index, values) {
                                        return value + '/20';
                                    }
                                },
                                grid: {
                                    color: 'rgb(234, 236, 244)',
                                    zeroLineColor: 'rgb(234, 236, 244)',
                                    drawBorder: false,
                                    borderDash: [2],
                                    zeroLineBorderDash: [2]
                                }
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
                
                // Gestion des boutons d'export
                $('#btnPrint').on('click', function() {
                    window.print();
                });
                
                $('#btnExport').on('click', function() {
                    // Implémenter l'export des notes
                    console.log('Export des notes...');
                });
                
                // Gestion des filtres avancés
                $('#showAllNotes').on('click', function(e) {
                    e.preventDefault();
                    // Afficher toutes les notes
                    console.log('Afficher toutes les notes');
                });
                
                $('#showLastMonthNotes').on('click', function(e) {
                    e.preventDefault();
                    // Afficher les 30 derniers jours
                    console.log('Afficher les 30 derniers jours');
                });
                
                $('#showOnlyBelowAverage').on('click', function(e) {
                    e.preventDefault();
                    // Afficher uniquement les notes en dessous de la moyenne
                    console.log('Afficher uniquement les notes en dessous de la moyenne');
                });
            @endif
        });
    </script>
@endpush
