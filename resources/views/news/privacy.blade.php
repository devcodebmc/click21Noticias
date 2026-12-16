@extends('news.layout')

@section('title', 'Aviso de Privacidad — Click 21 Noticias')
@section('meta_description', 'Conoce cómo Click 21 Noticias protege y trata tus datos personales y tu suscripción al boletín.')

@section('content')
    <section class="category-header site-wrap">
        <nav class="breadcrumbs" aria-label="Ruta de navegación">
            <a href="{{ route('home') }}">Inicio</a>
            <span aria-hidden="true">/</span>
            <span>Aviso de Privacidad</span>
        </nav>
        <span class="eyebrow">TRANSPARENCIA EDITORIAL</span>
        <h1>Aviso de <span>Privacidad</span></h1>
        <p>En Click 21 Noticias cuidamos la información que compartes con nosotros. Aquí te explicamos de forma clara qué datos recabamos y para qué los utilizamos.</p>
    </section>

    <article class="legal-content site-wrap">
        <section class="legal-section">
            <h2>1. Responsable del tratamiento</h2>
            <p><strong>Click 21 Noticias</strong> es responsable del uso y protección de los datos personales que nos proporcionas a través de este portal informativo y sus canales digitales.</p>
        </section>

        <section class="legal-section">
            <h2>2. Datos personales que recabamos</h2>
            <p>Para el boletín recabamos tu <strong>correo electrónico</strong>, la fecha de tu consentimiento y el estado de confirmación de la suscripción que solicitas desde el sitio web.</p>
            <p>Para participar en concursos recabamos tu nombre, correo electrónico y el usuario o enlace de un perfil de Facebook o Instagram. Usamos estos datos para gestionar la participación, validar la entrega del premio y avisarte por correo si resultas ganador; participar no te suscribe al boletín.</p>
            <p>En el caso de colaboradores o integrantes de la redacción con acceso al panel editorial, se resguardan nombre, correo electrónico, rol editorial y credenciales cifradas de acceso. Para proteger el panel, también se registra la dirección IP, el navegador y las acciones editoriales importantes realizadas, como cambios de estado o administración de perfiles.</p>
        </section>

        <section class="legal-section">
            <h2>3. Finalidad del uso de tus datos</h2>
            <ul>
                <li>Enviarte el boletín con noticias, crónicas locales y novedades de Click 21 Noticias.</li>
                <li>Confirmar tu suscripción y atender tu solicitud de baja en cualquier momento.</li>
                <li>Gestionar concursos y contactar por correo a las personas ganadoras.</li>
                <li>Mantener la seguridad técnica y el funcionamiento adecuado del sitio.</li>
            </ul>
        </section>

        <section class="legal-section">
            <h2>4. Cancelación y derechos sobre tus datos</h2>
            <p>Puedes darte de baja del boletín en cualquier momento haciendo clic en el enlace incluido al final de cada correo que recibes, o escribiéndonos a <a href="mailto:{{ config('mail.from.address') }}">{{ config('mail.from.address') }}</a> para ejercer tus derechos de acceso, rectificación, cancelación u oposición.</p>
        </section>

        <section class="legal-section">
            <h2>5. Cookies y almacenamiento técnico</h2>
            <p>Utilizamos cookies estrictamente necesarias para el funcionamiento de sesiones, seguridad contra envíos automatizados y preferencias básicas de navegación. No vendemos ni compartimos tu correo electrónico con terceros con fines comerciales.</p>
        </section>

        <section class="legal-section">
            <h2>6. Actualizaciones</h2>
            <p>Cualquier modificación a este Aviso de Privacidad se publicará directamente en esta página. Última actualización: {{ now()->translatedFormat('F \d\e Y') }}.</p>
        </section>
    </article>
@endsection
