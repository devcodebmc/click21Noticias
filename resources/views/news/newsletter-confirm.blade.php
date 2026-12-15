@extends('news.layout')

@section('title', 'Confirmar suscripción — Click 21 Noticias')

@section('content')
    <section class="category-header site-wrap">
        <span class="eyebrow">EL PULSO LOCAL</span>
        @if($alreadyConfirmed)
            <h1>Tu correo ya estaba confirmado.</h1>
            <p>Gracias por acompañarnos. Recibirás nuestras próximas ediciones del boletín.</p>
        @elseif($welcomeMailSent)
            <h1>Tu suscripción quedó confirmada.</h1>
            <p>Te enviamos una edición de bienvenida con historias recientes. Pronto recibirás más noticias de nuestra ciudad.</p>
        @else
            <h1>Tu suscripción quedó confirmada.</h1>
            <p>La confirmación se completó, pero no pudimos enviar el correo de bienvenida. Recibirás nuestras próximas ediciones.</p>
        @endif
        <a class="button button-red" href="{{ route('home') }}">Volver a Click 21</a>
    </section>
@endsection
