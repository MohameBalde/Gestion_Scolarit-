@extends('layouts.admin')

@section('title', 'Détails de la Classe : ' . $classe->nom)

@section('content')
    <div class="container-fluid">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.classes.index') }}">Classes</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $classe->nom }}</li>
            </ol>
        </nav>

        <div class="row">
            <div class="col-md-8">
                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">Informations de la Classe</h6>
                        <div>
                            <a href="{{ route('admin.classes.edit', $classe) }}" class="btn btn-sm btn-primary">
                                <i class="fas fa-edit"></i> Modifier
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h5 class="card-title">{{ $classe->nom }}</h5>
                                <p class="card-text">
                                    <strong>Niveau :</strong> {{ $classe->niveau }}<br>
                                    <strong>Année Scolaire :</strong> {{ $classe->annee_scolaire }}<br>
                                    <strong>Capacité :</strong> {{ $classe->capacite }} étudiants<br>
                                    @if($classe->responsable)
                                        <strong>Responsable :</strong> 
                                        <a href="{{ route('admin.enseignants.show', $classe->responsable) }}">
                                            {{ $classe->responsable->user->nom }} {{ $classe->responsable->user->prenom }}
                                        </a><br>
                                    @else
                                        <strong>Responsable :</strong> Non défini<br>
                                    @endif
                                </p>
                            </div>
                            <div class="col-md-6">
                                @if($classe->description)
                                    <h6>Description :</h6>
                                    <p class="card-text">{{ $classe->description }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">Liste des Étudiants ({{ $classe->etudiants->count() }})</h6>
                        <a href="{{ route('admin.classes.etudiants', $classe) }}" class="btn btn-sm btn-primary">
                            Voir tout <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                    <div class="card-body">
                        @if($classe->etudiants->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead>
                                        <tr>
                                            <th>Nom</th>
                                            <th>Prénom</th>
                                            <th>Email</th>
                                            <th>Téléphone</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($classe->etudiants->take(5) as $etudiant)
                                            <tr>
                                                <td>{{ $etudiant->user->nom }}</td>
                                                <td>{{ $etudiant->user->prenom }}</td>
                                                <td>{{ $etudiant->user->email }}</td>
                                                <td>{{ $etudiant->telephone ?? 'Non défini' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted">Aucun étudiant n'est inscrit dans cette classe pour le moment.</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">Matières ({{ $classe->matieres->count() }})</h6>
                        <a href="{{ route('admin.classes.matieres', $classe) }}" class="btn btn-sm btn-primary">
                            Gérer <i class="fas fa-cog"></i>
                        </a>
                    </div>
                    <div class="card-body">
                        @if($classe->matieres->isNotEmpty())
                            <ul class="list-group list-group-flush">
                                @foreach($classe->matieres->take(5) as $matiere)
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        {{ $matiere->nom }}
                                        <span class="badge badge-primary">
                                            {{ $matiere->pivot->enseignant->user->nom ?? 'Sans prof' }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                            @if($classe->matieres->count() > 5)
                                <div class="text-center mt-2">
                                    <small class="text-muted">
                                        {{ $classe->matieres->count() - 5 }} autres matières...
                                    </small>
                                </div>
                            @endif
                        @else
                            <p class="text-muted">Aucune matière n'est associée à cette classe.</p>
                        @endif
                    </div>
                </div>

                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Activités Récentes</h6>
                    </div>
                    <div class="card-body">
                        @if($recentActivities->isNotEmpty())
                            <div class="timeline">
                                @foreach($recentActivities as $activity)
                                    <div class="timeline-item">
                                        <div class="timeline-marker">
                                            <i class="fas fa-circle"></i>
                                        </div>
                                        <div class="timeline-content">
                                            <p class="mb-1">
                                                <strong>{{ $activity->causer->name }}</strong>
                                                {{ $activity->description }}
                                            </p>
                                            <small class="text-muted">
                                                {{ $activity->created_at->diffForHumans() }}
                                            </small>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted">Aucune activité récente.</p>
                        @endif
                    </div>
                </div>

                <div class="card shadow">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Statistiques</h6>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="card-title">Taux de remplissage</h6>
                                        <h3 class="mb-0">
                                            {{ round(($classe->etudiants->count() / $classe->capacite) * 100) }}%
                                        </h3>
                                        <div class="progress mt-2" style="height: 10px;">
                                            <div class="progress-bar bg-success" role="progressbar" 
                                                 style="width: {{ ($classe->etudiants->count() / $classe->capacite) * 100 }}%" 
                                                 aria-valuenow="{{ $classe->etudiants->count() }}" 
                                                 aria-valuemin="0" 
                                                 aria-valuemax="{{ $classe->capacite }}">
                                            </div>
                                        </div>
                                        <small class="text-muted">
                                            {{ $classe->etudiants->count() }} / {{ $classe->capacite }} étudiants
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="card-title">Moyenne Générale</h6>
                                        <h3 class="mb-0">14.5/20</h3>
                                        <small class="text-muted">Sur 25 étudiants évalués</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="card-title">Taux de Présence</h6>
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar bg-info" role="progressbar" 
                                                 style="width: 85%" 
                                                 aria-valuenow="85" 
                                                 aria-valuemin="0" 
                                                 aria-valuemax="100">
                                                85%
                                            </div>
                                        </div>
                                        <small class="text-muted">Moyenne des présences sur les 30 derniers jours</small>
                                    </div>
                                </div>
                            </div>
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
            margin: 0 0 0 1rem;
            border-left: 1px solid #e3e6f0;
        }
        .timeline-item {
            position: relative;
            padding-bottom: 1rem;
        }
        .timeline-marker {
            position: absolute;
            left: -2.5rem;
            color: #4e73df;
            top: 0.25rem;
        }
        .timeline-content {
            padding: 0.5rem 0;
        }
    </style>
@endpush
