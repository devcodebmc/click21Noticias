<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nueva contraseña — Click 21 Noticias</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
    <main class="login-card">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand-mark">C<span>21</span></span>
            <span class="brand-name">CLICK <b>21</b><small>NOTICIAS · CULTURA · CIUDAD</small></span>
        </a>
        <span class="eyebrow">NUEVA CONTRASEÑA</span>
        <h1>Protege tu<br><em>cuenta.</em></h1>
        <form action="{{ route('admin.password.update') }}" method="post" class="editor-form login-form">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label for="email">Correo electrónico</label>
            <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email', $email) }}" required>
            @error('email')<span class="field-error">{{ $message }}</span>@enderror
            <label for="password">Contraseña nueva</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
            @error('password')<span class="field-error">{{ $message }}</span>@enderror
            <label for="password_confirmation">Confirmar contraseña</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
            <button class="button button-red" type="submit">Restablecer contraseña</button>
        </form>
    </main>
</body>
</html>
