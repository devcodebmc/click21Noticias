@extends('admin.layout')

@section('title', 'Registro de actividad')

@section('content')
    <div class="admin-page-heading">
        <div>
            <span class="eyebrow">SEGURIDAD Y CONTROL EDITORIAL</span>
            <h1>Registro de actividad</h1>
            <p>Acciones importantes realizadas en el panel editorial.</p>
        </div>
    </div>

    <section class="admin-panel">
        <div class="admin-record-list">
            @forelse($activityLogs as $activity)
                <article class="admin-record-card">
                    <div class="admin-record-primary">
                        <div class="admin-record-copy">
                            <strong class="admin-record-title">
                                {{ [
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
                                ][$activity->event] ?? str_replace(['.', '_'], ' ', ucfirst($activity->event)) }}
                            </strong>
                            <small>
                                {{ $activity->user?->name ?? 'Sistema' }}
                                @if($activity->subject_label) · {{ $activity->subject_label }}@endif
                            </small>
                            <small>{{ $activity->created_at->format('d/m/Y H:i:s') }} · IP {{ $activity->ip_address ?? 'no disponible' }}</small>
                            @if($activity->properties)
                                <span class="field-hint">
                                    @foreach($activity->properties as $field => $change)
                                        @if(is_array($change) && array_key_exists('to', $change))
                                            {{ $field }}: {{ $change['from'] ?? '—' }} → {{ $change['to'] ?? '—' }}@unless($loop->last) · @endunless
                                        @endif
                                    @endforeach
                                </span>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <p class="empty-note">Aún no hay acciones registradas.</p>
            @endforelse
        </div>
        <div class="pagination-wrap">{{ $activityLogs->links() }}</div>
    </section>
@endsection
