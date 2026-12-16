@extends('admin.layout')

@section('title', 'Registro de actividad')

@section('content')
    @php
        $eventLabels = [
            'article.created' => 'Noticia creada',
            'article.updated' => 'Noticia editada',
            'article.scheduled' => 'Noticia programada',
            'article.published' => 'Noticia publicada',
            'article.unpublished' => 'Noticia retirada',
            'article.deleted' => 'Noticia eliminada',
            'article.status_changed' => 'Estado de noticia cambiado',
            'article.featured' => 'Noticia principal actualizada',
            'article.scheduled_feature_activated' => 'Noticia programada como principal',
            'user.created' => 'Perfil creado',
            'user.updated' => 'Perfil actualizado',
            'site.home_polling_updated' => 'Frecuencia de portada actualizada',
        ];
        $propertyLabels = [
            'title' => 'Título',
            'status' => 'Estado',
            'published_at' => 'Fecha de publicación',
            'is_featured' => 'Noticia principal',
            'scheduled_feature' => 'Principal programada',
            'role' => 'Perfil',
            'name' => 'Nombre',
            'email' => 'Correo',
            'interval_seconds' => 'Intervalo en segundos',
        ];
        $formatValue = fn ($value) => is_bool($value)
            ? ($value ? 'Sí' : 'No')
            : (($value === null || $value === '') ? '—' : (string) $value);
        $typeQuery = $type !== '' ? ['tipo' => $type] : [];
    @endphp

    <div class="admin-page-heading">
        <div>
            <span class="eyebrow">SEGURIDAD Y CONTROL EDITORIAL</span>
            <h1>Registro de actividad</h1>
            <p>Busca quién hizo qué y abre cada registro para consultar sus detalles.</p>
        </div>
        <span class="role-badge">{{ number_format($activityLogs->total()) }} {{ $activityLogs->total() === 1 ? 'registro' : 'registros' }}</span>
    </div>

    <section class="admin-panel admin-record-panel activity-panel">
        <div class="panel-heading activity-panel-heading">
            <div>
                <span class="eyebrow">HISTORIAL DEL PANEL</span>
                <h2>Acciones recientes</h2>
            </div>
            <span class="field-hint">Los detalles de red se muestran al desplegar cada acción.</span>
        </div>

        <div class="activity-toolbar">
            <nav class="table-filter-pills activity-filters" aria-label="Filtrar actividad">
                <a class="filter-pill {{ $type === '' ? 'is-active' : '' }}"
                    href="{{ route('admin.activity.index', $search !== '' ? ['q' => $search] : []) }}">Todo</a>
                <a class="filter-pill {{ $type === 'noticias' ? 'is-active' : '' }}"
                    href="{{ route('admin.activity.index', array_merge(['tipo' => 'noticias'], $search !== '' ? ['q' => $search] : [])) }}">Noticias</a>
                <a class="filter-pill {{ $type === 'perfiles' ? 'is-active' : '' }}"
                    href="{{ route('admin.activity.index', array_merge(['tipo' => 'perfiles'], $search !== '' ? ['q' => $search] : [])) }}">Perfiles</a>
                <a class="filter-pill {{ $type === 'configuracion' ? 'is-active' : '' }}"
                    href="{{ route('admin.activity.index', array_merge(['tipo' => 'configuracion'], $search !== '' ? ['q' => $search] : [])) }}">Configuración</a>
            </nav>

            @include('admin.partials.search-form', [
                'action' => route('admin.activity.index'),
                'clearUrl' => route('admin.activity.index', $typeQuery),
                'hiddenInputs' => ['tipo' => $type],
                'inputId' => 'activity-search',
                'label' => 'Buscar en el registro de actividad',
                'placeholder' => 'Persona, acción, noticia o IP',
                'search' => $search,
            ])
        </div>

        @if($activityLogs->isEmpty())
            <div class="empty-admin activity-empty">
                <span class="empty-icon">@include('components.icon', ['name' => 'search', 'size' => 23])</span>
                <h2>{{ $search !== '' || $type !== '' ? 'No encontramos actividad con esos filtros.' : 'Aún no hay acciones registradas.' }}</h2>
                <p>{{ $search !== '' || $type !== '' ? 'Prueba con otro término o cambia el filtro.' : 'Las acciones editoriales importantes aparecerán aquí.' }}</p>
                @if($search !== '' || $type !== '')
                    <a class="button button-outline" href="{{ route('admin.activity.index') }}">Limpiar filtros</a>
                @endif
            </div>
        @else
            <div class="activity-log-list">
                @foreach($activityLogs as $activity)
                    <details class="activity-log-item" name="activity-log">
                        <summary class="activity-log-summary">
                            <span class="activity-log-mark" aria-hidden="true">@include('components.icon', ['name' => 'clock', 'size' => 17])</span>
                            <span class="activity-log-main">
                                <strong>{{ $eventLabels[$activity->event] ?? str_replace(['.', '_'], ' ', ucfirst($activity->event)) }}</strong>
                                <small>
                                    {{ $activity->user?->name ?? 'Sistema' }}
                                    @if($activity->subject_label) <span aria-hidden="true">·</span> {{ $activity->subject_label }}@endif
                                </small>
                            </span>
                            <span class="activity-log-time">
                                <time datetime="{{ $activity->created_at->toAtomString() }}">{{ $activity->created_at->format('d/m/Y · H:i') }}</time>
                            </span>
                            <span class="activity-log-chevron" aria-hidden="true"></span>
                        </summary>
                        <div class="activity-log-details">
                            <div class="activity-detail-item">
                                <span class="eyebrow">RESPONSABLE</span>
                                <strong>{{ $activity->user?->name ?? 'Sistema' }}</strong>
                            </div>
                            <div class="activity-detail-item">
                                <span class="eyebrow">FECHA Y HORA</span>
                                <time datetime="{{ $activity->created_at->toAtomString() }}">{{ $activity->created_at->translatedFormat('d \d\e F \d\e Y, H:i:s') }}</time>
                            </div>
                            <div class="activity-detail-item">
                                <span class="eyebrow">DIRECCIÓN IP</span>
                                <code>{{ $activity->ip_address ?? 'No disponible' }}</code>
                            </div>
                            @if($activity->user_agent)
                                <div class="activity-detail-item activity-user-agent">
                                    <span class="eyebrow">NAVEGADOR</span>
                                    <span>{{ $activity->user_agent }}</span>
                                </div>
                            @endif

                            @if($activity->properties)
                                <div class="activity-change-list">
                                    <span class="eyebrow">CAMBIOS REGISTRADOS</span>
                                    @foreach($activity->properties as $field => $change)
                                        @if(is_array($change) && array_key_exists('to', $change))
                                            <div class="activity-change-row">
                                                <strong>{{ $propertyLabels[$field] ?? str_replace('_', ' ', ucfirst($field)) }}</strong>
                                                <span>{{ $formatValue($change['from'] ?? null) }}</span>
                                                <span class="activity-change-arrow" aria-hidden="true">→</span>
                                                <span>{{ $formatValue($change['to'] ?? null) }}</span>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </details>
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $activityLogs->links() }}</div>
        @endif
    </section>
@endsection
