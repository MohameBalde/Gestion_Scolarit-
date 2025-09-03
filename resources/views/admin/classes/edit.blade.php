@extends('layouts.admin')

@section('title', 'Modifier la Classe : ' . $classe->nom)

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Modifier la Classe : {{ $classe->nom }}</h4>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.classes.update', $classe) }}" method="POST">
                            @csrf
                            @method('PUT')
                            
                            <div class="form-group">
                                <label for="nom" class="font-weight-bold">Nom de la classe <span class="text-danger">*</span></label>
                                <input type="text" name="nom" id="nom" 
                                       class="form-control @error('nom') is-invalid @enderror" 
                                       value="{{ old('nom', $classe->nom) }}" 
                                       required 
                                       autofocus>
                                @error('nom')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="niveau" class="font-weight-bold">Niveau <span class="text-danger">*</span></label>
                                        <select name="niveau" id="niveau" 
                                                class="form-control @error('niveau') is-invalid @enderror" 
                                                required>
                                            <option value="">Sélectionnez un niveau</option>
                                            <option value="6ème" {{ old('niveau', $classe->niveau) == '6ème' ? 'selected' : '' }}>6ème</option>
                                            <option value="5ème" {{ old('niveau', $classe->niveau) == '5ème' ? 'selected' : '' }}>5ème</option>
                                            <option value="4ème" {{ old('niveau', $classe->niveau) == '4ème' ? 'selected' : '' }}>4ème</option>
                                            <option value="3ème" {{ old('niveau', $classe->niveau) == '3ème' ? 'selected' : '' }}>3ème</option>
                                            <option value="2nde" {{ old('niveau', $classe->niveau) == '2nde' ? 'selected' : '' }}>Seconde</option>
                                            <option value="1ère" {{ old('niveau', $classe->niveau) == '1ère' ? 'selected' : '' }}>Première</option>
                                            <option value="Tle" {{ old('niveau', $classe->niveau) == 'Tle' ? 'selected' : '' }}>Terminale</option>
                                            <option value="BTS1" {{ old('niveau', $classe->niveau) == 'BTS1' ? 'selected' : '' }}>BTS 1ère année</option>
                                            <option value="BTS2" {{ old('niveau', $classe->niveau) == 'BTS2' ? 'selected' : '' }}>BTS 2ème année</option>
                                        </select>
                                        @error('niveau')
                                            <span class="invalid-feedback" role="alert">
                                                <strong>{{ $message }}</strong>
                                            </span>
                                        @enderror
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="annee_scolaire" class="font-weight-bold">Année Scolaire <span class="text-danger">*</span></label>
                                        <select name="annee_scolaire" id="annee_scolaire" 
                                                class="form-control @error('annee_scolaire') is-invalid @enderror" 
                                                required>
                                            <option value="">Sélectionnez une année</option>
                                            @php
                                                $currentYear = date('Y');
                                            @endphp
                                            @for($i = -2; $i <= 2; $i++)
                                                @php
                                                    $startYear = $currentYear + $i;
                                                    $endYear = $startYear + 1;
                                                    $annee = "{$startYear}-{$endYear}";
                                                @endphp
                                                <option value="{{ $annee }}" {{ old('annee_scolaire', $classe->annee_scolaire) == $annee ? 'selected' : '' }}>
                                                    {{ $annee }}
                                                </option>
                                            @endfor
                                        </select>
                                        @error('annee_scolaire')
                                            <span class="invalid-feedback" role="alert">
                                                <strong>{{ $message }}</strong>
                                            </span>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="capacite" class="font-weight-bold">Capacité (nombre d'étudiants) <span class="text-danger">*</span></label>
                                        <input type="number" name="capacite" id="capacite" 
                                               class="form-control @error('capacite') is-invalid @enderror" 
                                               value="{{ old('capacite', $classe->capacite) }}" 
                                               min="1" 
                                               max="50" 
                                               required>
                                        @error('capacite')
                                            <span class="invalid-feedback" role="alert">
                                                <strong>{{ $message }}</strong>
                                            </span>
                                        @enderror
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="responsable_id" class="font-weight-bold">Responsable de classe</label>
                                        <select name="responsable_id" id="responsable_id" 
                                                class="form-control @error('responsable_id') is-invalid @enderror">
                                            <option value="">Sélectionnez un responsable</option>
                                            @foreach($enseignants as $enseignant)
                                                <option value="{{ $enseignant->id }}" {{ old('responsable_id', $classe->responsable_id) == $enseignant->id ? 'selected' : '' }}>
                                                    {{ $enseignant->user->nom }} {{ $enseignant->user->prenom }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('responsable_id')
                                            <span class="invalid-feedback" role="alert">
                                                <strong>{{ $message }}</strong>
                                            </span>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="description" class="font-weight-bold">Description</label>
                                <textarea name="description" id="description" 
                                          class="form-control @error('description') is-invalid @enderror" 
                                          rows="3">{{ old('description', $classe->description) }}</textarea>
                                @error('description')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                            
                            <div class="form-group mt-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Mettre à jour
                                </button>
                                <a href="{{ route('admin.classes.show', $classe) }}" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Annuler
                                </a>
                                
                                @can('delete', $classe)
                                    <button type="button" class="btn btn-danger float-right" 
                                            onclick="if(confirm('Êtes-vous sûr de vouloir supprimer cette classe ?')) { document.getElementById('delete-form').submit(); }">
                                        <i class="fas fa-trash"></i> Supprimer
                                    </button>
                                @endcan
                            </div>
                        </form>
                        
                        @can('delete', $classe)
                            <form id="delete-form" action="{{ route('admin.classes.destroy', $classe) }}" method="POST" class="d-none">
                                @csrf
                                @method('DELETE')
                            </form>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Initialisation des sélecteurs avec Select2 pour une meilleure expérience utilisateur
            $('#niveau, #annee_scolaire, #responsable_id').select2({
                theme: 'bootstrap4',
                placeholder: 'Sélectionnez une option',
                allowClear: true
            });
            
            // Validation du formulaire côté client
            $('form').validate({
                rules: {
                    nom: {
                        required: true,
                        minlength: 2,
                        maxlength: 100
                    },
                    niveau: {
                        required: true
                    },
                    annee_scolaire: {
                        required: true
                    },
                    capacite: {
                        required: true,
                        min: 1,
                        max: 50
                    }
                },
                messages: {
                    nom: {
                        required: "Le nom de la classe est obligatoire",
                        minlength: "Le nom doit contenir au moins 2 caractères",
                        maxlength: "Le nom ne peut pas dépasser 100 caractères"
                    },
                    niveau: {
                        required: "Le niveau est obligatoire"
                    },
                    annee_scolaire: {
                        required: "L'année scolaire est obligatoire"
                    },
                    capacite: {
                        required: "La capacité est obligatoire",
                        min: "La capacité minimale est de 1 étudiant",
                        max: "La capacité maximale est de 50 étudiants"
                    }
                },
                errorElement: 'span',
                errorPlacement: function (error, element) {
                    error.addClass('invalid-feedback');
                    element.closest('.form-group').append(error);
                },
                highlight: function (element, errorClass, validClass) {
                    $(element).addClass('is-invalid');
                },
                unhighlight: function (element, errorClass, validClass) {
                    $(element).removeClass('is-invalid');
                }
            });
        });
    </script>
@endpush
