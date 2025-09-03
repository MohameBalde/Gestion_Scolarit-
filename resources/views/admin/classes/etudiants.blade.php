@extends('layouts.admin')

@section('title', 'Étudiants de la Classe : ' . $classe->nom)

@section('content')
    <div class="container-fluid">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.classes.index') }}">Classes</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.classes.show', $classe) }}">{{ $classe->nom }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">Étudiants</li>
            </ol>
        </nav>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">Étudiants de la Classe : {{ $classe->nom }}</h1>
            <div>
                <a href="{{ route('admin.classes.show', $classe) }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour à la classe
                </a>
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addStudentsModal">
                    <i class="fas fa-user-plus"></i> Ajouter des étudiants
                </button>
            </div>
        </div>

        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">Liste des Étudiants ({{ $etudiants->total() }})</h6>
                <div>
                    <div class="input-group">
                        <input type="text" id="searchInput" class="form-control" placeholder="Rechercher un étudiant...">
                        <div class="input-group-append">
                            <button class="btn btn-outline-secondary" type="button" id="searchButton">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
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

                @if($etudiants->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="studentsTable" width="100%" cellspacing="0">
                            <thead class="thead-dark">
                                <tr>
                                    <th>#</th>
                                    <th>Photo</th>
                                    <th>Matricule</th>
                                    <th>Nom</th>
                                    <th>Prénom</th>
                                    <th>Email</th>
                                    <th>Téléphone</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($etudiants as $etudiant)
                                    <tr>
                                        <td>{{ $loop->iteration + (($etudiants->currentPage() - 1) * $etudiants->perPage()) }}</td>
                                        <td class="text-center">
                                            <img src="{{ $etudiant->user->photo_url ?? asset('images/default-avatar.png') }}" 
                                                 alt="Photo de {{ $etudiant->user->prenom }} {{ $etudiant->user->nom }}"
                                                 class="img-thumbnail" 
                                                 style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                                        </td>
                                        <td>{{ $etudiant->matricule ?? 'N/A' }}</td>
                                        <td>{{ $etudiant->user->nom }}</td>
                                        <td>{{ $etudiant->user->prenom }}</td>
                                        <td>{{ $etudiant->user->email }}</td>
                                        <td>{{ $etudiant->telephone ?? 'Non renseigné' }}</td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('admin.etudiants.show', $etudiant) }}" 
                                                   class="btn btn-sm btn-info" 
                                                   title="Voir le profil">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <button type="button" 
                                                        class="btn btn-sm btn-danger remove-student" 
                                                        data-student-id="{{ $etudiant->id }}"
                                                        data-student-name="{{ $etudiant->user->prenom }} {{ $etudiant->user->nom }}"
                                                        title="Retirer de la classe">
                                                    <i class="fas fa-user-minus"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $etudiants->links() }}
                    </div>
                @else
                    <div class="alert alert-info">
                        Aucun étudiant n'est inscrit dans cette classe pour le moment.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Modal d'ajout d'étudiants -->
    <div class="modal fade" id="addStudentsModal" tabindex="-1" role="dialog" aria-labelledby="addStudentsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form action="{{ route('admin.classes.add-students', $classe) }}" method="POST" id="addStudentsForm">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="addStudentsModalLabel">Ajouter des étudiants à la classe</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="students">Sélectionnez les étudiants à ajouter :</label>
                            <select name="students[]" id="students" class="form-control select2" multiple="multiple" style="width: 100%;">
                                @foreach($availableStudents as $student)
                                    <option value="{{ $student->id }}">
                                        {{ $student->user->nom }} {{ $student->user->prenom }} ({{ $student->matricule ?? 'Sans matricule' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Ajouter les étudiants</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de confirmation de suppression -->
    <div class="modal fade" id="removeStudentModal" tabindex="-1" role="dialog" aria-labelledby="removeStudentModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="removeStudentModalLabel">Confirmer la suppression</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    Êtes-vous sûr de vouloir retirer <span id="studentName"></span> de cette classe ?
                    <form id="removeStudentForm" method="POST" style="display: none;">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="etudiant_id" id="etudiantId">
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
            // Initialisation de Select2 pour la sélection multiple des étudiants
            $('.select2').select2({
                theme: 'bootstrap-5',
                placeholder: 'Recherchez des étudiants...',
                allowClear: true,
                width: '100%'
            });

            // Gestion de la recherche en temps réel
            $('#searchInput').on('keyup', function() {
                const value = $(this).val().toLowerCase();
                $("#studentsTable tbody tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });

            // Gestion du clic sur le bouton de recherche
            $('#searchButton').on('click', function() {
                $('#searchInput').trigger('keyup');
            });

            // Gestion du clic sur le bouton de retrait d'un étudiant
            $('.remove-student').on('click', function() {
                const studentId = $(this).data('student-id');
                const studentName = $(this).data('student-name');
                
                $('#etudiantId').val(studentId);
                $('#studentName').text(studentName);
                $('#removeStudentForm').attr('action', '{{ route("admin.classes.remove-student", $classe) }}');
                $('#removeStudentModal').modal('show');
            });

            // Confirmation de la suppression
            $('#confirmRemove').on('click', function() {
                $('#removeStudentForm').submit();
            });

            // Gestion de la soumission du formulaire d'ajout d'étudiants
            $('#addStudentsForm').on('submit', function(e) {
                const selectedStudents = $('#students').val();
                if (!selectedStudents || selectedStudents.length === 0) {
                    e.preventDefault();
                    alert('Veuillez sélectionner au moins un étudiant à ajouter.');
                }
            });

            // Tri du tableau
            $('#studentsTable').DataTable({
                responsive: true,
                paging: false,
                searching: false,
                info: false,
                order: [[3, 'asc'], [4, 'asc']], // Tri par nom puis prénom
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/French.json'
                },
                columnDefs: [
                    { orderable: false, targets: [0, 1, 7] },
                    { className: 'text-center', targets: [0, 1, 7] }
                ]
            });
        });
    </script>
@endpush
