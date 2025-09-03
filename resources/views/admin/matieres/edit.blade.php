@extends('layouts.admin')

@section('title', 'Modifier la Matière : ' . $matiere->nom)

@section('content')
    <div class="container-fluid">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Tableau de bord</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.matieres.index') }}">Matières</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.matieres.show', $matiere) }}">{{ $matiere->nom }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">Modifier</li>
            </ol>
        </nav>

        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-edit"></i> Modifier la matière : {{ $matiere->nom }}
                </h6>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.matieres.update', $matiere) }}" method="POST" id="editMatiereForm">
                    @include('admin.matieres._form', [
                        'matiere' => $matiere,
                        'showClassesSection' => true
                    ])
                </form>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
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
    <script src="https://cdn.ckeditor.com/4.16.2/standard/ckeditor.js"></script>
    <script>
        $(document).ready(function() {
            // Initialisation de Select2
            $('.select2').select2({
                theme: 'bootstrap-5',
                placeholder: 'Sélectionner des options',
                allowClear: true,
                width: '100%'
            });
            
            // Initialisation de CKEditor
            if (document.getElementById('description')) {
                CKEDITOR.replace('description', {
                    toolbar: [
                        { name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', '-', 'RemoveFormat'] },
                        { name: 'paragraph', items: ['NumberedList', 'BulletedList', '-', 'Blockquote'] },
                        { name: 'links', items: ['Link', 'Unlink'] },
                        { name: 'tools', items: ['Maximize', 'Source'] }
                    ],
                    height: 150,
                    removeButtons: 'Subscript,Superscript',
                    format_tags: 'p;h3;h4;h5',
                    removeDialogTabs: 'link:advanced',
                    extraPlugins: 'autogrow',
                    autoGrow_minHeight: 150,
                    autoGrow_maxHeight: 600,
                    autoGrow_bottomSpace: 50,
                    removePlugins: 'resize',
                    language: 'fr',
                    contentsCss: 'body {font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol";}'
                });
            }
            
            // Gestion de la sélection/désélection de toutes les classes
            $('#selectAllClasses').on('change', function() {
                const isChecked = $(this).prop('checked');
                $('.classe-checkbox').prop('checked', isChecked).trigger('change');
            });
            
            // Activation/désactivation des champs de coefficient selon la sélection de la classe
            $(document).on('change', '.classe-checkbox', function() {
                const $row = $(this).closest('tr');
                const $coefficientInput = $row.find('.coefficient-input');
                
                if ($(this).is(':checked')) {
                    $coefficientInput.prop('disabled', false);
                } else {
                    $coefficientInput.prop('disabled', true).val('1');
                }
            });
            
            // Initialisation de l'état des coefficients au chargement de la page
            $('.classe-checkbox').trigger('change');
            
            // Validation du formulaire
            $('#editMatiereForm').validate({
                rules: {
                    nom: {
                        required: true,
                        minlength: 2,
                        maxlength: 100
                    },
                    code: {
                        maxlength: 20
                    },
                    type: {
                        required: true
                    },
                    volume_horaire: {
                        min: 0,
                        step: 0.5
                    }
                },
                messages: {
                    nom: {
                        required: "Le nom de la matière est obligatoire.",
                        minlength: "Le nom doit contenir au moins 2 caractères.",
                        maxlength: "Le nom ne peut pas dépasser 100 caractères."
                    },
                    code: {
                        maxlength: "Le code ne peut pas dépasser 20 caractères."
                    },
                    type: {
                        required: "Veuillez sélectionner un type de matière."
                    },
                    volume_horaire: {
                        min: "Le volume horaire ne peut pas être négatif.",
                        step: "Le volume horaire doit être un multiple de 0.5."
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
