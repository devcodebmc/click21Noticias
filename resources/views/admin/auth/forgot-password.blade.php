<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recuperar contraseña — Click 21 Noticias</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
    <main class="login-card">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand-mark">C<span>21</span></span>
            <span class="brand-name">CLICK <b>21</b><small>NOTICIAS · CULTURA · CIUDAD</small></span>
        </a>
        <span class="eyebrow">RECUPERAR ACCESO</span>
        <h1>Restablece tu<br><em>contraseña.</em></h1>
        <p>Te enviaremos un enlace seguro a tu correo editorial.</p>
        @if(session('status'))
            <p class="field-success">{{ session('status') }}</p>
        @endif
        <form action="{{ route('admin.password.email') }}" method="post" class="editor-form login-form">
            @csrf
            <label for="email">Correo electrónico</label>
            <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required autofocus>
            @error('email')<span class="field-error">{{ $message }}</span>@enderror
            <button class="button button-red" type="submit">Enviar enlace</button>
        </form>
        <a class="back-home" href="{{ route('admin.login') }}">Volver al acceso editorial</a>
    </main>
</body>
</html>
