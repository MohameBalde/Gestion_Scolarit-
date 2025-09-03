@php
    // Grouper les permissions par module
    $modules = [];
    $permissions = \Spatie\Permission\Models\Permission::all();
    
    foreach ($permissions as $permission) {
        $parts = explode(' ', $permission->name);
        $module = isset($parts[0]) ? $parts[0] : 'Autres';
        $action = isset($parts[1]) ? $parts[1] : $permission->name;
        
        if (!isset($modules[$module])) {
            $modules[$module] = [];
        }
        
        $modules[$module][] = [
            'id' => $permission->id,
            'name' => $permission->name,
            'action' => $action,
            'description' => $permission->description ?? ''
        ];
    }
    
    // Trier les modules par ordre alphabétique
    ksort($modules);
    
    // Récupérer les permissions du rôle si on est en mode édition
    $rolePermissions = isset($role) ? $role->permissions->pluck('name')->toArray() : [];
    
    // Options de traduction pour les actions courantes
    $actionTranslations = [
        'view' => 'Voir',
        'viewAny' => 'Voir la liste',
        'create' => 'Créer',
        'update' => 'Modifier',
        'delete' => 'Supprimer',
        'restore' => 'Restaurer',
        'forceDelete' => 'Supprimer définitivement',
        'assign' => 'Assigner',
        'export' => 'Exporter',
        'import' => 'Importer',
        'toggle' => 'Basculer',
        'manage' => 'Gérer',
    ];
@endphp

@foreach($modules as $moduleName => $modulePermissions)
<div class="permission-group">
    <h6>{{ ucfirst(str_replace('-', ' ', $moduleName)) }}</h6>
    <div class="row">
        @foreach($modulePermissions as $permission)
        <div class="col-md-4 permission-item">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" 
                       name="permissions[]" 
                       value="{{ $permission['name'] }}"
                       id="permission-{{ $permission['id'] }}"
                       @if(in_array($permission['name'], old('permissions', $rolePermissions)))
                           checked
                       @endif>
                <label class="form-check-label" for="permission-{{ $permission['id'] }}">
                    @if(isset($actionTranslations[$permission['action']]))
                        {{ $actionTranslations[$permission['action']] }}
                    @else
                        {{ ucfirst(str_replace('-', ' ', $permission['action'])) }}
                    @endif
                    @if(!empty($permission['description']))
                        <i class="fas fa-info-circle text-muted" 
                           data-bs-toggle="tooltip" 
                           title="{{ $permission['description'] }}"></i>
                    @endif
                </label>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endforeach

@if(count($modules) === 0)
<div class="alert alert-info">
    Aucune permission n'a été définie dans le système.
</div>
@endif
