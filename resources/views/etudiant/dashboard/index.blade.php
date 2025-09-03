@extends('layouts.app')

@section('title', 'Tableau de Bord Étudiant')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .card-dashboard {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
        }
        .card-dashboard:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        .stat-card {
            border-left: 4px solid #4e73df;
        }
        .stat-card.primary {
            border-left-color: #4e73df;
        }
        .stat-card.success {
            border-left-color: #1cc88a;
        }
        .stat-card.warning {
            border-left-color: #f6c23e;
        }
        .stat-card.danger {
            border-left-color: #e74a3b;
        }
        .progress-sm {
            height: 0.5rem;
        }
        .course-card {
            transition: all 0.3s ease;
        }
        .course-card:hover {
            background-color: #f8f9fc;
        }
        .presence-present {
            background-color: #d4edda !important;
        }
        .presence-absent {
            background-color: #f8d7da !important;
        }
        .presence-retard {
            background-color: #fff3cd !important;
        }
    </style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- En-tête -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Tableau de Bord</h1>
        <div class="d-flex
        </div>
    </div>

    <!-- Cartes de statistiques -->
    <div class="row mb-4">
        <!-- Classe actuelle -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2 stat-card primary">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Classe actuelle</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $data['classe_actuelle']->nom ?? 'Non défini' }}
                            </div>
                            <div class="text-muted small">
                                {{ $data['classe_actuelle']->niveau ?? '' }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-graduation-cap fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Moyenne générale -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2 stat-card success">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Moyenne Générale</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ number_format($data['moyenne_generale'], 2) }}/20
                            </div>
                            <div class="mt-2">
                                <div class="progress progress-sm">
                                    <div class="progress-bar bg-success" role="progressbar" 
                                         style="width: {{ ($data['moyenne_generale'] / 20) * 100 }}%" 
                                         aria-valuenow="{{ $data['moyenne_generale'] }}" 
                                         aria-valuemin="0" 
                                         aria-valuemax="20">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chart-line fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Prochains cours -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2 stat-card warning">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Prochain cours</div>
                            @if(count($data['prochains_cours']) > 0)
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    {{ $data['prochains_cours'][0]->matiere }}
                                </div>
                                <div class="text-muted small">
                                    {{ \Carbon\Carbon::parse($data['prochains_cours'][0]->jour)->format('d/m/Y') }}
                                    à {{ $data['prochains_cours'][0]->debut }}
                                </div>
                            @else
                                <div class="h5 mb-0 font-weight-bold text-gray-800">Aucun cours prévu</div>
                            @endif
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dernière présence -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2 stat-card info">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Dernière présence</div>
                            @if(count($data['presences_recentes']) > 0)
                                @php
                                    $lastPresence = $data['presences_recentes'][0];
                                    $statusClass = [
                                        'present' => 'text-success',
                                        'absent' => 'text-danger',
                                        'retard' => 'text-warning',
                                    ][$lastPresence->statut] ?? 'text-secondary';
                                    
                                    $statusText = [
                                        'present' => 'Présent(e)',
                                        'absent' => 'Absent(e)',
                                        'retard' => 'En retard',
                                    ][$lastPresence->statut] ?? 'Inconnu';
                                @endphp
                                <div class="h5 mb-0 font-weight-bold {{ $statusClass }}">
                                    {{ $statusText }}
                                </div>
                                <div class="text-muted small">
                                    {{ $lastPresence->matiere }} - 
                                    {{ \Carbon\Carbon::parse($lastPresence->date_seance)->format('d/m/Y') }}
                                </div>
                            @else
                                <div class="h5 mb-0 font-weight-bold text-gray-800">Aucune présence enregistrée</div>
                            @endif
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
        <!-- Prochains cours -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow mb-4 card-dashboard">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-calendar-alt mr-2"></i>Prochains cours
                    </h6>
                    <a href="{{ route('etudiant.emploi-du-temps') }}" class="btn btn-sm btn-primary">Voir tout</a>
                </div>
                <div class="card-body">
                    @if(count($data['prochains_cours']) > 0)
                        <div class="list-group list-group-flush">
                            @foreach($data['prochains_cours'] as $cours)
                                <div class="list-group-item px-0 py-3 course-card">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1 font-weight-bold">{{ $cours->matiere }}</h6>
                                        <small class="text-muted">
                                            {{ \Carbon\Carbon::parse($cours->jour)->format('d/m/Y') }}
                                        </small>
                                    </div>
                                    <div class="d-flex w-100 justify-content-between">
                                        <div>
                                            <i class="far fa-clock text-muted mr-1"></i>
                                            <small class="text-muted">
                                                {{ $cours->debut }} - {{ $cours->fin }}
                                            </small>
                                            <span class="mx-2">•</span>
                                            <i class="fas fa-door-open text-muted mr-1"></i>
                                            <small class="text-muted">{{ $cours->salle ?? 'Salle non définie' }}</small>
                                        </div>
                                        <div>
                                            <span class="badge badge-info">{{ $cours->classe }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="far fa-calendar-plus fa-3x text-gray-300 mb-3"></i>
                            <p class="text-muted">Aucun cours prévu pour le moment</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Dernières notes -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow mb-4 card-dashboard">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-star-half-alt mr-2"></i>Dernières notes
                    </h6>
                    <a href="{{ route('etudiant.notes') }}" class="btn btn-sm btn-primary">Toutes les notes</a>
                </div>
                <div class="card-body">
                    @if(count($data['dernieres_notes']) > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Matière</th>
                                        <th>Note</th>
                                        <th>Date</th>
                                        <th>Type</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($data['dernieres_notes'] as $note)
                                        <tr>
                                            <td>{{ $note->matiere }}</td>
                                            <td>
                                                <span class="badge {{ $note->valeur >= 10 ? 'badge-success' : 'badge-danger' }}">
                                                    {{ $note->valeur }}/20
                                                </span>
                                            </td>
                                            <td>{{ \Carbon\Carbon::parse($note->date_evaluation)->format('d/m/Y') }}</td>
                                            <td>
                                                <span class="badge badge-info">{{ ucfirst($note->type) }}</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="far fa-star fa-3x text-gray-300 mb-3"></i>
                            <p class="text-muted">Aucune note enregistrée</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Calendrier des cours -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow mb-4 card-dashboard">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="far fa-calendar-alt mr-2"></i>Calendrier des cours
                    </h6>
                </div>
                <div class="card-body">
                    <div id="calendar"></div>
                </div>
            </div>
        </div>

        <!-- Dernières présences -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow mb-4 card-dashboard">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-user-check mr-2"></i>Dernières présences
                    </h6>
                    <a href="{{ route('etudiant.presences') }}" class="btn btn-sm btn-primary">Toutes les présences</a>
                </div>
                <div class="card-body">
                    @if(count($data['presences_recentes']) > 0)
                        <div class="list-group list-group-flush">
                            @foreach($data['presences_recentes'] as $presence)
                                @php
                                    $statusClass = [
                                        'present' => 'text-success',
                                        'absent' => 'text-danger',
                                        'retard' => 'text-warning',
                                    ][$presence->statut] ?? '';
                                    
                                    $statusIcon = [
                                        'present' => 'fa-check-circle',
                                        'absent' => 'fa-times-circle',
                                        'retard' => 'fa-clock',
                                    ][$presence->statut] ?? 'fa-question-circle';
                                    
                                    $statusText = [
                                        'present' => 'Présent(e)',
                                        'absent' => 'Absent(e)',
                                        'retard' => 'En retard',
                                    ][$presence->statut] ?? 'Inconnu';
                                @endphp
                                <div class="list-group-item px-0 py-2 presence-{{ $presence->statut }}">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1">{{ $presence->matiere }}</h6>
                                        <span class="badge {{ $statusClass }}">
                                            <i class="fas {{ $statusIcon }} mr-1"></i> {{ $statusText }}
                                        </span>
                                    </div>
                                    <div class="d-flex w-100 justify-content-between">
                                        <small class="text-muted">
                                            {{ \Carbon\Carbon::parse($presence->date_seance)->format('d/m/Y') }}
                                        </small>
                                        <small class="text-muted">
                                            {{ $presence->heure_debut }} - {{ $presence->heure_fin }}
                                        </small>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="far fa-user-times fa-3x text-gray-300 mb-3"></i>
                            <p class="text-muted">Aucune présence enregistrée</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/fr.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Initialisation du calendrier
            var calendarEl = document.getElementById('calendar');
            if (calendarEl) {
                var calendar = new FullCalendar.Calendar(calendarEl, {
                    locale: 'fr',
                    initialView: 'dayGridMonth',
                    headerToolbar: {
                        left: 'prev,next today',
                        center: 'title',
                        right: 'dayGridMonth,timeGridWeek,timeGridDay'
                    },
                    events: [
                        @foreach($data['prochains_cours'] as $cours)
                        {
                            title: '{{ $cours->matiere }} - {{ $cours->classe }}',
                            start: '{{ $cours->jour }}T{{ $cours->debut }}',
                            end: '{{ $cours->jour }}T{{ $cours->fin }}',
                            extendedProps: {
                                salle: '{{ $cours->salle }}',
                                description: 'Cours de {{ $cours->matiere }} avec {{ $cours->enseignant_nom }} {{ $cours->enseignant_prenom }}'
                            },
                            className: 'bg-primary text-white'
                        },
                        @endforeach
                        @foreach($data['dernieres_notes'] as $note)
                        {
                            title: 'Note: {{ $note->valeur }}/20 - {{ $note->matiere }}',
                            start: '{{ $note->date_evaluation }}',
                            allDay: true,
                            extendedProps: {
                                type: 'note',
                                description: '{{ $note->commentaire }}'
                            },
                            className: 'bg-success text-white'
                        },
                        @endforeach
                    ],
                    eventClick: function(info) {
                        // Afficher les détails de l'événement
                        var description = info.event.extendedProps.description || 'Aucune description disponible';
                        
                        if (info.event.extendedProps.salle) {
                            description += '\nSalle: ' + info.event.extendedProps.salle;
                        }
                        
                        if (info.event.extendedProps.type === 'note') {
                            description += '\nType: ' + info.event.title.split(' - ')[0];
                            if (info.event.extendedProps.description) {
                                description += '\n\n' + info.event.extendedProps.description;
                            }
                        }
                        
                        Swal.fire({
                            title: info.event.title,
                            text: description,
                            icon: 'info',
                            confirmButtonText: 'Fermer'
                        });
                        
                        info.jsEvent.preventDefault();
                    }
                });
                
                calendar.render();
            }
            
            // Initialisation de Select2 pour les filtres
            $('.select2').select2({
                theme: 'bootstrap-5',
                placeholder: 'Sélectionner une option',
                allowClear: true,
                width: '100%'
            });
            
            // Gestion du rafraîchissement des données
            function refreshDashboard() {
                // Implémentez ici la logique de rafraîchissement des données
                // par exemple, rechargement AJAX des données du tableau de bord
                console.log('Rafraîchissement des données du tableau de bord...');
            }
            
            // Rafraîchissement automatique toutes les 5 minutes
            setInterval(refreshDashboard, 5 * 60 * 1000);
        });
    </script>
@endpush
