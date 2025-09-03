@extends('layouts.app')

@section('title', 'Gestion des Rôles')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <h1 class="h3">Gestion des Rôles</h1>
                @can('create roles')
                <a href="{{ route('admin.roles.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nouveau Rôle
                </a>
                @endcan
            </div>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="roles-table" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Permissions</th>
                            <th>Utilisateurs</th>
                            <th>Créé le</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($roles as $role)
                        <tr>
                            <td>
                                <span class="badge" style="background-color: {{ $role->color ?? '#6c757d' }}; color: white;">
                                    {{ $role->name }}
                                </span>
                            </td>
                            <td>
                                @foreach($role->permissions->take(3) as $permission)
                                    <span class="badge bg-info text-dark">{{ $permission->name }}</span>
                                @endforeach
                                @if($role->permissions->count() > 3)
                                    <span class="badge bg-secondary">+{{ $role->permissions->count() - 3 }} plus</span>
                                @endif
                            </td>
                            <td>{{ $role->users_count ?? 0 }} utilisateurs</td>
                            <td>{{ $role->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                <div class="btn-group" role="group">
                                    @can('edit roles')
                                    <a href="{{ route('admin.roles.edit', $role->id) }}" class="btn btn-sm btn-primary">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @endcan
                                    
                                    @if(!in_array($role->name, ['admin', 'super-admin']) && auth()->user()->can('delete roles'))
                                    <button type="button" class="btn btn-sm btn-danger" 
                                            onclick="deleteRole({{ $role->id }})">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <form id="delete-form-{{ $role->id }}" action="{{ route('admin.roles.destroy', $role->id) }}" 
                                          method="POST" style="display: none;">
                                        @csrf
                                        @method('DELETE')
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        $('#roles-table').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.25/i18n/French.json"
            },
            "order": [[3, "desc"]]
        });
    });

    function deleteRole(roleId) {
        if (confirm('Êtes-vous sûr de vouloir supprimer ce rôle ? Cette action est irréversible.')) {
            document.getElementById('delete-form-' + roleId).submit();
        }
    }
</script>
@endpush
