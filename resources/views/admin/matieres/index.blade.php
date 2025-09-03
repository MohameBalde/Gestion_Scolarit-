@extends('layouts.admin')

@section('title', 'Gestion des Matières')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">Gestion des Matières</h1>
            <a href="{{ route('admin.matieres.create') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> Ajouter une matière
            </a>
        </div>

        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">Liste des Matières ({{ $matieres->total() }})</h6>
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

                @if($matieres->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="matieresTable" width="100%" cellspacing="0">
                            <thead class="thead-dark">
                                <tr>
                                    <th>#</th>
                                    <th>Code</th>
                                    <th>Matière</th>
                                    <th>Type</th>
                                    <th>Volume Horaire</th>
                                    <th>Enseignant(s)</th>
                                    <th>Classes</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($matieres as $matiere)
                                    <tr>
                                        <td>{{ $loop->iteration + (($matieres->currentPage() - 1) * $matieres->perPage()) }}</td>
                                        <td>{{ $matiere->code ?? 'N/A' }}</td>
                                        <td>
                                            <a href="{{ route('admin.matieres.show', $matiere) }}">
                                                {{ $matiere->nom }}
                                            </a>
                                        </td>
                                        <td>
                                            @if($matiere->type === 'obligatoire')
                                                <span class="badge badge-primary">Obligatoire</span>
                                            @elseif($matiere->type === 'optionnelle')
                                                <span class="badge badge-info">Optionnelle</span>
                                            @else
                                                <span class="badge badge-secondary">{{ ucfirst($matiere->type) }}</span>
                                            @endif
                                        </td>
                                        <td class="text-center">{{ $matiere->volume_horaire ?? 'N/A' }} h</td>
                                        <td>
                                            @if($matiere->enseignants->isNotEmpty())
                                                {{ $matiere->enseignants->count() }}
                                                <a href="#" class="text-muted" data-toggle="tooltip" 
                                                   title="{{ $matiere->enseignants->pluck('user.nom_complet')->implode(', ') }}">
                                                    <i class="fas fa-info-circle"></i>
                                                </a>
                                            @else
                                                <span class="text-muted">Aucun</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($matiere->classes->isNotEmpty())
                                                {{ $matiere->classes->count() }}
                                                <a href="#" class="text-muted" data-toggle="tooltip" 
                                                   title="{{ $matiere->classes->pluck('nom')->implode(', ') }}">
                                                    <i class="fas fa-info-circle"></i>
                                                </a>
                                            @else
                                                <span class="text-muted">Aucune</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('admin.matieres.show', $matiere) }}" 
                                                   class="btn btn-sm btn-info" 
                                                   title="Voir les détails">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('admin.matieres.edit', $matiere) }}" 
                                                   class="btn btn-sm btn-warning" 
                                                   title="Modifier">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button type="button" 
                                                        class="btn btn-sm btn-danger delete-matiere" 
                                                        data-matiere-id="{{ $matiere->id }}"
                                                        data-matiere-nom="{{ $matiere->nom }}"
                                                        title="Supprimer">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $matieres->links() }}
                    </div>
                @else
                    <div class="alert alert-info">
                        Aucune matière n'a été enregistrée pour le moment.
                    </div>
                @endif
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
                    Êtes-vous sûr de vouloir supprimer la matière <strong id="matiereNom"></strong> ? Cette action est irréversible.
                    <form id="deleteMatiereForm" method="POST" style="display: none;">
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

@push('scripts')
    <script>
        $(document).ready(function() {
            // Initialisation des tooltips
            $('[data-toggle="tooltip"]').tooltip();
            
            // Gestion de la recherche en temps réel
            $('#searchInput').on('keyup', function() {
                const value = $(this).val().toLowerCase();
                $("#matieresTable tbody tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });

            // Gestion du clic sur le bouton de recherche
            $('#searchButton').on('click', function() {
                $('#searchInput').trigger('keyup');
            });

            // Gestion du clic sur le bouton de suppression
            $('.delete-matiere').on('click', function() {
                const matiereId = $(this).data('matiere-id');
                const matiereNom = $(this).data('matiere-nom');
                
                $('#matiereNom').text(matiereNom);
                
                // Mise à jour de l'action du formulaire
                const url = '{{ route("admin.matieres.destroy", "__MATIERE_ID__") }}';
                $('#deleteMatiereForm').attr('action', url.replace('__MATIERE_ID__', matiereId));
                
                $('#deleteMatiereModal').modal('show');
            });

            // Confirmation de la suppression
            $('#confirmDelete').on('click', function() {
                $('#deleteMatiereForm').submit();
            });

            // Tri du tableau
            $('#matieresTable').DataTable({
                responsive: true,
                paging: false,
                searching: false,
                info: false,
                order: [[2, 'asc']], // Tri par nom de matière
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/French.json'
                },
                columnDefs: [
                    { orderable: false, targets: [0, 7] }, // Désactiver le tri sur les colonnes # et Actions
                    { className: 'text-center', targets: [0, 4, 5, 6, 7] } // Centrer le contenu de certaines colonnes
                ]
            });
            
            // Masquer la pagination de DataTables car nous utilisons celle de Laravel
            $('.dataTables_paginate').hide();
        });
    </script>
@endpush
