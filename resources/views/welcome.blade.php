<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="container py-5 text-center">
        <h1 class="fw-bold text-primary">{{ config('app.name') }}</h1>
    </div>
    @include('partials.loader')
</body>
</html>
