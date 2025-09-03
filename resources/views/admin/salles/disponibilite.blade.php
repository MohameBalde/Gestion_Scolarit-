@extends('layouts.admin')

@section('title', 'Vérifier la disponibilité : ' . $salle->nom)

@section('content')
    <div class="container-fluid">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.salles.index') }}">Salles</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.salles.show', $salle) }}">{{ $salle->nom }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">Vérifier la disponibilité</li>
            </ol>
        </nav>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">Vérifier la disponibilité de la salle : {{ $salle->nom }}</h1>
            <a href="{{ route('admin.salles.show', $salle) }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Retour à la salle
            </a>
        </div>

        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Vérifier la disponibilité</h6>
            </div>
            <div class="card-body">
                <form id="checkAvailabilityForm" method="GET" action="{{ route('admin.salles.disponibilite', $salle) }}">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="date">Date <span class="text-danger">*</span></label>
                                <input type="date" name="date" id="date" 
                                       class="form-control @error('date') is-invalid @enderror" 
                                       value="{{ request('date', now()->format('Y-m-d')) }}" 
                                       required>
                                @error('date')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="heure_debut">Heure de début <span class="text-danger">*</span></label>
                                <input type="time" name="heure_debut" id="heure_debut" 
                                       class="form-control @error('heure_debut') is-invalid @enderror" 
                                       value="{{ request('heure_debut', '08:00') }}" 
                                       required>
                                @error('heure_debut')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="heure_fin">Heure de fin <span class="text-danger">*</span></label>
                                <input type="time" name="heure_fin" id="heure_fin" 
                                       class="form-control @error('heure_fin') is-invalid @enderror" 
                                       value="{{ request('heure_fin', '09:30') }}" 
                                       required>
                                @error('heure_fin')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i> Vérifier
                            </button>
                        </div>
                    </div>
                </form>

                @if(request()->has('date'))
                    <hr>
                    
                    @if($isAvailable)
                        <div class="alert alert-success">
                            <h5><i class="fas fa-check-circle"></i> La salle est disponible</h5>
                            <p class="mb-0">
                                La salle <strong>{{ $salle->nom }}</strong> est disponible le 
                                <strong>{{ \Carbon\Carbon::parse(request('date'))->translatedFormat('l d F Y') }}</strong> 
                                de <strong>{{ request('heure_debut') }}</strong> à <strong>{{ request('heure_fin') }}</strong>.
                            </p>
                            
                            <div class="mt-3">
                                <a href="{{ route('admin.emplois-du-temps.create', [
                                    'salle_id' => $salle->id,
                                    'date' => request('date'),
                                    'heure_debut' => request('heure_debut'),
                                    'heure_fin' => request('heure_fin')
                                ]) }}" class="btn btn-success">
                                    <i class="fas fa-plus"></i> Planifier un cours
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-danger">
                            <h5><i class="fas fa-times-circle"></i> La salle n'est pas disponible</h5>
                            <p class="mb-2">
                                La salle <strong>{{ $salle->nom }}</strong> n'est pas disponible le 
                                <strong>{{ \Carbon\Carbon::parse(request('date'))->translatedFormat('l d F Y') }}</strong> 
                                de <strong>{{ request('heure_debut') }}</strong> à <strong>{{ request('heure_fin') }}</strong> 
                                en raison des réservations suivantes :
                            </p>
                            
                            <ul class="mb-0">
                                @foreach($conflictingEvents as $event)
                                    <li>
                                        <strong>{{ $event->titre }}</strong> : 
                                        {{ $event->heure_debut->format('H:i') }} - {{ $event->heure_fin->format('H:i') }}
                                        @if($event->classe)
                                            ({{ $event->classe->nom }})
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    
                    <div class="mt-4">
                        <h5>Emploi du temps de la salle pour le {{ \Carbon\Carbon::parse(request('date'))->translatedFormat('l d F Y') }}</h5>
                        
                        @if($salle->emploisDuTemps->where('date', request('date'))->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Heure</th>
                                            <th>Matière</th>
                                            <th>Enseignant</th>
                                            <th>Classe</th>
                                            <th>Statut</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($salle->emploisDuTemps->where('date', request('date'))->sortBy('heure_debut') as $emploi)
                                            @php
                                                $isConflicting = $conflictingEvents->contains('id', $emploi->id);
                                                $isInTimeRange = 
                                                    (request('heure_debut') >= $emploi->heure_debut->format('H:i') && 
                                                     request('heure_debut') < $emploi->heure_fin->format('H:i')) ||
                                                    (request('heure_fin') > $emploi->heure_debut->format('H:i') && 
                                                     request('heure_fin') <= $emploi->heure_fin->format('H:i')) ||
                                                    (request('heure_debut') <= $emploi->heure_debut->format('H:i') && 
                                                     request('heure_fin') >= $emploi->heure_fin->format('H:i'));
                                            @endphp
                                            
                                            <tr class="{{ $isConflicting ? 'table-danger' : '' }}">
                                                <td>
                                                    {{ $emploi->heure_debut->format('H:i') }} - {{ $emploi->heure_fin->format('H:i') }}
                                                </td>
                                                <td>{{ $emploi->matiere->nom ?? 'N/A' }}</td>
                                                <td>{{ $emploi->enseignant->user->nom ?? 'N/A' }} {{ $emploi->enseignant->user->prenom ?? '' }}</td>
                                                <td>{{ $emploi->classe->nom ?? 'N/A' }}</td>
                                                <td>
                                                    @if($isConflicting && $isInTimeRange)
                                                        <span class="badge badge-danger">Conflit d'horaire</span>
                                                    @else
                                                        <span class="badge badge-success">Planifié</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-info">
                                Aucun cours n'est prévu dans cette salle pour la date sélectionnée.
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
        
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Calendrier des réservations</h6>
            </div>
            <div class="card-body">
                <div id="calendar"></div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.css" rel="stylesheet">
    <style>
        .fc-event {
            cursor: pointer;
        }
        .fc-event-time {
            font-weight: bold;
        }
        .fc-day-today {
            background-color: #f8f9fc !important;
        }
        .fc-toolbar-title {
            font-size: 1.4em;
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
                initialView: 'dayGridMonth',
                locale: 'fr',
                firstDay: 1, // Lundi
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                events: {!! json_encode($emploisDuTempsCalendar) !!},
                eventClick: function(info) {
                    // Rediriger vers la vue détaillée de l'emploi du temps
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
                    day: 'Jour'
                },
                allDayText: 'Toute la journée',
                noEventsText: 'Aucun cours prévu pour cette période',
                nowIndicator: true,
                navLinks: true,
                dayMaxEvents: 3,
                height: 'auto'
            });
            calendar.render();
            
            // Mettre à jour le formulaire lors d'un clic sur une date du calendrier
            calendar.on('dateClick', function(info) {
                document.getElementById('date').value = info.dateStr;
                document.getElementById('checkAvailabilityForm').submit();
            });
            
            // Validation du formulaire
            document.getElementById('checkAvailabilityForm').addEventListener('submit', function(e) {
                const date = document.getElementById('date').value;
                const heureDebut = document.getElementById('heure_debut').value;
                const heureFin = document.getElementById('heure_fin').value;
                
                if (new Date(heureFin) <= new Date(heureDebut)) {
                    e.preventDefault();
                    alert('L\'heure de fin doit être postérieure à l\'heure de début.');
                    return false;
                }
                
                return true;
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
