@extends('layouts.admin')

@section('title', 'Modifier la Salle : ' . $salle->nom)

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Modifier la Salle : {{ $salle->nom }}</h4>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.salles.update', $salle) }}" method="POST" id="salleForm">
                            @csrf
                            @method('PUT')
                            
                            <div class="form-group">
                                <label for="nom" class="font-weight-bold">Nom de la salle <span class="text-danger">*</span></label>
                                <input type="text" name="nom" id="nom" 
                                       class="form-control @error('nom') is-invalid @enderror" 
                                       value="{{ old('nom', $salle->nom) }}" 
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
                                        <label for="batiment" class="font-weight-bold">Bâtiment</label>
                                        <input type="text" name="batiment" id="batiment" 
                                               class="form-control @error('batiment') is-invalid @enderror" 
                                               value="{{ old('batiment', $salle->batiment) }}">
                                        @error('batiment')
                                            <span class="invalid-feedback" role="alert">
                                                <strong>{{ $message }}</strong>
                                            </span>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="etage" class="font-weight-bold">Étage</label>
                                        <input type="text" name="etage" id="etage" 
                                               class="form-control @error('etage') is-invalid @enderror" 
                                               value="{{ old('etage', $salle->etage) }}" 
                                               placeholder="Ex: RDC, 1er, 2ème, etc.">
                                        @error('etage')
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
                                        <label for="capacite" class="font-weight-bold">Capacité</label>
                                        <div class="input-group">
                                            <input type="number" name="capacite" id="capacite" 
                                                   class="form-control @error('capacite') is-invalid @enderror" 
                                                   value="{{ old('capacite', $salle->capacite) }}" 
                                                   min="1">
                                            <div class="input-group-append">
                                                <span class="input-group-text">places</span>
                                            </div>
                                            @error('capacite')
                                                <span class="invalid-feedback" role="alert">
                                                    <strong>{{ $message }}</strong>
                                                </span>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="type" class="font-weight-bold">Type de salle <span class="text-danger">*</span></label>
                                        <select name="type" id="type" 
                                                class="form-control @error('type') is-invalid @enderror" 
                                                required>
                                            <option value="cours" {{ old('type', $salle->type) == 'cours' ? 'selected' : '' }}>Salle de cours</option>
                                            <option value="tp" {{ old('type', $salle->type) == 'tp' ? 'selected' : '' }}>Salle de TP</option>
                                            <option value="amphi" {{ old('type', $salle->type) == 'amphi' ? 'selected' : '' }}>Amphithéâtre</option>
                                            <option value="autre" {{ old('type', $salle->type) == 'autre' ? 'selected' : '' }}>Autre</option>
                                        </select>
                                        @error('type')
                                            <span class="invalid-feedback" role="alert">
                                                <strong>{{ $message }}</strong>
                                            </span>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="equipements" class="font-weight-bold">Équipements</label>
                                @php
                                    $equipements = $salle->equipements ? explode(',', $salle->equipements) : [];
                                    $oldEquipements = old('equipements', $equipements);
                                    $oldEquipements = is_array($oldEquipements) ? $oldEquipements : [$oldEquipements];
                                @endphp
                                <select name="equipements[]" id="equipements" 
                                        class="form-control select2 @error('equipements') is-invalid @enderror" 
                                        multiple="multiple"
                                        data-placeholder="Sélectionnez les équipements disponibles">
                                    <option value="Vidéoprojecteur" {{ in_array('Vidéoprojecteur', $oldEquipements) ? 'selected' : '' }}>Vidéoprojecteur</option>
                                    <option value="Tableau blanc" {{ in_array('Tableau blanc', $oldEquipements) ? 'selected' : '' }}>Tableau blanc</option>
                                    <option value="Tableau interactif" {{ in_array('Tableau interactif', $oldEquipements) ? 'selected' : '' }}>Tableau interactif</option>
                                    <option value="Ordinateurs" {{ in_array('Ordinateurs', $oldEquipements) ? 'selected' : '' }}>Ordinateurs</option>
                                    <option value="Prises électriques" {{ in_array('Prises électriques', $oldEquipements) ? 'selected' : '' }}>Prises électriques</option>
                                    <option value="Climatisation" {{ in_array('Climatisation', $oldEquipements) ? 'selected' : '' }}>Climatisation</option>
                                    <option value="Chauffage" {{ in_array('Chauffage', $oldEquipements) ? 'selected' : '' }}>Chauffage</option>
                                    <option value="Sonorisation" {{ in_array('Sonorisation', $oldEquipements) ? 'selected' : '' }}>Sonorisation</option>
                                </select>
                                <small class="form-text text-muted">Maintenez la touche Ctrl (ou Cmd sur Mac) enfoncée pour sélectionner plusieurs options</small>
                                @error('equipements')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>
                            
                            <div class="form-group">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="est_disponible" 
                                           name="est_disponible" value="1" 
                                           {{ old('est_disponible', $salle->est_disponible) ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="est_disponible">Salle disponible</label>
                                </div>
                                <small class="form-text text-muted">Décochez cette case si la salle est temporairement indisponible</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="description" class="font-weight-bold">Description</label>
                                <textarea name="description" id="description" 
                                          class="form-control @error('description') is-invalid @enderror" 
                                          rows="3">{{ old('description', $salle->description) }}</textarea>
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
                                <a href="{{ route('admin.salles.show', $salle) }}" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Annuler
                                </a>
                                
                                @can('delete', $salle)
                                    <button type="button" class="btn btn-danger float-right" 
                                            onclick="if(confirm('Êtes-vous sûr de vouloir supprimer cette salle ?')) { document.getElementById('delete-form').submit(); }">
                                        <i class="fas fa-trash"></i> Supprimer
                                    </button>
                                @endcan
                            </div>
                        </form>
                        
                        @can('delete', $salle)
                            <form id="delete-form" action="{{ route('admin.salles.destroy', $salle) }}" method="POST" class="d-none">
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
            // Initialisation de Select2 pour les équipements
            $('.select2').select2({
                theme: 'bootstrap-5',
                placeholder: 'Sélectionnez les équipements',
                allowClear: true,
                width: '100%',
                closeOnSelect: false
            });

            // Validation du formulaire
            $('#salleForm').validate({
                rules: {
                    nom: {
                        required: true,
                        minlength: 2,
                        maxlength: 50
                    },
                    capacite: {
                        required: true,
                        min: 1,
                        max: 1000
                    },
                    type: {
                        required: true
                    }
                },
                messages: {
                    nom: {
                        required: "Le nom de la salle est obligatoire",
                        minlength: "Le nom doit contenir au moins 2 caractères",
                        maxlength: "Le nom ne peut pas dépasser 50 caractères"
                    },
                    capacite: {
                        required: "La capacité est obligatoire",
                        min: "La capacité minimale est de 1 place",
                        max: "La capacité maximale est de 1000 places"
                    },
                    type: {
                        required: "Le type de salle est obligatoire"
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

            // Gestion dynamique des équipements
            $('#type').on('change', function() {
                const type = $(this).val();
                const $equipements = $('#equipements');
                
                // Si l'utilisateur n'a pas encore modifié les équipements, on propose des suggestions
                if ($equipements.val() === null || $equipements.val().length === 0) {
                    let suggestions = [];
                    
                    switch(type) {
                        case 'cours':
                            suggestions = ['Vidéoprojecteur', 'Tableau blanc', 'Prises électriques'];
                            break;
                        case 'tp':
                            suggestions = ['Ordinateurs', 'Tableau blanc', 'Vidéoprojecteur', 'Prises électriques'];
                            break;
                        case 'amphi':
                            suggestions = ['Vidéoprojecteur', 'Sonorisation', 'Micro', 'Climatisation'];
                            break;
                        default:
                            suggestions = [];
                    }
                    
                    // Pré-sélectionner les suggestions
                    $equipements.val(suggestions).trigger('change');
                }
            });
            
            // Déclencher le changement au chargement si nécessaire
            $('#type').trigger('change');
        });
    </script>
@endpush
