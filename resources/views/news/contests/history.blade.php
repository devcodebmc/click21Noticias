@extends('news.layout')

@section('title', 'Historial de concursos | Click 21 Noticias')
@section('meta_description', 'Consulta el historial completo de concursos y sus resultados en Click 21 Noticias.')

@section('content')
    <section class="category-header site-wrap">
        <nav class="breadcrumbs" aria-label="Ruta de navegación">
            <a href="{{ route('home') }}">Inicio</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('contests.index') }}">Concursos</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Historial</span>
        </nav>
        <span class="eyebrow">RESULTADOS</span>
        <h1>Historial de concursos<span>.</span></h1>
        <p>Consulta las dinámicas anteriores y conoce a sus ganadores.</p>
        <a class="text-link contest-history-back-link" href="{{ route('contests.index') }}">Ver concursos disponibles @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</a>
    </section>

    <section class="latest-section site-wrap contest-history-page" aria-label="Historial completo de concursos">
        <ol class="contest-archive-list contest-history-list">
            @forelse($finishedContests as $contest)
                @include('news.contests.partials.archive-item', ['contest' => $contest])
            @empty
                <li class="contest-archive-empty">Aún no hay dinámicas finalizadas.</li>
            @endforelse
        </ol>
        <div class="pagination-wrap">{{ $finishedContests->links() }}</div>
    </section>
@endsection
