@extends('layouts.admin')

@section('title', 'Gestion des Salles')

@section('content')
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3">Gestion des Salles</h1>
            <a href="{{ route('admin.salles.create') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> Ajouter une salle
            </a>
        </div>

        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">Liste des Salles ({{ $salles->total() }})</h6>
                <div class="input-group" style="width: 300px;">
                    <input type="text" id="searchInput" class="form-control" placeholder="Rechercher une salle...">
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

                @if($salles->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="sallesTable" width="100%" cellspacing="0">
                            <thead class="thead-dark">
                                <tr>
                                    <th>#</th>
                                    <th>Nom</th>
                                    <th>Bâtiment</th>
                                    <th>Étage</th>
                                    <th>Capacité</th>
                                    <th>Type</th>
                                    <th>Disponible</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($salles as $salle)
                                    <tr>
                                        <td>{{ $loop->iteration + (($salles->currentPage() - 1) * $salles->perPage()) }}</td>
                                        <td>
                                            <a href="{{ route('admin.salles.show', $salle) }}">
                                                {{ $salle->nom }}
                                            </a>
                                        </td>
                                        <td>{{ $salle->batiment ?? 'N/A' }}</td>
                                        <td>{{ $salle->etage ?? 'RDC' }}</td>
                                        <td class="text-center">{{ $salle->capacite ?? 'N/A' }}</td>
                                        <td>
                                            @if($salle->type === 'cours')
                                                <span class="badge badge-primary">Salle de cours</span>
                                            @elseif($salle->type === 'tp')
                                                <span class="badge badge-info">Salle de TP</span>
                                            @elseif($salle->type === 'amphi')
                                                <span class="badge badge-warning">Amphithéâtre</span>
                                            @else
                                                <span class="badge badge-secondary">Autre</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($salle->est_disponible)
                                                <span class="badge badge-success">Oui</span>
                                            @else
                                                <span class="badge badge-danger">Non</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('admin.salles.show', $salle) }}" 
                                                   class="btn btn-sm btn-info" 
                                                   title="Voir les détails">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('admin.salles.edit', $salle) }}" 
                                                   class="btn btn-sm btn-warning" 
                                                   title="Modifier">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button type="button" 
                                                        class="btn btn-sm btn-danger delete-salle" 
                                                        data-salle-id="{{ $salle->id }}"
                                                        data-salle-nom="{{ $salle->nom }}"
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
                        {{ $salles->links() }}
                    </div>
                @else
                    <div class="alert alert-info">
                        Aucune salle n'a été enregistrée pour le moment.
                    </div>
                @endif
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
                    Êtes-vous sûr de vouloir supprimer la salle <strong id="salleNom"></strong> ? Cette action est irréversible.
                    <form id="deleteSalleForm" method="POST" style="display: none;">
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
            // Gestion de la recherche en temps réel
            $('#searchInput').on('keyup', function() {
                const value = $(this).val().toLowerCase();
                $("#sallesTable tbody tr").filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });

            // Gestion du clic sur le bouton de recherche
            $('#searchButton').on('click', function() {
                $('#searchInput').trigger('keyup');
            });

            // Gestion du clic sur le bouton de suppression
            $('.delete-salle').on('click', function() {
                const salleId = $(this).data('salle-id');
                const salleNom = $(this).data('salle-nom');
                
                $('#salleNom').text(salleNom);
                
                // Mise à jour de l'action du formulaire
                const url = '{{ route("admin.salles.destroy", "__SALLE_ID__") }}';
                $('#deleteSalleForm').attr('action', url.replace('__SALLE_ID__', salleId));
                
                $('#deleteSalleModal').modal('show');
            });

            // Confirmation de la suppression
            $('#confirmDelete').on('click', function() {
                $('#deleteSalleForm').submit();
            });

            // Tri du tableau
            $('#sallesTable').DataTable({
                responsive: true,
                paging: false,
                searching: false,
                info: false,
                order: [[1, 'asc']], // Tri par nom de salle
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/French.json'
                },
                columnDefs: [
                    { orderable: false, targets: [0, 7] },
                    { className: 'text-center', targets: [0, 3, 4, 6, 7] }
                ]
            });
        });
    </script>
@endpush
