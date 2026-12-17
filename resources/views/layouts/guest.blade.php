<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', 'Pullani Holidays | CRM 7')</title>
@include('partials.favicon')
<link rel="stylesheet" href="{{ asset('css/crm.css') }}?v={{ filemtime(public_path('css/crm.css')) }}">
</head>
<body>
@yield('content')
@stack('scripts')
</body>
</html>
