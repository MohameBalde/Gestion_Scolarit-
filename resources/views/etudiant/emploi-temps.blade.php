@extends('layouts.app')

@section('title', 'Mon Emploi du Temps')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet" />
    <style>
        .fc-event {
            cursor: pointer;
        }
        .fc-event:hover {
            opacity: 0.9;
        }
        .fc-toolbar-title {
            font-size: 1.4em;
        }
        .fc-col-header-cell-cushion {
            color: #4e73df;
            font-weight: bold;
        }
        .fc-daygrid-day-number {
            color: #5a5c69;
        }
        .fc-event-title {
            font-weight: 500;
        }
        .fc-event-time {
            font-weight: 400;
        }
    </style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- En-tête -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Mon Emploi du Temps</h1>
        <div class="d-flex">
            <div class="btn-group mr-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnToday">Aujourd'hui</button>
            </div>
            <div class="btn-group">
                <a href="{{ route('etudiant.emploi-temps.export') }}" class="btn btn-sm btn-primary">
                    <i class="fas fa-download fa-sm"></i> Exporter
                </a>
                <button type="button" class="btn btn-sm btn-outline-primary" id="btnPrint">
                    <i class="fas fa-print fa-sm"></i> Imprimer
                </button>
            </div>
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
                        <label for="semaine">Semaine</label>
                        <input type="week" class="form-control" id="semaine" name="semaine" 
                               value="{{ now()->format('Y-\WW') }}">
                    </div>
                    <div class="form-group col-md-4">
                        <label for="matiere">Matière</label>
                        <select class="form-control select2" id="matiere" name="matiere">
                            <option value="">Toutes les matières</option>
                            @foreach($matieres as $matiere)
                                <option value="{{ $matiere->id }}">{{ $matiere->nom }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="enseignant">Enseignant</label>
                        <select class="form-control select2" id="enseignant" name="enseignant">
                            <option value="">Tous les enseignants</option>
                            @foreach($enseignants as $enseignant)
                                <option value="{{ $enseignant->id }}">
                                    {{ $enseignant->user->prenom }} {{ $enseignant->user->nom }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="text-right">
                    <button type="button" class="btn btn-secondary" id="resetFilters">
                        <i class="fas fa-undo fa-sm"></i> Réinitialiser
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter fa-sm"></i> Filtrer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Calendrier -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <div id="calendar"></div>
        </div>
    </div>

    <!-- Légende -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Légende</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <span class="badge badge-primary p-2 mb-2">Cours normal</span>
                </div>
                <div class="col-md-3">
                    <span class="badge badge-success p-2 mb-2">Évaluation</span>
                </div>
                <div class="col-md-3">
                    <span class="badge badge-warning p-2 mb-2">Rattrapage</span>
                </div>
                <div class="col-md-3">
                    <span class="badge badge-info p-2 mb-2">Autre</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Détails du cours -->
<div class="modal fade" id="coursModal" tabindex="-1" role="dialog" aria-labelledby="coursModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="coursModalLabel">Détails du cours</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="coursModalBody">
                <!-- Contenu dynamique -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fermer</button>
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
    document.addEventListener('DOMContentLoaded', function() {
        // Initialisation de Select2
        $('.select2').select2({
            theme: 'bootstrap-5',
            placeholder: 'Sélectionner une option',
            allowClear: true,
            width: '100%'
        });
        
        // Initialisation du calendrier
        var calendarEl = document.getElementById('calendar');
        var calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'timeGridWeek',
            locale: 'fr',
            firstDay: 1, // Lundi
            slotMinTime: '08:00:00',
            slotMaxTime: '20:00:00',
            slotDuration: '00:30:00',
            slotLabelInterval: '01:00:00',
            slotLabelFormat: {
                hour: '2-digit',
                minute: '2-digit',
                hour12: false,
                meridiem: false
            },
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            buttonText: {
                today: 'Aujourd\'hui',
                month: 'Mois',
                week: 'Semaine',
                day: 'Jour',
                list: 'Liste'
            },
            events: {!! json_encode($cours) !!},
            eventClick: function(info) {
                // Afficher les détails du cours dans une modal
                $('#coursModalLabel').text(info.event.title);
                
                var content = `
                    <div class="mb-3">
                        <h6 class="font-weight-bold">${info.event.extendedProps.matiere}</h6>
                        <p class="mb-1"><i class="fas fa-chalkboard-teacher mr-2"></i> ${info.event.extendedProps.enseignant}</p>
                        <p class="mb-1"><i class="fas fa-door-open mr-2"></i> ${info.event.extendedProps.salle || 'Salle non définie'}</p>
                        <p class="mb-1"><i class="far fa-calendar-alt mr-2"></i> ${info.event.start.toLocaleDateString('fr-FR', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}</p>
                        <p class="mb-1"><i class="far fa-clock mr-2"></i> ${info.event.start.toLocaleTimeString('fr-FR', {hour: '2-digit', minute:'2-digit'})} - ${info.event.end.toLocaleTimeString('fr-FR', {hour: '2-digit', minute:'2-digit'})}</p>
                        ${info.event.extendedProps.description ? `<p class="mt-2">${info.event.extendedProps.description}</p>` : ''}
                    </div>
                `;
                
                $('#coursModalBody').html(content);
                $('#coursModal').modal('show');
                
                info.jsEvent.preventDefault();
            },
            eventContent: function(arg) {
                // Personnalisation du contenu des événements
                var eventEl = document.createElement('div');
                eventEl.className = 'fc-event-main';
                
                var timeEl = document.createElement('div');
                timeEl.className = 'fc-event-time';
                timeEl.textContent = arg.timeText;
                
                var titleEl = document.createElement('div');
                titleEl.className = 'fc-event-title';
                titleEl.textContent = arg.event.title;
                
                eventEl.appendChild(timeEl);
                eventEl.appendChild(titleEl);
                
                return { domNodes: [eventEl] };
            }
        });
        
        calendar.render();
        
        // Gestion des filtres
        $('#filtersForm').on('submit', function(e) {
            e.preventDefault();
            // Implémenter la logique de filtrage
            console.log('Filtrage des cours...');
        });
        
        // Réinitialisation des filtres
        $('#resetFilters').on('click', function() {
            $('#filtersForm')[0].reset();
            $('.select2').val(null).trigger('change');
            // Recharger les données sans filtre
            console.log('Réinitialisation des filtres...');
        });
        
        // Bouton Aujourd'hui
        $('#btnToday').on('click', function() {
            calendar.today();
        });
        
        // Bouton Imprimer
        $('#btnPrint').on('click', function() {
            window.print();
        });
        
        // Gestion du changement de semaine
        $('#semaine').on('change', function() {
            var date = new Date(this.value);
            if (!isNaN(date.getTime())) {
                calendar.gotoDate(date);
            }
        });
    });
</script>
@endpush
