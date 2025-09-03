@extends('layouts.admin')

@section('title', 'Détails de la Salle : ' . $salle->nom)

@section('content')
    <div class="container-fluid">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.salles.index') }}">Salles</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $salle->nom }}</li>
            </ol>
        </nav>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">Détails de la Salle : {{ $salle->nom }}</h1>
            <div>
                <a href="{{ route('admin.salles.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour à la liste
                </a>
                <a href="{{ route('admin.salles.edit', $salle) }}" class="btn btn-warning">
                    <i class="fas fa-edit"></i> Modifier
                </a>
                <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#deleteSalleModal">
                    <i class="fas fa-trash"></i> Supprimer
                </button>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Informations Générales</h6>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <i class="fas fa-door-open fa-4x text-primary mb-3"></i>
                            <h4>{{ $salle->nom }}</h4>
                            @if($salle->est_disponible)
                                <span class="badge badge-success">Disponible</span>
                            @else
                                <span class="badge badge-danger">Non disponible</span>
                            @endif
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="font-weight-bold">Bâtiment</h6>
                            <p>{{ $salle->batiment ?? 'Non spécifié' }}</p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="font-weight-bold">Étage</h6>
                            <p>{{ $salle->etage ?? 'RDC' }}</p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="font-weight-bold">Capacité</h6>
                            <p>{{ $salle->capacite ?? 'Non spécifiée' }} places</p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="font-weight-bold">Type de salle</h6>
                            @if($salle->type === 'cours')
                                <span class="badge badge-primary">Salle de cours</span>
                            @elseif($salle->type === 'tp')
                                <span class="badge badge-info">Salle de TP</span>
                            @elseif($salle->type === 'amphi')
                                <span class="badge badge-warning">Amphithéâtre</span>
                            @else
                                <span class="badge badge-secondary">Autre</span>
                            @endif
                        </div>
                        
                        @if($salle->equipements)
                        <div class="mb-3">
                            <h6 class="font-weight-bold">Équipements</h6>
                            <ul class="list-group">
                                @foreach(explode(',', $salle->equipements) as $equipement)
                                    <li class="list-group-item">
                                        <i class="fas fa-check-circle text-success mr-2"></i> {{ trim($equipement) }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                        
                        @if($salle->description)
                        <div class="mb-3">
                            <h6 class="font-weight-bold">Description</h6>
                            <p class="text-muted">{{ $salle->description }}</p>
                        </div>
                        @endif
                    </div>
                </div>
                
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Statistiques</h6>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Occupation cette semaine</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $occupationThisWeek }}%</div>
                            <div class="progress mt-2" style="height: 10px;">
                                <div class="progress-bar bg-primary" role="progressbar" 
                                     style="width: {{ $occupationThisWeek }}%" 
                                     aria-valuenow="{{ $occupationThisWeek }}" 
                                     aria-valuemin="0" 
                                     aria-valuemax="100"></div>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="text-center">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Cours aujourd'hui</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $coursToday->count() }}</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">Emploi du temps</h6>
                        <div>
                            <a href="{{ route('admin.emplois-du-temps.create', ['salle_id' => $salle->id]) }}" class="btn btn-sm btn-success">
                                <i class="fas fa-plus"></i> Ajouter un cours
                            </a>
                            <a href="{{ route('admin.salles.disponibilite', $salle) }}" class="btn btn-sm btn-info">
                                <i class="fas fa-calendar-check"></i> Vérifier la disponibilité
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        @if($coursToday->isNotEmpty())
                            <h5 class="mb-3">Cours aujourd'hui ({{ now()->format('d/m/Y') }})</h5>
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Heure</th>
                                            <th>Matière</th>
                                            <th>Enseignant</th>
                                            <th>Classe</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($coursToday as $emploi)
                                            <tr>
                                                <td>
                                                    {{ $emploi->heure_debut->format('H:i') }} - {{ $emploi->heure_fin->format('H:i') }}
                                                </td>
                                                <td>{{ $emploi->matiere->nom }}</td>
                                                <td>{{ $emploi->enseignant->user->nom }} {{ $emploi->enseignant->user->prenom }}</td>
                                                <td>{{ $emploi->classe->nom }}</td>
                                                <td>
                                                    <a href="{{ route('admin.emplois-du-temps.show', $emploi) }}" 
                                                       class="btn btn-sm btn-info" 
                                                       title="Voir les détails">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <hr>
                        @endif
                        
                        <div id="calendar"></div>
                    </div>
                </div>
                
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Historique des activités</h6>
                    </div>
                    <div class="card-body">
                        @if($activities->isNotEmpty())
                            <div class="timeline">
                                @foreach($activities as $activity)
                                    <div class="timeline-item">
                                        <div class="timeline-marker">
                                            @if($activity->event === 'created')
                                                <i class="fas fa-plus-circle text-success"></i>
                                            @elseif($activity->event === 'updated')
                                                <i class="fas fa-edit text-primary"></i>
                                            @elseif($activity->event === 'deleted')
                                                <i class="fas fa-trash-alt text-danger"></i>
                                            @else
                                                <i class="fas fa-info-circle text-info"></i>
                                            @endif
                                        </div>
                                        <div class="timeline-content">
                                            <div class="d-flex justify-content-between">
                                                <h6 class="mb-1">
                                                    {{ $activity->description }}
                                                </h6>
                                                <small class="text-muted">
                                                    {{ $activity->created_at->diffForHumans() }}
                                                </small>
                                            </div>
                                            <p class="text-muted mb-0">
                                                Par {{ $activity->causer->name ?? 'Système' }}
                                            </p>
                                            @if(!empty($activity->properties['attributes']))
                                                <div class="mt-2">
                                                    @foreach($activity->properties['attributes'] as $key => $value)
                                                        @if(!in_array($key, ['updated_at', 'created_at', 'deleted_at']))
                                                            <small class="d-block">
                                                                <strong>{{ ucfirst(str_replace('_', ' ', $key)) }}:</strong> 
                                                                {{ is_array($value) ? json_encode($value) : $value }}
                                                            </small>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            
                            <div class="mt-3">
                                {{ $activities->links() }}
                            </div>
                        @else
                            <div class="alert alert-info mb-0">
                                Aucune activité récente pour cette salle.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal de confirmation de suppression -->
    <div class="modal fade" id="deleteSalleModal" tabindex="-1" role="dialog" aria-labelledby="deleteSalleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteSalleModalLabel">Confirmer la suppression</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    Êtes-vous sûr de vouloir supprimer la salle <strong>{{ $salle->nom }}</strong> ? Cette action est irréversible.
                    <form id="deleteSalleForm" action="{{ route('admin.salles.destroy', $salle) }}" method="POST" style="display: none;">
                        @csrf
                        @method('DELETE')
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-danger" id="confirmDelete">Supprimer</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.css" rel="stylesheet">
    <style>
        .timeline {
            position: relative;
            padding-left: 1.5rem;
        }
        .timeline-item {
            position: relative;
            padding-bottom: 1.5rem;
            padding-left: 2rem;
            border-left: 1px solid #e3e6f0;
        }
        .timeline-marker {
            position: absolute;
            left: -0.5rem;
            top: 0;
            width: 1rem;
            height: 1rem;
            border-radius: 50%;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .timeline-content {
            position: relative;
            padding: 0.5rem 1rem;
            background: #f8f9fc;
            border-radius: 0.35rem;
        }
        .timeline-item:last-child {
            border-left: 1px solid transparent;
        }
        .fc-event {
            cursor: pointer;
        }
    </style>
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/locales/fr.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialisation du calendrier
            var calendarEl = document.getElementById('calendar');
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'timeGridWeek',
                locale: 'fr',
                firstDay: 1, // Lundi
                slotMinTime: '08:00:00',
                slotMaxTime: '20:00:00',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                events: {!! json_encode($emploisDuTemps) !!},
                eventClick: function(info) {
                    window.location.href = info.event.url;
                },
                eventTimeFormat: { // Format d'affichage de l'heure
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false,
                    meridiem: false
                },
                buttonText: {
                    today: 'Aujourd\'hui',
                    month: 'Mois',
                    week: 'Semaine',
                    day: 'Jour',
                    list: 'Liste'
                },
                allDayText: 'Toute la journée',
                noEventsText: 'Aucun cours prévu pour cette période',
                nowIndicator: true,
                navLinks: true,
                dayMaxEvents: 3,
                height: 'auto'
            });
            calendar.render();
            
            // Gestion de la suppression
            document.getElementById('confirmDelete').addEventListener('click', function() {
                document.getElementById('deleteSalleForm').submit();
            });
            
            // Ajustement de la hauteur du calendrier
            function adjustCalendarHeight() {
                var windowHeight = window.innerHeight;
                var calendarTop = calendarEl.getBoundingClientRect().top;
                var calendarHeight = windowHeight - calendarTop - 30;
                calendar.setOption('height', calendarHeight);
            }
            
            window.addEventListener('resize', adjustCalendarHeight);
            adjustCalendarHeight();
        });
    </script>
@endpush
