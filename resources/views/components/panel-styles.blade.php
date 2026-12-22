{{-- Sistema de diseño de los paneles (admin, instructor, alumno). Versionado por fecha de archivo. --}}
<link rel="stylesheet" type="text/css" href="{{ asset('css/panel.css') }}?v={{ @filemtime(public_path('css/panel.css')) }}">
{{-- Pantallas de estudio (inicio, calendario, calificaciones, banco de preguntas). Usa los tokens de panel.css. --}}
<link rel="stylesheet" type="text/css" href="{{ asset('css/study.css') }}?v={{ @filemtime(public_path('css/study.css')) }}">
