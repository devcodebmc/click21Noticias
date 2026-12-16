<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fff8f4">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Acceso editorial — Click 21 Noticias</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
    <main class="login-card">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand-mark">C<span>21</span></span>
            <span class="brand-name">CLICK <b>21</b><small>NOTICIAS · CULTURA · CIUDAD</small></span>
        </a>
        <span class="eyebrow">ESPACIO DE REDACCIÓN</span>
        <h1>Qué bueno tenerte<br><em>de vuelta.</em></h1>
        <p>Entra para escribir y organizar las historias de nuestra comunidad.</p>
        <form action="{{ route('admin.login.store') }}" method="post" class="editor-form login-form">
            @csrf
            <label for="email">Correo electrónico</label>
            <input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required autofocus>
            @error('email')<span class="field-error">{{ $message }}</span>@enderror
            <label for="password">Contraseña</label>
            <div class="password-field">
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                <button class="password-toggle" type="button" data-password-toggle aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña">
                    <span data-password-icon="show">@include('components.icon', ['name' => 'eye', 'size' => 17])</span>
                    <span data-password-icon="hide" hidden>@include('components.icon', ['name' => 'eye-off', 'size' => 17])</span>
                </button>
            </div>
            @error('password')<span class="field-error">{{ $message }}</span>@enderror
            <label class="checkbox-label remember-check"><input type="checkbox" name="remember" value="1"> <span>Recordar mi sesión</span></label>
            <button class="button button-red" type="submit">Entrar al panel @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</button>
        </form>
        <a class="back-home" href="{{ route('admin.password.request') }}">¿Olvidaste tu contraseña?</a>
        <a class="back-home" href="{{ route('home') }}">@include('components.icon', ['name' => 'arrow-left', 'size' => 13]) Volver a Click 21</a>
    </main>
</body>
</html>
