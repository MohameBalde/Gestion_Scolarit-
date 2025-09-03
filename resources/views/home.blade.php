@extends('layouts.app')

@section('content')
<div class="py-6">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6" role="alert">
                <p>{{ session('status') }}</p>
            </div>
        @endif

        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 bg-white border-b border-gray-200">
                <h2 class="text-2xl font-semibold text-gray-800 mb-6">Tableau de bord</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <!-- Carte d'accès rapide -->
                    <div class="bg-blue-50 p-6 rounded-lg shadow">
                        <h3 class="text-lg font-medium text-blue-800 mb-3">Accès rapide</h3>
                        <ul class="space-y-2">
                            @can('view-any', App\Models\Etudiant::class)
                                <li><a href="{{ route('etudiants.index') }}" class="text-blue-600 hover:underline">Liste des étudiants</a></li>
                            @endcan
                            @can('view-any', App\Models\Enseignant::class)
                                <li><a href="{{ route('enseignants.index') }}" class="text-blue-600 hover:underline">Liste des enseignants</a></li>
                            @endcan
                            @can('view-any', App\Models\Matiere::class)
                                <li><a href="{{ route('matieres.index') }}" class="text-blue-600 hover:underline">Liste des matières</a></li>
                            @endcan
                        </ul>
                    </div>

                    <!-- Dernières notifications -->
                    <div class="bg-yellow-50 p-6 rounded-lg shadow">
                        <h3 class="text-lg font-medium text-yellow-800 mb-3">Dernières notifications</h3>
                        @if(auth()->user()->unreadNotifications->count() > 0)
                            <ul class="space-y-2">
                                @foreach(auth()->user()->unreadNotifications->take(3) as $notification)
                                    <li class="text-sm">
                                        {{ $notification->data['message'] ?? 'Nouvelle notification' }}
                                        <span class="text-xs text-gray-500">{{ $notification->created_at->diffForHumans() }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <a href="{{ route('notifications.index') }}" class="mt-2 inline-block text-sm text-yellow-600 hover:underline">
                                Voir toutes les notifications ({{ auth()->user()->unreadNotifications->count() }})
                            </a>
                        @else
                            <p class="text-sm text-gray-600">Aucune nouvelle notification</p>
                        @endif
                    </div>

                    <!-- Prochains événements -->
                    <div class="bg-green-50 p-6 rounded-lg shadow">
                        <h3 class="text-lg font-medium text-green-800 mb-3">Prochains cours</h3>
                        @if(isset($prochainsCours) && $prochainsCours->count() > 0)
                            <ul class="space-y-2">
                                @foreach($prochainsCours as $cours)
                                    <li class="text-sm">
                                        <span class="font-medium">{{ $cours->matiere->nom }}</span>
                                        <p class="text-gray-600">{{ $cours->date_seance->format('d/m/Y H:i') }}</p>
                                        <p class="text-xs text-gray-500">{{ $cours->salle->nom ?? 'Salle non définie' }}</p>
                                    </li>
                                @endforeach
                            </ul>
                            <a href="{{ route('etudiant.emploi-temps.index') }}" class="mt-2 inline-block text-sm text-green-600 hover:underline">
                                Voir l'emploi du temps complet
                            </a>
                        @else
                            <p class="text-sm text-gray-600">Aucun cours prévu aujourd'hui</p>
                        @endif
                    </div>
                </div>

                <!-- Section récapitulative -->
                <div class="mt-8">
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Résumé</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        @if(auth()->user()->hasRole('etudiant'))
                            <div class="bg-white p-4 rounded-lg shadow border border-gray-100">
                                <h4 class="text-gray-500 text-sm font-medium">Moyenne générale</h4>
                                <p class="text-2xl font-bold text-gray-800">{{ number_format($moyenneGenerale ?? 0, 2) }}/20</p>
                            </div>
                            <div class="bg-white p-4 rounded-lg shadow border border-gray-100">
                                <h4 class="text-gray-500 text-sm font-medium">Absences non justifiées</h4>
                                <p class="text-2xl font-bold text-red-600">{{ $absencesNonJustifiees ?? 0 }}</p>
                            </div>
                            <div class="bg-white p-4 rounded-lg shadow border border-gray-100">
                                <h4 class="text-gray-500 text-sm font-medium">Prochain examen</h4>
                                <p class="text-lg font-medium text-gray-800">
                                    {{ $prochainExamen->nom ?? 'Aucun examen prévu' }}
                                    @if(isset($prochainExamen))
                                        <span class="block text-sm text-gray-500">{{ $prochainExamen->date_examen->format('d/m/Y') }}</span>
                                    @endif
                                </p>
                            </div>
                        @else
                            <div class="bg-white p-4 rounded-lg shadow border border-gray-100">
                                <h4 class="text-gray-500 text-sm font-medium">Étudiants</h4>
                                <p class="text-2xl font-bold text-blue-600">{{ App\Models\Etudiant::count() }}</p>
                            </div>
                            <div class="bg-white p-4 rounded-lg shadow border border-gray-100">
                                <h4 class="text-gray-500 text-sm font-medium">Enseignants</h4>
                                <p class="text-2xl font-bold text-green-600">{{ App\Models\Enseignant::count() }}</p>
                            </div>
                            <div class="bg-white p-4 rounded-lg shadow border border-gray-100">
                                <h4 class="text-gray-500 text-sm font-medium">Matières</h4>
                                <p class="text-2xl font-bold text-purple-600">{{ App\Models\Matiere::count() }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
