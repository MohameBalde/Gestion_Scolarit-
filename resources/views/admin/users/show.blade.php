@extends('layouts.app')

@section('title', 'Détails de l\'Utilisateur')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Tableau de bord</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Utilisateurs</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $user->full_name }}</li>
                </ol>
            </nav>
            <div class="d-flex justify-content-between align-items-center">
                <h1 class="h3">Détails de l'Utilisateur</h1>
                <div>
                    @can('edit users')
                    <a href="{{ route('admin.users.edit', $user->id) }}" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Modifier
                    </a>
                    @endcan
                    <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4">
            <!-- Carte de profil -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Profil</h6>
                    @if($user->is_active)
                        <span class="badge bg-success">Actif</span>
                    @else
                        <span class="badge bg-secondary">Inactif</span>
                    @endif
                </div>
                <div class="card-body text-center">
                    <div class="mb-3">
                        <img src="{{ $user->avatar_url ?? asset('img/default-avatar.png') }}" 
                             class="rounded-circle img-thumbnail" 
                             alt="Photo de profil" 
                             style="width: 150px; height: 150px; object-fit: cover;">
                    </div>
                    <h4 class="mb-1">{{ $user->full_name }}</h4>
                    <p class="text-muted mb-3">{{ '@' . $user->username }}</p>
                    
                    <div class="d-flex justify-content-center mb-3">
                        @foreach($user->roles as $role)
                            <span class="badge me-1" 
                                  style="background-color: {{ $role->color ?? '#6c757d' }}; color: white;">
                                {{ $role->name }}
                            </span>
                        @endforeach
                    </div>
                    
                    <hr>
                    
                    <div class="text-start">
                        <p><i class="fas fa-envelope me-2"></i> {{ $user->email }}</p>
                        @if($user->telephone)
                            <p><i class="fas fa-phone me-2"></i> {{ $user->telephone }}</p>
                        @endif
                        @if($user->adresse)
                            <p><i class="fas fa-map-marker-alt me-2"></i> {{ $user->adresse }}</p>
                        @endif
                        
                        <p class="mt-3">
                            <i class="fas fa-calendar-alt me-2"></i> 
                            Inscrit le {{ $user->created_at->format('d/m/Y') }}
                        </p>
                        
                        @if($user->last_login_at)
                            <p>
                                <i class="fas fa-sign-in-alt me-2"></i>
                                Dernière connexion : {{ $user->last_login_at->diffForHumans() }}
                            </p>
                            <p class="small text-muted">
                                <i class="fas fa-laptop me-2"></i>
                                {{ $user->last_login_ip }}
                            </p>
                        @else
                            <p class="text-muted">
                                <i class="fas fa-sign-in-alt me-2"></i>
                                Jamais connecté
                            </p>
                        @endif
                        
                        @if($user->email_verified_at)
                            <p class="text-success">
                                <i class="fas fa-check-circle me-2"></i>
                                Email vérifié le {{ $user->email_verified_at->format('d/m/Y') }}
                            </p>
                        @else
                            <p class="text-warning">
                                <i class="fas fa-exclamation-circle me-2"></i>
                                Email non vérifié
                            </p>
                        @endif
                    </div>
                </div>
            </div>
            
            <!-- Statistiques -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Statistiques</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="h5 font-weight-bold text-primary">
                                {{ $user->login_count ?? 0 }}
                            </div>
                            <div class="text-xs font-weight-bold text-uppercase text-muted">
                                Connexions
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="h5 font-weight-bold text-success">
                                {{ $user->activities_count ?? 0 }}
                            </div>
                            <div class="text-xs font-weight-bold text-uppercase text-muted">
                                Activités
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <!-- Activités récentes -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Activités Récentes</h6>
                    <a href="{{ route('admin.audits.index', ['user_id' => $user->id]) }}" class="btn btn-sm btn-primary">
                        Voir tout
                    </a>
                </div>
                <div class="card-body">
                    @if($recentActivities->count() > 0)
                        <div class="timeline">
                            @foreach($recentActivities as $activity)
                            <div class="timeline-item">
                                <div class="timeline-marker">
                                    @switch($activity->event)
                                        @case('created')
                                            <div class="bg-success">
                                                <i class="fas fa-plus text-white"></i>
                                            </div>
                                            @break
                                        @case('updated')
                                            <div class="bg-primary">
                                                <i class="fas fa-edit text-white"></i>
                                            </div>
                                            @break
                                        @case('deleted')
                                            <div class="bg-danger">
                                                <i class="fas fa-trash text-white"></i>
                                            </div>
                                            @break
                                        @default
                                            <div class="bg-secondary">
                                                <i class="fas fa-info-circle text-white"></i>
                                            </div>
                                    @endswitch
                                </div>
                                <div class="timeline-content">
                                    <div class="d-flex justify-content-between">
                                        <h6 class="mb-1">{{ $activity->description }}</h6>
                                        <small class="text-muted">{{ $activity->created_at->diffForHumans() }}</small>
                                    </div>
                                    <p class="mb-1 small text-muted">
                                        {{ $activity->subject_type }} #{{ $activity->subject_id }}
                                    </p>
                                    @if($activity->event === 'updated' && $activity->changes->isNotEmpty())
                                        <div class="mt-2">
                                            @foreach($activity->changes['attributes'] as $key => $value)
                                                @if(isset($activity->changes['old'][$key]))
                                                    <div class="mb-1">
                                                        <strong>{{ $key }}:</strong>
                                                        <span class="text-danger">{{ $activity->changes['old'][$key] }}</span>
                                                        <i class="fas fa-arrow-right mx-2 text-muted"></i>
                                                        <span class="text-success">{{ $value }}</span>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-info-circle fa-2x text-muted mb-2"></i>
                            <p class="text-muted">Aucune activité récente</p>
                        </div>
                    @endif
                </div>
            </div>
            
            <!-- Rôles et Permissions -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Rôles et Permissions</h6>
                </div>
                <div class="card-body">
                    <h6 class="font-weight-bold mb-3">Rôles attribués</h6>
                    <div class="mb-4">
                        @forelse($user->roles as $role)
                            <div class="d-flex justify-content-between align-items-center p-2 bg-light rounded mb-2">
                                <div>
                                    <span class="font-weight-bold">{{ $role->name }}</span>
                                    @if($role->description)
                                        <p class="mb-0 small text-muted">{{ $role->description }}</p>
                                    @endif
                                </div>
                                <div>
                                    <span class="badge" 
                                          style="background-color: {{ $role->color ?? '#6c757d' }}; color: white;">
                                        {{ $role->permissions_count }} permissions
                                    </span>
                                </div>
                            </div>
                        @empty
                            <p class="text-muted">Aucun rôle attribué</p>
                        @endforelse
                    </div>
                    
                    <h6 class="font-weight-bold mb-3">Permissions directes</h6>
                    <div class="row">
                        @php
                            $groupedPermissions = $user->getAllPermissions()->groupBy(function($permission) {
                                return explode(' ', $permission->name)[0];
                            });
                        @endphp
                        
                        @forelse($groupedPermissions as $group => $permissions)
                            <div class="col-md-6 mb-3">
                                <div class="card border-left-primary h-100">
                                    <div class="card-header py-2">
                                        <h6 class="m-0 font-weight-bold text-primary">
                                            {{ ucfirst(str_replace('-', ' ', $group)) }}
                                        </h6>
                                    </div>
                                    <div class="card-body p-2">
                                        <ul class="list-unstyled mb-0">
                                            @foreach($permissions as $permission)
                                                <li class="mb-1">
                                                    <i class="fas fa-check-circle text-success me-2"></i>
                                                    {{ ucfirst(str_replace($group . ' ', '', $permission->name)) }}
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12">
                                <p class="text-muted">Aucune permission directe</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .timeline {
        position: relative;
        padding-left: 2rem;
    }
    
    .timeline::before {
        content: '';
        position: absolute;
        top: 0;
        bottom: 0;
        left: 1.5rem;
        width: 2px;
        background: #e9ecef;
    }
    
    .timeline-item {
        position: relative;
        padding-bottom: 1.5rem;
    }
    
    .timeline-marker {
        position: absolute;
        left: -2rem;
        width: 2.5rem;
        height: 2.5rem;
        border-radius: 50%;
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 1;
    }
    
    .timeline-marker > div {
        width: 1.5rem;
        height: 1.5rem;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .timeline-content {
        padding: 0.5rem 1rem;
        background: #f8f9fc;
        border-radius: 0.35rem;
        margin-bottom: 1rem;
    }
    
    .timeline-item:last-child .timeline-content {
        margin-bottom: 0;
    }
</style>
@endpush
