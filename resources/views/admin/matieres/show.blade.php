@extends('layouts.admin')

@section('title', 'Détails de la Matière : ' . $matiere->nom)

@section('content')
    <div class="container-fluid">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.matieres.index') }}">Matières</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $matiere->nom }}</li>
            </ol>
        </nav>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">Détails de la Matière : {{ $matiere->nom }}</h1>
            <div>
                <a href="{{ route('admin.matieres.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour à la liste
                </a>
                <a href="{{ route('admin.matieres.edit', $matiere) }}" class="btn btn-warning">
                    <i class="fas fa-edit"></i> Modifier
                </a>
                <button type="button" class="btn btn-danger" data-toggle="modal" data-target="#deleteMatiereModal">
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
                            <i class="fas fa-book fa-4x text-primary mb-3"></i>
                            <h4>{{ $matiere->nom }}</h4>
                            @if($matiere->type === 'obligatoire')
                                <span class="badge badge-primary">Matière Obligatoire</span>
                            @else
                                <span class="badge badge-info">Matière Optionnelle</span>
                            @endif
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="font-weight-bold">Code</h6>
                            <p>{{ $matiere->code ?? 'Non défini' }}</p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="font-weight-bold">Type</h6>
                            <p>{{ ucfirst($matiere->type) }}</p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="font-weight-bold">Volume Horaire</h6>
                            <p>{{ $matiere->volume_horaire ?? 'Non défini' }} heures</p>
                        </div>
                        
                        <div class="mb-3">
                            <h6 class="font-weight-bold">Statut</h6>
                            @if($matiere->est_actif)
                                <span class="badge badge-success">Active</span>
                            @else
                                <span class="badge badge-danger">Inactive</span>
                            @endif
                        </div>
                        
                        @if($matiere->description)
                            <div class="mb-3">
                                <h6 class="font-weight-bold">Description</h6>
                                <p class="text-muted">{{ $matiere->description }}</p>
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
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Nombre d'enseignants</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $matiere->enseignants->count() }}</div>
                        </div>
                        
                        <div class="text-center mb-3">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Classes associées</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $matiere->classes->count() }}</div>
                        </div>
                        
                        <div class="text-center">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Cours cette semaine</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $coursThisWeek->count() }}</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">Enseignants</h6>
                        <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#addEnseignantModal">
                            <i class="fas fa-plus"></i> Ajouter un enseignant
                        </button>
                    </div>
                    <div class="card-body">
                        @if($matiere->enseignants->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Nom</th>
                                            <th>Email</th>
                                            <th>Téléphone</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($matiere->enseignants as $enseignant)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>
                                                    <a href="{{ route('admin.enseignants.show', $enseignant) }}">
                                                        {{ $enseignant->user->nom }} {{ $enseignant->user->prenom }}
                                                    </a>
                                                </td>
                                                <td>{{ $enseignant->user->email }}</td>
                                                <td>{{ $enseignant->telephone ?? 'Non renseigné' }}</td>
                                                <td class="text-center">
                                                    <form action="{{ route('admin.matieres.remove-enseignant', [$matiere, $enseignant]) }}" 
                                                          method="POST" style="display: inline-block;">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-danger" 
                                                                onclick="return confirm('Êtes-vous sûr de vouloir retirer cet enseignant de cette matière ?')">
                                                            <i class="fas fa-user-minus"></i> Retirer
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-info">
                                Aucun enseignant n'est associé à cette matière pour le moment.
                            </div>
                        @endif
                    </div>
                </div>
                
                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">Classes associées</h6>
                        <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#addClasseModal">
                            <i class="fas fa-plus"></i> Associer une classe
                        </button>
                    </div>
                    <div class="card-body">
                        @if($matiere->classes->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Classe</th>
                                            <th>Niveau</th>
                                            <th>Année Scolaire</th>
                                            <th>Coefficient</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($matiere->classes as $classe)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>
                                                    <a href="{{ route('admin.classes.show', $classe) }}">
                                                        {{ $classe->nom }}
                                                    </a>
                                                </td>
                                                <td>{{ $classe->niveau }}</td>
                                                <td>{{ $classe->pivot->annee_scolaire ?? $classe->annee_scolaire }}</td>
                                                <td class="text-center">{{ $classe->pivot->coefficient ?? 1 }}</td>
                                                <td class="text-center">
                                                    <button type="button" 
                                                            class="btn btn-sm btn-warning edit-coefficient" 
                                                            data-toggle="modal" 
                                                            data-target="#editCoefficientModal"
                                                            data-classe-id="{{ $classe->id }}"
                                                            data-classe-nom="{{ $classe->nom }}"
                                                            data-coefficient="{{ $classe->pivot->coefficient ?? 1 }}">
                                                        <i class="fas fa-edit"></i> Modifier
                                                    </button>
                                                    
                                                    <form action="{{ route('admin.matieres.detach-classe', [$matiere, $classe]) }}" 
                                                          method="POST" style="display: inline-block;">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-danger" 
                                                                onclick="return confirm('Êtes-vous sûr de vouloir retirer cette matière de la classe ?')">
                                                            <i class="fas fa-unlink"></i> Retirer
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-info">
                                Cette matière n'est associée à aucune classe pour le moment.
                            </div>
                        @endif
                    </div>
                </div>
                
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Emploi du temps</h6>
                    </div>
                    <div class="card-body">
                        @if($matiere->emploisDuTemps->isNotEmpty())
                            <div id="calendar"></div>
                            
                            <div class="mt-4">
                                <h6>Prochains cours :</h6>
                                <div class="list-group">
                                    @foreach($matiere->emploisDuTemps->sortBy('date')->take(5) as $emploi)
                                        <a href="{{ route('admin.emplois-du-temps.show', $emploi) }}" class="list-group-item list-group-item-action">
                                            <div class="d-flex w-100 justify-content-between">
                                                <h6 class="mb-1">{{ $emploi->titre ?? 'Cours de ' . $matiere->nom }}</h6>
                                                <small>{{ $emploi->date->format('d/m/Y') }}</small>
                                            </div>
                                            <p class="mb-1">
                                                <i class="far fa-clock"></i> {{ $emploi->heure_debut->format('H:i') }} - {{ $emploi->heure_fin->format('H:i') }}
                                                @if($emploi->salle)
                                                    <span class="ml-3">
                                                        <i class="fas fa-door-open"></i> {{ $emploi->salle->nom }}
                                                    </span>
                                                @endif
                                            </p>
                                            <small>
                                                <i class="fas fa-chalkboard-teacher"></i> {{ $emploi->enseignant->user->nom_complet ?? 'Non attribué' }}
                                                <span class="ml-3">
                                                    <i class="fas fa-users"></i> {{ $emploi->classe->nom ?? 'Aucune classe' }}
                                                </span>
                                            </small>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="alert alert-info">
                                Aucun cours n'a été planifié pour cette matière.
                                <a href="{{ route('admin.emplois-du-temps.create', ['matiere_id' => $matiere->id]) }}" class="alert-link">
                                    Planifier un cours
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal d'ajout d'enseignant -->
    <div class="modal fade" id="addEnseignantModal" tabindex="-1" role="dialog" aria-labelledby="addEnseignantModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form action="{{ route('admin.matieres.add-enseignant', $matiere) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="addEnseignantModalLabel">Ajouter un enseignant</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="enseignant_id">Sélectionner un enseignant</label>
                            <select name="enseignant_id" id="enseignant_id" class="form-control select2" required>
                                <option value="">Choisir un enseignant</option>
                                @foreach($availableEnseignants as $enseignant)
                                    <option value="{{ $enseignant->id }}">
                                        {{ $enseignant->user->nom }} {{ $enseignant->user->prenom }}
                                        @if($enseignant->matieres->isNotEmpty())
                                            ({{ $enseignant->matieres->pluck('nom')->implode(', ') }})
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Ajouter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal d'ajout de classe -->
    <div class="modal fade" id="addClasseModal" tabindex="-1" role="dialog" aria-labelledby="addClasseModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form action="{{ route('admin.matieres.attach-classe', $matiere) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="addClasseModalLabel">Associer une classe</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="classe_id">Sélectionner une classe</label>
                            <select name="classe_id" id="classe_id" class="form-control select2" required>
                                <option value="">Choisir une classe</option>
                                @foreach($availableClasses as $classe)
                                    <option value="{{ $classe->id }}">
                                        {{ $classe->nom }} ({{ $classe->niveau }} - {{ $classe->annee_scolaire }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="coefficient">Coefficient</label>
                            <input type="number" name="coefficient" id="coefficient" 
                                   class="form-control" value="1" min="0.5" step="0.5" required>
                        </div>
                        <div class="form-group">
                            <label for="annee_scolaire">Année Scolaire</label>
                            <select name="annee_scolaire" id="annee_scolaire" class="form-control" required>
                                @php
                                    $currentYear = now()->year;
                                    $nextYear = $currentYear + 1;
                                    $anneeScolaire = "{$currentYear}-{$nextYear}";
                                @endphp
                                <option value="{{ $anneeScolaire }}" selected>{{ $anneeScolaire }}</option>
                                @for($i = 1; $i <= 3; $i++)
                                    @php
                                        $prevYear = $currentYear - $i;
                                        $nextPrevYear = $nextYear - $i;
                                        $anneeScolaire = "{$prevYear}-{$nextPrevYear}";
                                    @endphp
                                    <option value="{{ $anneeScolaire }}">{{ $anneeScolaire }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Associer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal de modification du coefficient -->
    <div class="modal fade" id="editCoefficientModal" tabindex="-1" role="dialog" aria-labelledby="editCoefficientModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="editCoefficientForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title" id="editCoefficientModalLabel">Modifier le coefficient</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_classe_nom">Classe</label>
                            <input type="text" id="edit_classe_nom" class="form-control" disabled>
                        </div>
                        <div class="form-group">
                            <label for="edit_coefficient">Coefficient</label>
                            <input type="number" name="coefficient" id="edit_coefficient" 
                                   class="form-control" min="0.5" step="0.5" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal de confirmation de suppression -->
    <div class="modal fade" id="deleteMatiereModal" tabindex="-1" role="dialog" aria-labelledby="deleteMatiereModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteMatiereModalLabel">Confirmer la suppression</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    Êtes-vous sûr de vouloir supprimer la matière <strong>{{ $matiere->nom }}</strong> ? Cette action est irréversible.
                    <form id="deleteMatiereForm" action="{{ route('admin.matieres.destroy', $matiere) }}" method="POST" style="display: none;">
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
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.css" rel="stylesheet">
    <style>
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 38px;
        }
        .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice {
            margin-top: 5px;
        }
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
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/main.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.10.1/locales/fr.js"></script>
    <script>
        $(document).ready(function() {
            // Initialisation de Select2
            $('.select2').select2({
                theme: 'bootstrap-5',
                placeholder: 'Sélectionnez une option',
                allowClear: true,
                width: '100%'
            });
            
            // Initialisation du calendrier
            var calendarEl = document.getElementById('calendar');
            if (calendarEl) {
                var calendar = new FullCalendar.Calendar(calendarEl, {
                    initialView: 'dayGridMonth',
                    locale: 'fr',
                    firstDay: 1, // Lundi
                    headerToolbar: {
                        left: 'prev,next today',
                        center: 'title',
                        right: 'dayGridMonth,timeGridWeek,timeGridDay'
                    },
                    events: {!! json_encode($emploisDuTemps) !!},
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
            }
            
            // Gestion du clic sur le bouton de modification du coefficient
            $('.edit-coefficient').on('click', function() {
                const classeId = $(this).data('classe-id');
                const classeNom = $(this).data('classe-nom');
                const coefficient = $(this).data('coefficient');
                
                $('#edit_classe_nom').val(classeNom);
                $('#edit_coefficient').val(coefficient);
                
                // Mise à jour de l'action du formulaire
                const url = '{{ route("admin.matieres.update-coefficient", ["matiere" => $matiere->id, "classe" => "__CLASSE_ID__"]) }}';
                $('#editCoefficientForm').attr('action', url.replace('__CLASSE_ID__', classeId));
            });
            
            // Confirmation de la suppression
            $('#confirmDelete').on('click', function() {
                $('#deleteMatiereForm').submit();
            });
        });
    </script>
@endpush
