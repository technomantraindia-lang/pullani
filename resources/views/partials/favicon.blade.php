@php
$favVersion = file_exists(public_path('favicon.ico')) ? '?v='.filemtime(public_path('favicon.ico')) : '';
$favUrl = asset('favicon.ico').$favVersion;
@endphp
<link rel="icon" type="image/x-icon" href="{{ $favUrl }}">
<link rel="shortcut icon" type="image/x-icon" href="{{ $favUrl }}">
