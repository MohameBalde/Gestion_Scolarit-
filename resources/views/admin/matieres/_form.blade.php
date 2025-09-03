@csrf

@if(isset($matiere) && $matiere->exists)
    @method('PUT')
@endif

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="nom">Nom de la matière <span class="text-danger">*</span></label>
            <input type="text" name="nom" id="nom" 
                   class="form-control @error('nom') is-invalid @enderror" 
                   value="{{ old('nom', $matiere->nom ?? '') }}" 
                   required
                   autofocus>
            @error('nom')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="form-group">
            <label for="code">Code matière</label>
            <input type="text" name="code" id="code" 
                   class="form-control @error('code') is-invalid @enderror" 
                   value="{{ old('code', $matiere->code ?? '') }}">
            <small class="form-text text-muted">
                Code court pour identifier la matière (ex: MATHS, PHY, FRAN)
            </small>
            @error('code')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-4">
        <div class="form-group">
            <label for="type">Type de matière <span class="text-danger">*</span></label>
            <select name="type" id="type" 
                    class="form-control @error('type') is-invalid @enderror" 
                    required>
                <option value="" {{ !isset($matiere->type) ? 'selected disabled' : '' }}>Sélectionner un type</option>
                <option value="obligatoire" {{ old('type', $matiere->type ?? '') == 'obligatoire' ? 'selected' : '' }}>Obligatoire</option>
                <option value="optionnelle" {{ old('type', $matiere->type ?? '') == 'optionnelle' ? 'selected' : '' }}>Optionnelle</option>
                <option value="complémentaire" {{ old('type', $matiere->type ?? '') == 'complémentaire' ? 'selected' : '' }}>Complémentaire</option>
            </select>
            @error('type')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="form-group">
            <label for="volume_horaire">Volume horaire (heures/semaine)</label>
            <input type="number" name="volume_horaire" id="volume_horaire" 
                   class="form-control @error('volume_horaire') is-invalid @enderror" 
                   value="{{ old('volume_horaire', $matiere->volume_horaire ?? '') }}" 
                   min="0" 
                   step="0.5">
            @error('volume_horaire')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="form-group">
            <label for="est_actif">Statut</label>
            <select name="est_actif" id="est_actif" 
                    class="form-control @error('est_actif') is-invalid @enderror">
                <option value="1" {{ old('est_actif', $matiere->est_actif ?? '1') == '1' ? 'selected' : '' }}>Activée</option>
                <option value="0" {{ old('est_actif', $matiere->est_actif ?? '1') == '0' ? 'selected' : '' }}>Désactivée</option>
            </select>
            @error('est_actif')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>
    </div>
</div>

<div class="form-group mt-3">
    <label for="description">Description</label>
    <textarea name="description" id="description" 
              class="form-control @error('description') is-invalid @enderror" 
              rows="3">{{ old('description', $matiere->description ?? '') }}</textarea>
    @error('description')
        <span class="invalid-feedback" role="alert">
            <strong>{{ $message }}</strong>
        </span>
    @enderror
</div>

<div class="form-group mt-4">
    <label>Enseignants</label>
    <select name="enseignants[]" id="enseignants" 
            class="form-control select2 @error('enseignants') is-invalid @enderror" 
            multiple="multiple"
            data-placeholder="Sélectionner les enseignants (optionnel)">
        @foreach($enseignants as $enseignant)
            <option value="{{ $enseignant->id }}" 
                {{ in_array($enseignant->id, old('enseignants', isset($matiere) ? $matiere->enseignants->pluck('id')->toArray() : [])) ? 'selected' : '' }}>
                {{ $enseignant->user->nom }} {{ $enseignant->user->prenom }}
            </option>
        @endforeach
    </select>
    @error('enseignants')
        <span class="invalid-feedback d-block" role="alert">
            <strong>{{ $message }}</strong>
        </span>
    @enderror
</div>

@if(isset($showClassesSection) && $showClassesSection)
    <div class="form-group mt-4">
        <label>Classes associées</label>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="thead-light">
                    <tr>
                        <th width="5%">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="selectAllClasses">
                                <label class="custom-control-label" for="selectAllClasses"></label>
                            </div>
                        </th>
                        <th>Classe</th>
                        <th>Niveau</th>
                        <th>Coefficient</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($classes as $classe)
                        @php
                            $isAttached = isset($matiere) && $matiere->classes->contains($classe->id);
                            $coefficient = $isAttached 
                                ? $matiere->classes->find($classe->id)->pivot->coefficient 
                                : 1;
                        @endphp
                        <tr>
                            <td class="text-center">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" 
                                           class="custom-control-input classe-checkbox" 
                                           id="classe_{{ $classe->id }}" 
                                           name="classes[{{ $classe->id }}][id]" 
                                           value="{{ $classe->id }}"
                                           {{ $isAttached || in_array($classe->id, array_keys(old('classes', []))) ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="classe_{{ $classe->id }}"></label>
                                </div>
                            </td>
                            <td>{{ $classe->nom }}</td>
                            <td>{{ $classe->niveau }}</td>
                            <td width="150">
                                <input type="number" 
                                       name="classes[{{ $classe->id }}][coefficient]" 
                                       class="form-control form-control-sm coefficient-input" 
                                       value="{{ old('classes.' . $classe->id . '.coefficient', $coefficient) }}" 
                                       min="0.5" 
                                       step="0.5"
                                       {{ $isAttached || in_array($classe->id, array_keys(old('classes', []))) ? '' : 'disabled' }}>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="form-group mt-4">
    <button type="submit" class="btn btn-primary">
        <i class="fas fa-save"></i> {{ isset($matiere) && $matiere->exists ? 'Mettre à jour' : 'Enregistrer' }}
    </button>
    <a href="{{ isset($matiere) && $matiere->exists ? route('admin.matieres.show', $matiere) : route('admin.matieres.index') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Annuler
    </a>
</div>
