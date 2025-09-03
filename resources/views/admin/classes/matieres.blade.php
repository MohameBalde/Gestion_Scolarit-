@extends('layouts.admin')

@section('title', 'Matières de la Classe : ' . $classe->nom)

@section('content')
    <div class="container-fluid">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.classes.index') }}">Classes</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.classes.show', $classe) }}">{{ $classe->nom }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">Matières</li>
            </ol>
        </nav>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">Matières de la Classe : {{ $classe->nom }}</h1>
            <div>
                <a href="{{ route('admin.classes.show', $classe) }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour à la classe
                </a>
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addSubjectModal">
                    <i class="fas fa-plus"></i> Ajouter une matière
                </button>
            </div>
        </div>

        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">Liste des Matières ({{ $classe->matieres->count() }})</h6>
                <div class="input-group" style="width: 300px;">
                    <input type="text" id="searchInput" class="form-control" placeholder="Rechercher une matière...">
                    <div class="input-group-append">
                        <button class="btn btn-outline-secondary" type="button" id="searchButton">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

                @if($classe->matieres->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="subjectsTable" width="100%" cellspacing="0">
                            <thead class="thead-dark">
                                <tr>
                                    <th>#</th>
                                    <th>Code</th>
                                    <th>Matière</th>
                                    <th>Coefficient</th>
                                    <th>Enseignant</th>
                                    <th>Volume Horaire</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($classe->matieres as $matiere)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $matiere->code ?? 'N/A' }}</td>
                                        <td>{{ $matiere->nom }}</td>
                                        <td class="text-center">{{ $matiere->pivot->coefficient ?? 1 }}</td>
                                        <td>
                                            @if($matiere->pivot->enseignant_id)
                                                <a href="{{ route('admin.enseignants.show', $matiere->pivot->enseignant_id) }}">
                                                    {{ $matiere->pivot->enseignant->user->nom }} {{ $matiere->pivot->enseignant->user->prenom }}
                                                </a>
                                            @else
                                                <span class="text-muted">Non attribué</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            {{ $matiere->volume_horaire ?? 'N/A' }} h
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button type="button" 
                                                        class="btn btn-sm btn-warning edit-subject" 
                                                        data-toggle="modal" 
                                                        data-target="#editSubjectModal"
                                                        data-matiere-id="{{ $matiere->id }}"
                                                        data-matiere-nom="{{ $matiere->nom }}"
                                                        data-coefficient="{{ $matiere->pivot->coefficient ?? 1 }}"
                                                        data-enseignant-id="{{ $matiere->pivot->enseignant_id }}">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" 
                                                        class="btn btn-sm btn-danger remove-subject" 
                                                        data-matiere-id="{{ $matiere->id }}"
                                                        data-matiere-nom="{{ $matiere->nom }}">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="alert alert-info">
                        Aucune matière n'est associée à cette classe pour le moment.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Modal d'ajout de matière -->
    <div class="modal fade" id="addSubjectModal" tabindex="-1" role="dialog" aria-labelledby="addSubjectModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form action="{{ route('admin.classes.matieres.attacher', $classe) }}" method="POST" id="addSubjectForm">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="addSubjectModalLabel">Ajouter une matière à la classe</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="matiere_id">Matière <span class="text-danger">*</span></label>
                            <select name="matiere_id" id="matiere_id" class="form-control select2" required>
                                <option value="">Sélectionnez une matière</option>
                                @foreach($availableMatieres as $matiere)
                                    <option value="{{ $matiere->id }}">
                                        {{ $matiere->nom }} ({{ $matiere->code ?? 'Sans code' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="enseignant_id">Enseignant</label>
                            <select name="enseignant_id" id="enseignant_id" class="form-control select2">
                                <option value="">Sélectionnez un enseignant</option>
                                @foreach($enseignants as $enseignant)
                                    <option value="{{ $enseignant->id }}">
                                        {{ $enseignant->user->nom }} {{ $enseignant->user->prenom }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="coefficient">Coefficient <span class="text-danger">*</span></label>
                            <input type="number" name="coefficient" id="coefficient" 
                                   class="form-control" value="1" min="0.5" step="0.5" required>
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

    <!-- Modal de modification de matière -->
    <div class="modal fade" id="editSubjectModal" tabindex="-1" role="dialog" aria-labelledby="editSubjectModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="editSubjectForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title" id="editSubjectModalLabel">Modifier la matière</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="edit_matiere_nom">Matière</label>
                            <input type="text" id="edit_matiere_nom" class="form-control" disabled>
                        </div>
                        <div class="form-group">
                            <label for="edit_enseignant_id">Enseignant</label>
                            <select name="enseignant_id" id="edit_enseignant_id" class="form-control select2">
                                <option value="">Sélectionnez un enseignant</option>
                                @foreach($enseignants as $enseignant)
                                    <option value="{{ $enseignant->id }}">
                                        {{ $enseignant->user->nom }} {{ $enseignant->user->prenom }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="edit_coefficient">Coefficient <span class="text-danger">*</span></label>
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
    <div class="modal fade" id="removeSubjectModal" tabindex="-1" role="dialog" aria-labelledby="removeSubjectModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="removeSubjectModalLabel">Confirmer la suppression</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    Êtes-vous sûr de vouloir retirer <span id="subjectName"></span> de cette classe ?
                    <form id="removeSubjectForm" method="POST" style="display: none;">
                        @csrf
                        @method('DELETE')
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-danger" id="confirmRemove">Retirer</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
    <style>
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 38px;
        }
        .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice {
            margin-top: 5px;
        }
    </style>
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            // Initialisation de Select2
            $('.select2').select2({
                theme: 'bootstrap-5',
                placeholder: 'Sélectionnez une option',
                allowClear: true,
                width: '100%'
            });

            // Gestion de la recherche en temps réel
            $('#searchInput').on('keyup', function() {
                const value = $(this).val().toLowerCase();
                $("#subjectsTable tbody tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });

            // Gestion du clic sur le bouton de recherche
            $('#searchButton').on('click', function() {
                $('#searchInput').trigger('keyup');
            });

            // Gestion du clic sur le bouton de modification d'une matière
            $('.edit-subject').on('click', function() {
                const matiereId = $(this).data('matiere-id');
                const matiereNom = $(this).data('matiere-nom');
                const coefficient = $(this).data('coefficient');
                const enseignantId = $(this).data('enseignant-id');
                
                $('#edit_matiere_nom').val(matiereNom);
                $('#edit_coefficient').val(coefficient);
                $('#edit_enseignant_id').val(enseignantId).trigger('change');
                
                // Mise à jour de l'action du formulaire
                const url = '{{ route("admin.classes.matieres.detacher", ["classe" => $classe->id, "matiere" => "__MATIERE_ID__"]) }}';
                $('#editSubjectForm').attr('action', url.replace('__MATIERE_ID__', matiereId));
            });

            // Gestion du clic sur le bouton de retrait d'une matière
            $('.remove-subject').on('click', function() {
                const matiereId = $(this).data('matiere-id');
                const matiereNom = $(this).data('matiere-nom');
                
                $('#subjectName').text(matiereNom);
                
                // Mise à jour de l'action du formulaire
                const url = '{{ route("admin.classes.matieres.detacher", ["classe" => $classe->id, "matiere" => "__MATIERE_ID__"]) }}';
                $('#removeSubjectForm').attr('action', url.replace('__MATIERE_ID__', matiereId));
                
                $('#removeSubjectModal').modal('show');
            });

            // Confirmation de la suppression
            $('#confirmRemove').on('click', function() {
                $('#removeSubjectForm').submit();
            });

            // Tri du tableau
            $('#subjectsTable').DataTable({
                responsive: true,
                paging: false,
                searching: false,
                info: false,
                order: [[2, 'asc']], // Tri par nom de matière
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/French.json'
                },
                columnDefs: [
                    { orderable: false, targets: [0, 6] },
                    { className: 'text-center', targets: [0, 3, 5, 6] }
                ]
            });
        });
    </script>
@endpush
