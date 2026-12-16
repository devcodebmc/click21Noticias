<?php

namespace Tests\Feature;

use App\Mail\ContestWinnerMail;
use App\Mail\NewsletterBroadcastMail;
use App\Mail\NewsletterConfirmationMail;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Category;
use App\Models\Contest;
use App\Models\ContestEntry;
use App\Models\HomepageSection;
use App\Models\NewsletterSubscriber;
use App\Models\SectionBanner;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\LocalContestSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class NewsroomTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_and_category_pages_render_published_news(): void
    {
        $category = Category::create(['name' => 'Seguridad', 'slug' => 'seguridad']);
        $article = $this->publishedArticle($category);

        $this->get('/')
            ->assertOk()
            ->assertSee($article->title)
            ->assertSee('data-live-home', false)
            ->assertSee('data-live-clock', false);

        $this->get('/seguridad')
            ->assertOk()
            ->assertSee($article->title);

        $this->get('/noticias/'.$article->slug)
            ->assertOk()
            ->assertSee($article->title)
            ->assertSee('data-reading-progress', false)
            ->assertSee('data-reading-progress-fill', false)
            ->assertSee('Compartir en Facebook')
            ->assertSee('Compartir en X')
            ->assertSee('Compartir por WhatsApp')
            ->assertSee('data-copy-link-button', false)
            ->assertSee('aria-label="Copiar enlace"', false)
            ->assertDontSee('<script>', false);
    }

    public function test_homepage_live_updates_include_a_scheduled_article_when_it_becomes_public(): void
    {
        $publishAt = now()->addMinutes(10)->startOfMinute();
        $scheduled = Article::create([
            'title' => 'Noticia que se activa mientras lees',
            'slug' => 'noticia-que-se-activa-mientras-lees',
            'body' => '<p>Contenido programado.</p>',
            'status' => 'published',
            'published_at' => $publishAt,
        ]);

        $homeResponse = $this->get(route('home'))->assertOk();
        preg_match('/data-home-version="([a-f0-9]{64})"/', $homeResponse->getContent(), $matches);
        $initialVersion = $matches[1] ?? null;
        $this->assertNotNull($initialVersion);

        $this->get(route('news.home-updates', ['version' => $initialVersion]))
            ->assertNoContent()
            ->assertHeader('cache-control', 'no-store, private');

        $this->travelTo($publishAt);

        $updatedResponse = $this->get(route('news.home-updates', ['version' => $initialVersion]))
            ->assertOk()
            ->assertSee($scheduled->title)
            ->assertHeader('cache-control', 'no-store, private');
        preg_match('/data-home-version="([a-f0-9]{64})"/', $updatedResponse->getContent(), $updatedMatches);
        $updatedVersion = $updatedMatches[1] ?? null;
        $this->assertNotNull($updatedVersion);
        $this->assertNotSame($initialVersion, $updatedVersion);

        $this->get(route('news.home-updates', ['version' => $updatedVersion]))
            ->assertNoContent();
    }

    public function test_homepage_displays_active_lateral_banner_and_its_caption(): void
    {
        $featured = $this->publishedArticle();
        $featured->update(['is_featured' => true]);
        SectionBanner::create([
            'title' => 'Campaña lateral',
            'image_path' => 'banners/cuadrado.webp',
            'placement' => 'home_square',
            'target_url' => 'https://comercio.example.test',
            'is_active' => true,
        ]);
        SectionBanner::create([
            'title' => 'Campaña oculta',
            'image_path' => 'banners/oculta.webp',
            'placement' => 'home_square',
            'is_active' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('PUBLICIDAD LOCAL')
            ->assertSee('Campaña lateral')
            ->assertSee('rel="noopener noreferrer sponsored"', false)
            ->assertSee('class="banner-slot-media home-aside-banner-media"', false)
            ->assertSee('class="banner-slot-title">Campaña lateral</strong>', false)
            ->assertDontSee('Campaña oculta');
    }

    public function test_admin_can_save_a_lateral_homepage_banner_with_its_caption(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $banner = SectionBanner::create([
            'title' => 'Anuncio anterior',
            'image_path' => 'banners/anterior.webp',
            'placement' => 'full_width',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.banners.update', $banner), [
                'title' => 'Anuncio lateral',
                'placement' => 'home_square',
                'homepage_section_id' => '',
                'is_active' => '1',
                'no_expiration' => '1',
            ])
            ->assertRedirect(route('admin.banners.index'));

        $this->assertDatabaseHas('section_banners', [
            'id' => $banner->id,
            'title' => 'Anuncio lateral',
            'placement' => 'home_square',
            'homepage_section_id' => null,
        ]);

        $this->get(route('admin.banners.index'))
            ->assertOk()
            ->assertSee('class="type-pill is-banner-placement"', false);
    }

    public function test_public_contests_keep_finished_results_accessible_and_show_winner_first(): void
    {
        $openContest = Contest::create([
            'title' => 'Concurso vigente',
            'slug' => 'concurso-vigente',
            'sponsor_name' => 'Comercio local',
            'prize' => 'Un premio',
            'is_active' => true,
            'ends_at' => now()->addDays(3),
        ]);
        $preliminaryWinner = ContestEntry::create([
            'contest_id' => $openContest->id,
            'participant_name' => 'Ganador todavía privado',
            'email' => 'preliminar@example.test',
            'facebook_handle' => 'perfil.preliminar',
            'ticket_code' => 'C21-PRELI',
        ]);
        $openContest->update(['winner_entry_id' => $preliminaryWinner->id]);
        $finishedContest = Contest::create([
            'title' => 'Concurso finalizado',
            'slug' => 'concurso-finalizado',
            'sponsor_name' => 'Comercio local',
            'prize' => 'Un premio',
            'is_active' => false,
            'is_closed' => true,
            'ends_at' => now()->subDay(),
            'closed_at' => now()->subHour(),
        ]);
        $winner = ContestEntry::create([
            'contest_id' => $finishedContest->id,
            'participant_name' => 'Ganadora de prueba',
            'email' => 'ganadora@example.test',
            'facebook_handle' => 'ganadora.prueba',
            'social_network' => 'instagram',
            'ticket_code' => 'C21-GANA1',
        ]);
        $finishedContest->update(['winner_entry_id' => $winner->id]);

        $this->get(route('contests.index'))
            ->assertOk()
            ->assertSee($openContest->title)
            ->assertSee($finishedContest->title)
            ->assertSee($winner->participant_name)
            ->assertSee('Instagram: ganadora.prueba')
            ->assertDontSee($preliminaryWinner->participant_name)
            ->assertSee('contest-archive-winner-icon', false)
            ->assertSee('data-contest-history-carousel', false)
            ->assertSee('Ver historial completo')
            ->assertSee('Disponibles ahora')
            ->assertSee('Resultados')
            ->assertDontSee('Concursos activos');

        $openResponse = $this->get(route('contests.show', $openContest->slug))
            ->assertOk()
            ->assertSee('Compartir en Facebook')
            ->assertSee('Compartir en X')
            ->assertSee('Compartir por WhatsApp')
            ->assertSee('data-share-button', false)
            ->assertSee('data-copy-link-button', false)
            ->assertSee('contest-share-section', false)
            ->assertSee('aria-label="Copiar enlace"', false)
            ->assertSee('No necesitas suscribirte al boletín.')
            ->assertDontSee('name="phone"', false)
            ->assertDontSee('contest-winner-feature', false)
            ->assertDontSee($preliminaryWinner->participant_name);

        $this->from(route('contests.show', $openContest->slug))
            ->post(route('contests.register', $openContest->slug), [
                'participant_name' => 'Participante después del sorteo',
                'email' => 'despues-del-sorteo@example.test',
                'social_handle' => '@participante.despues',
                'terms' => '1',
            ])
            ->assertRedirect(route('contests.show', $openContest->slug));
        $this->assertDatabaseHas('contest_entries', ['email' => 'despues-del-sorteo@example.test']);

        $closedResponse = $this->get(route('contests.show', $finishedContest->slug))
            ->assertOk()
            ->assertSee('contest-winner-feature', false)
            ->assertSee($winner->participant_name)
            ->assertSee('Instagram: <strong>ganadora.prueba</strong>', false)
            ->assertSee('ganadora.prueba')
            ->assertSee('contest-closed-box', false)
            ->assertDontSee('contest-share-section', false)
            ->assertDontSee('Compartir en Facebook')
            ->assertDontSee('data-share-button', false)
            ->assertDontSee('data-copy-link-button', false);

        $this->from(route('contests.show', $finishedContest->slug))
            ->post(route('contests.register', $finishedContest->slug), [
                'participant_name' => 'Participante tardío',
                'email' => 'tarde@example.test',
                'social_handle' => '@participante.tardio',
                'terms' => '1',
            ])
            ->assertRedirect(route('contests.show', $finishedContest->slug))
            ->assertSessionHasErrors('contest');
        $this->assertDatabaseMissing('contest_entries', ['email' => 'tarde@example.test']);

        $openHtml = $openResponse->getContent();
        $copyPosition = strpos($openHtml, 'data-copy-link-button');
        $sharePosition = strpos($openHtml, 'data-share-button');
        $openAsidePosition = strpos($openHtml, 'class="contest-register-box"');
        $closedHtml = $closedResponse->getContent();
        $winnerPosition = strpos($closedHtml, 'class="contest-winner-feature"');
        $asidePosition = strpos($closedHtml, 'class="contest-register-box"');
        $closedPosition = strpos($closedHtml, 'contest-closed-box');

        $this->assertIsInt($copyPosition);
        $this->assertIsInt($sharePosition);
        $this->assertIsInt($openAsidePosition);
        $this->assertIsInt($winnerPosition);
        $this->assertIsInt($asidePosition);
        $this->assertIsInt($closedPosition);
        $this->assertLessThan($sharePosition, $copyPosition);
        $this->assertLessThan($openAsidePosition, $sharePosition);
        $this->assertGreaterThan($asidePosition, $winnerPosition);
        $this->assertGreaterThan($closedPosition, $winnerPosition);
    }

    public function test_contest_history_rotates_one_item_at_a_time_and_has_a_separate_paginated_page(): void
    {
        for ($number = 1; $number <= 13; $number++) {
            $closedAt = now()->subDays($number);
            Contest::create([
                'title' => 'Historial de prueba '.$number,
                'slug' => 'historial-prueba-'.$number,
                'sponsor_name' => 'Comercio local',
                'prize' => 'Premio de prueba',
                'is_active' => false,
                'is_closed' => true,
                'ends_at' => $closedAt,
                'closed_at' => $closedAt,
            ]);
        }

        $this->get(route('contests.index'))
            ->assertOk()
            ->assertSee('data-contest-history-carousel', false)
            ->assertSee('data-contest-history-item', false)
            ->assertSee('data-contest-history-toggle', false)
            ->assertSee('Ver historial completo');

        $this->get(route('contests.history'))
            ->assertOk()
            ->assertSee('Historial de concursos')
            ->assertSee('Historial de prueba 1')
            ->assertSee('Historial de prueba 12')
            ->assertDontSee('Historial de prueba 13');

        $this->get(route('contests.history', ['page' => 2]))
            ->assertOk()
            ->assertSee('Historial de prueba 13')
            ->assertDontSee('Historial de prueba 1</strong>', false);
    }

    public function test_contest_registration_is_separate_from_newsletter_and_ticket_can_be_downloaded(): void
    {
        $contest = Contest::create([
            'title' => 'Concurso para guardar',
            'slug' => 'concurso-para-guardar',
            'sponsor_name' => 'Comercio local',
            'prize' => 'Una experiencia para dos',
            'is_active' => true,
        ]);

        $this->from(route('contests.show', $contest->slug))
            ->post(route('contests.register', $contest->slug), [
                'participant_name' => 'Participante Click',
                'email' => 'participante@example.test',
                'social_handle' => 'https://www.instagram.com/participante.click',
                'terms' => '1',
            ])
            ->assertRedirect(route('contests.show', $contest->slug));

        $entry = ContestEntry::where('email', 'participante@example.test')->firstOrFail();
        $this->assertNull($entry->phone);
        $this->assertSame('https://www.instagram.com/participante.click', $entry->facebook_handle);
        $this->assertSame('instagram', $entry->social_network);
        $this->assertDatabaseMissing('newsletter_subscribers', ['email' => $entry->email]);

        $this->get(route('contests.show', $contest->slug))
            ->assertOk()
            ->assertSee('C21-', false)
            ->assertSee('data-ticket-download', false)
            ->assertDontSee('name="social_network"', false)
            ->assertSee('data-ticket-social-label="Instagram"', false)
            ->assertSee('data-ticket-handle="https://www.instagram.com/participante.click"', false)
            ->assertSee('Instagram: <strong>https://www.instagram.com/participante.click</strong>', false)
            ->assertSee('class="button button-outline contest-ticket-download"', false)
            ->assertSee('Descargar')
            ->assertSee('También puedes tomar una captura para guardarlo.')
            ->assertSee('Usaremos este correo para avisarte si resultas ganador.');

        $this->from(route('contests.show', $contest->slug))
            ->post(route('contests.register', $contest->slug), [
                'participant_name' => 'Sin perfil social',
                'email' => 'sin-perfil-social@example.test',
                'terms' => '1',
            ])
            ->assertRedirect(route('contests.show', $contest->slug))
            ->assertSessionHasErrors('social_handle');

        $this->assertDatabaseMissing('contest_entries', ['email' => 'sin-perfil-social@example.test']);
    }

    public function test_contest_winner_is_not_notified_until_closed_and_is_notified_only_once(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $contest = Contest::create([
            'title' => 'Concurso con notificación',
            'slug' => 'concurso-con-notificacion',
            'sponsor_name' => 'Comercio local',
            'prize' => 'Un premio especial',
            'is_active' => true,
        ]);
        $winner = ContestEntry::create([
            'contest_id' => $contest->id,
            'participant_name' => 'Ganador por correo',
            'email' => 'ganador@example.test',
            'facebook_handle' => 'ganador.correo',
            'social_network' => 'instagram',
            'ticket_code' => 'C21-CORREO',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.contests.winner', $contest), ['winner_entry_id' => $winner->id])
            ->assertOk();
        Mail::assertNotSent(ContestWinnerMail::class);

        $this->post(route('admin.contests.close', $contest))
            ->assertRedirect()
            ->assertSessionHas('success', 'Concurso cerrado y ganador notificado por correo.');

        $contest->refresh();
        $this->assertTrue($contest->is_closed);
        $this->assertNotNull($contest->winner_notified_at);
        Mail::assertSent(ContestWinnerMail::class, 1);
        $winnerMail = Mail::sent(ContestWinnerMail::class)->first();
        $this->assertTrue($winnerMail->hasTo('ganador@example.test'));
        $this->assertStringContainsString('Un premio especial', $winnerMail->render());
        $this->assertStringContainsString('ganador.correo', $winnerMail->render());
        $this->assertStringContainsString('Instagram', $winnerMail->render());

        $this->post(route('admin.contests.close', $contest))
            ->assertRedirect()
            ->assertSessionHas('success', 'El concurso ya estaba cerrado y el ganador ya fue notificado.');
        Mail::assertSent(ContestWinnerMail::class, 1);
    }

    public function test_local_contest_seeder_creates_active_contests_with_images_and_idempotent_entries(): void
    {
        $expectedEntries = [
            'concurso-desayuno-cafe-lumbre' => 10,
            'concurso-lecturas-libreria-la-pluma' => 20,
            'concurso-noche-taqueria-el-anden' => 30,
            'concurso-estudio-norte' => 40,
            'concurso-noche-acustica-foro-bruma' => 50,
        ];
        $seeder = app(LocalContestSeeder::class);

        $seeder->run();

        foreach ($expectedEntries as $slug => $entryCount) {
            $contest = Contest::where('slug', $slug)->firstOrFail();

            $this->assertTrue($contest->is_active);
            $this->assertNotEmpty($contest->image_path);
            $this->assertSame($entryCount, $contest->entries()->count());
            $this->assertSame(
                $entryCount,
                $contest->entries()->where('email', 'like', '%@example.test')->count(),
            );
        }

        $this->assertSame(150, ContestEntry::whereHas('contest', fn ($query) => $query->whereIn('slug', array_keys($expectedEntries)))->count());

        $seeder->run();

        $this->assertSame(150, ContestEntry::whereHas('contest', fn ($query) => $query->whereIn('slug', array_keys($expectedEntries)))->count());
    }

    public function test_homepage_does_not_repeat_the_featured_article_in_a_section(): void
    {
        $section = HomepageSection::create(['name' => 'Ciudad', 'slug' => 'ciudad-portada']);
        $article = $this->publishedArticle();
        $article->update(['is_featured' => true]);
        $section->articles()->attach($article->id, ['position' => 0]);

        $response = $this->get('/')->assertOk();

        $this->assertSame(1, substr_count($response->getContent(), $article->title));
    }

    public function test_article_cards_show_the_author_on_home_category_and_search_pages(): void
    {
        $category = Category::create(['name' => 'Seguridad', 'slug' => 'seguridad']);
        $article = $this->publishedArticle($category);
        $article->update(['author_name' => 'Luz Martínez']);

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Por Luz Martínez');

        $this->get('/seguridad')
            ->assertOk()
            ->assertSeeText('Por Luz Martínez');

        $this->get('/buscar')
            ->assertOk()
            ->assertSeeText('Por Luz Martínez');
    }

    public function test_editorial_navigation_returns_logged_in_users_to_the_panel(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);

        $this->actingAs($editor)
            ->get('/')
            ->assertOk()
            ->assertSee(route('admin.dashboard'), false)
            ->assertSee('Ir al panel', false);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<a class="brand" href="'.route('admin.dashboard').'" aria-label="Volver al panel editorial">', false)
            ->assertSee('href="'.route('home').'" target="_blank"', false);
    }

    public function test_news_list_avoids_repeating_status_and_uses_an_icon_for_featured_action(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $article = $this->publishedArticle();

        $this->actingAs($editor)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('role="switch"', false)
            ->assertSee('name="status"', false)
            ->assertDontSee('<select id="status-'.$article->id.'"', false)
            ->assertDontSee('class="status-pill status-published"', false)
            ->assertSee('aria-label="Hacer noticia principal: '.$article->title.'"', false)
            ->assertSee('class="admin-record-card article-record-card"', false)
            ->assertDontSee('<table', false)
            ->assertDontSee('Hacer principal</span>', false);
    }

    public function test_admin_banner_and_user_lists_render_cards_without_tables(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create([
            'name' => 'Colaboradora Click 21',
            'email' => 'colaboradora@click21.test',
            'role' => 'author',
        ]);
        for ($index = 1; $index <= 14; $index++) {
            User::factory()->create(['role' => 'author']);
        }
        SectionBanner::create([
            'title' => 'Campaña local',
            'image_path' => 'banners/campana.jpg',
            'placement' => 'full_width',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('class="admin-record-card user-record-card"', false)
            ->assertSee('Colaboradora Click 21')
            ->assertSeeText('Mostrando 1 a 15 de 16 resultados')
            ->assertSeeText('Anterior')
            ->assertSeeText('Siguiente')
            ->assertDontSeeText('Showing')
            ->assertDontSee('<table', false);

        $this->get(route('admin.banners.index'))
            ->assertOk()
            ->assertSee('class="admin-record-card banner-record-card"', false)
            ->assertSee('Campaña local')
            ->assertDontSee('<table', false);
    }

    public function test_admin_article_search_respects_type_filter(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $matchingArticle = $this->publishedArticle();
        $matchingArticle->update([
            'title' => 'Crónica del centro histórico',
            'slug' => 'cronica-centro-historico',
        ]);
        Article::create([
            'title' => 'Agenda cultural del fin de semana',
            'slug' => 'agenda-cultural-fin-semana',
            'excerpt' => 'Actividades para la comunidad.',
            'body' => '<p>Una agenda local.</p>',
            'status' => 'published',
            'published_at' => now()->subMinutes(30),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['tipo' => 'noticias', 'q' => 'centro']))
            ->assertOk()
            ->assertSee($matchingArticle->title)
            ->assertDontSee('Agenda cultural del fin de semana')
            ->assertSee('name="q"', false)
            ->assertSee('name="tipo" value="noticias"', false);
    }

    public function test_admin_user_and_banner_lists_support_search_and_keep_search_in_pagination(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        for ($index = 1; $index <= 16; $index++) {
            User::factory()->create([
                'name' => 'Equipo buscable '.$index,
                'email' => 'equipo-buscable-'.$index.'@click21.test',
                'role' => 'author',
            ]);
        }
        User::factory()->create([
            'name' => 'Coordinación editorial',
            'email' => 'coordinacion@click21.test',
            'role' => 'editor',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['q' => 'equipo-buscable']))
            ->assertOk()
            ->assertSee('Equipo buscable 1')
            ->assertSee('q=equipo-buscable', false)
            ->assertDontSee('Coordinación editorial');

        SectionBanner::create([
            'title' => 'Campaña primavera',
            'image_path' => 'banners/primavera.jpg',
            'target_url' => 'https://click21.test/campana',
            'placement' => 'full_width',
            'is_active' => true,
        ]);
        SectionBanner::create([
            'title' => 'Aviso de verano',
            'image_path' => 'banners/verano.jpg',
            'placement' => 'full_width',
            'is_active' => true,
        ]);

        $this->get(route('admin.banners.index', ['q' => 'primavera']))
            ->assertOk()
            ->assertSee('Campaña primavera')
            ->assertDontSee('Aviso de verano')
            ->assertSee('name="q"', false);
    }

    public function test_admin_contests_and_newsletter_subscribers_support_search(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Contest::create([
            'title' => 'Desayuno en Café Naranjo',
            'slug' => 'desayuno-cafe-naranjo',
            'sponsor_name' => 'Café Naranjo',
            'prize' => 'Desayuno para dos',
            'is_active' => true,
        ]);
        Contest::create([
            'title' => 'Tarde de cine',
            'slug' => 'tarde-de-cine',
            'sponsor_name' => 'Cine local',
            'prize' => 'Entradas dobles',
            'is_active' => true,
        ]);
        NewsletterSubscriber::create([
            'email' => 'lector@click21.test',
            'consented_at' => now(),
            'subscribed_at' => now(),
            'confirmed_at' => now(),
        ]);
        NewsletterSubscriber::create([
            'email' => 'comunidad@click21.test',
            'consented_at' => now(),
            'subscribed_at' => now(),
            'confirmed_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.contests.index', ['q' => 'Naranjo']))
            ->assertOk()
            ->assertSee('Desayuno en Café Naranjo')
            ->assertDontSee('Tarde de cine');

        $this->get(route('admin.newsletter.index', ['q' => 'lector@']))
            ->assertOk()
            ->assertSee('lector@click21.test')
            ->assertDontSee('comunidad@click21.test')
            ->assertSee('Enviar a 2 suscriptores')
            ->assertSee('name="q"', false);
    }

    public function test_contest_draw_is_mobile_friendly_and_keeps_reset_available_until_closed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $contest = Contest::create([
            'title' => 'Sorteo local',
            'slug' => 'sorteo-local',
            'sponsor_name' => 'Negocio local',
            'prize' => 'Un premio',
            'is_active' => true,
        ]);
        $entry = ContestEntry::create([
            'contest_id' => $contest->id,
            'participant_name' => 'Ana Participante',
            'email' => 'ana@example.test',
            'ticket_code' => 'C21-0001',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.contests.draw', $contest))
            ->assertOk()
            ->assertSee('data-participant-toast', false)
            ->assertSee('Ana Participante')
            ->assertSee('Participante 1 de 1')
            ->assertSee('aria-label="Cerrar concurso definitivamente"', false)
            ->assertSee('aria-label="Reiniciar sorteo, disponible después del primer sorteo"', false)
            ->assertSee('title="Disponible después del primer sorteo" disabled', false)
            ->assertSee('Disponible después del primer sorteo.');

        $contest->update(['winner_entry_id' => $entry->id]);

        $winnerResponse = $this->get(route('admin.contests.draw', $contest))
            ->assertOk()
            ->assertSee('data-reset-draw', false)
            ->assertDontSee('title="Disponible después del primer sorteo" disabled', false)
            ->assertDontSee('Disponible después del primer sorteo.');

        $winnerHtml = $winnerResponse->getContent();
        $this->assertLessThan(
            strpos($winnerHtml, 'class="lever-control-card"'),
            strpos($winnerHtml, 'data-winner-card'),
        );

        $contest->update(['is_closed' => true]);

        $this->get(route('admin.contests.draw', $contest))
            ->assertOk()
            ->assertDontSee('data-reset-draw', false);
    }

    public function test_frontend_shows_only_configured_safe_social_links(): void
    {
        Config::set([
            'socials.instagram' => 'https://instagram.com/click21',
            'socials.youtube' => 'https://youtube.com/@click21',
            'socials.facebook' => 'javascript:alert(1)',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Click 21 en Instagram')
            ->assertSee('Click 21 en Youtube')
            ->assertDontSee('javascript:alert(1)');
    }

    public function test_editor_login_and_admin_routes_require_authentication(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));

        $editor = User::factory()->create(['email' => 'editor@click21.test']);

        $this->post(route('admin.login.store'), [
            'email' => $editor->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/admin')->assertOk()->assertSee('Noticias');
        $this->get(route('admin.articles.create'))
            ->assertOk()
            ->assertSee('data-media-upload')
            ->assertSee('data-image-preview-input')
            ->assertDontSee('name="slug"', false)
            ->assertDontSee('name="new_category_slug"', false)
            ->assertSee('tinymce@7.9.1');
    }

    public function test_editor_can_publish_a_story_with_a_category_tag_and_uploaded_cover(): void
    {
        Storage::fake('public');
        $editor = User::factory()->create();
        $category = Category::create(['name' => 'Cultura', 'slug' => 'cultura']);

        $response = $this->actingAs($editor)->post(route('admin.articles.store'), [
            'title' => 'Una historia de nuestra ciudad',
            'excerpt' => 'Historias locales contadas desde cerca.',
            'author_name' => 'Luz Martínez',
            'body' => '<p>Una historia <script>alert(1)</script><a href="javascript:alert(1)" onclick="alert(1)">segura</a>.</p><img src="/storage/articles/content/mercado.webp" alt="El mercado">',
            'category_id' => $category->id,
            'tags' => 'comunidad, cultura',
            'image' => UploadedFile::fake()->image('historia.jpg'),
            'image_alt' => 'Una escena del barrio',
            'status' => 'published',
            'is_featured' => '1',
        ]);

        $article = Article::where('slug', 'una-historia-de-nuestra-ciudad')->firstOrFail();

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertSame('published', $article->status);
        $this->assertSame('una-historia-de-nuestra-ciudad', $article->slug);
        $this->assertSame($category->id, $article->category_id);
        $this->assertTrue($article->is_featured);
        $this->assertStringNotContainsString('<script', $article->body);
        $this->assertStringNotContainsString('javascript:', $article->body);
        $this->assertStringContainsString('loading="lazy"', $article->body);
        $this->assertStringContainsString('decoding="async"', $article->body);
        $this->assertCount(2, $article->tags);
        Storage::disk('public')->assertExists($article->featured_image);

        $this->get('/noticias/'.$article->slug)
            ->assertOk()
            ->assertSeeText('Por Luz Martínez')
            ->assertSeeText('Una historia segura')
            ->assertSee('loading="lazy"', false)
            ->assertSee('fetchpriority="high"', false);
    }

    public function test_authors_can_only_save_their_own_stories_as_drafts(): void
    {
        $author = User::factory()->create(['role' => 'author']);

        $this->actingAs($author)->post(route('admin.articles.store'), [
            'title' => 'Historia en revisión',
            'slug' => 'historia-en-revision',
            'author_name' => 'Ana Torres',
            'body' => '<p>Texto enviado a edición.</p>',
            'status' => 'published',
            'is_featured' => '1',
        ])->assertRedirect(route('admin.dashboard'));

        $article = Article::where('slug', 'historia-en-revision')->firstOrFail();
        $this->assertSame($author->id, $article->user_id);
        $this->assertSame('Ana Torres', $article->author_name);
        $this->assertSame('draft', $article->status);
        $this->assertFalse($article->is_featured);
        $this->assertNull($article->published_at);

        $this->actingAs($author)
            ->get(route('admin.articles.edit', $article))
            ->assertOk()
            ->assertSeeText('Tus notas se guardan como borrador');

        $otherArticle = $this->publishedArticle();
        $this->actingAs($author)
            ->get(route('admin.articles.edit', $otherArticle))
            ->assertForbidden();
    }

    public function test_article_urls_are_generated_from_titles_and_remain_unique(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $payload = [
            'title' => 'Título de prueba en Monterrey',
            'author_name' => 'Redacción',
            'body' => '<p>Contenido editorial.</p>',
            'status' => 'published',
        ];

        $this->actingAs($editor)->post(route('admin.articles.store'), $payload)->assertRedirect();
        $this->actingAs($editor)->post(route('admin.articles.store'), $payload)->assertRedirect();

        $this->assertDatabaseHas('articles', ['slug' => 'titulo-de-prueba-en-monterrey']);
        $this->assertDatabaseHas('articles', ['slug' => 'titulo-de-prueba-en-monterrey-2']);
    }

    public function test_category_page_urls_are_generated_from_names_and_remain_unique(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $payload = [
            'title' => 'Una noticia de prueba',
            'body' => '<p>Contenido editorial.</p>',
            'status' => 'draft',
            'new_category_name' => 'Cultura y comunidad',
        ];

        $this->actingAs($editor)->post(route('admin.articles.store'), $payload)->assertRedirect();
        $payload['title'] = 'Otra noticia de prueba';
        $this->actingAs($editor)->post(route('admin.articles.store'), $payload)->assertRedirect();

        $this->assertDatabaseHas('categories', ['name' => 'Cultura y comunidad', 'slug' => 'cultura-y-comunidad']);
        $this->assertDatabaseHas('categories', ['name' => 'Cultura y comunidad', 'slug' => 'cultura-y-comunidad-2']);
    }

    public function test_homepage_section_identifiers_are_generated_and_unique_from_names(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);

        $this->actingAs($editor)
            ->post(route('admin.sections.store'), ['name' => 'Agenda cultural'])
            ->assertRedirect();
        $this->actingAs($editor)
            ->post(route('admin.sections.store'), ['name' => 'Agenda cultural'])
            ->assertRedirect();

        $this->assertDatabaseHas('homepage_sections', ['name' => 'Agenda cultural', 'slug' => 'agenda-cultural']);
        $this->assertDatabaseHas('homepage_sections', ['name' => 'Agenda cultural', 'slug' => 'agenda-cultural-2']);

        $section = HomepageSection::where('slug', 'agenda-cultural-2')->firstOrFail();
        $this->actingAs($editor)
            ->put(route('admin.sections.update', $section), ['name' => 'Música local', 'is_active' => '1'])
            ->assertRedirect();

        $this->assertSame('musica-local', $section->fresh()->slug);
    }

    public function test_status_managers_can_only_change_publication_status(): void
    {
        $manager = User::factory()->create(['role' => 'status_manager']);
        $article = $this->publishedArticle();

        $this->actingAs($manager)
            ->patch(route('admin.articles.status', $article), ['status' => 'draft'])
            ->assertRedirect();
        $this->assertSame('draft', $article->fresh()->status);
        $this->assertNull($article->fresh()->published_at);

        $this->get(route('admin.articles.edit', $article))->assertForbidden();
        $this->get(route('admin.organize'))->assertForbidden();
        $this->put(route('admin.articles.update', $article), [
            'title' => 'No autorizado',
        ])->assertForbidden();
    }

    public function test_administrators_can_create_team_profiles_and_keep_an_admin_account(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);

        $this->actingAs($administrator)
            ->post(route('admin.users.store'), [
                'name' => 'Ana Escritora',
                'email' => 'ana@click21.test',
                'role' => 'author',
                'password' => 'una-clave-segura-123',
                'password_confirmation' => 'una-clave-segura-123',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'ana@click21.test',
            'role' => 'author',
        ]);

        $editor = User::factory()->create(['role' => 'editor']);
        $this->actingAs($editor)->get(route('admin.users.index'))->assertForbidden();

        $this->actingAs($administrator)->put(route('admin.users.update', $administrator), [
            'name' => $administrator->name,
            'email' => $administrator->email,
            'role' => 'author',
        ])->assertSessionHasErrors('role');

        $this->assertSame('admin', $administrator->fresh()->role);
    }

    public function test_editor_can_assign_a_published_story_to_a_homepage_section(): void
    {
        $editor = User::factory()->create();
        $section = HomepageSection::create(['name' => 'Cultura local', 'slug' => 'cultura-local']);
        $article = $this->publishedArticle();
        $section->articles()->attach($article->id, ['position' => 0]);
        $featuredArticle = Article::create([
            'title' => 'La noticia principal de ejemplo',
            'slug' => 'noticia-principal-de-ejemplo',
            'body' => '<p>La noticia principal.</p>',
            'featured_image' => 'https://example.com/portada.jpg',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        $organizeResponse = $this->actingAs($editor)
            ->get(route('admin.organize'))
            ->assertOk()
            ->assertSee('Portada y secciones')
            ->assertSee('Gestionar secciones de portada')
            ->assertSee('Páginas del sitio')
            ->assertDontSee('name="slug"', false)
            ->assertSee('data-featured-image', false)
            ->assertSee('src="https://example.com/portada.jpg"', false)
            ->assertSee('aria-label="Hacer principal: Una historia cercana"', false);
        $this->assertSame(1, substr_count($organizeResponse->getContent(), 'class="admin-panel section-manager"'));
        $this->assertSame(2, substr_count($organizeResponse->getContent(), 'data-feature-for="'.$article->id.'"'));

        $this->actingAs($editor)
            ->postJson(route('admin.organize.save'), [
                'sections' => [
                    ['id' => $section->id, 'articles' => [$article->id]],
                ],
                'featured_article_id' => $featuredArticle->id,
            ])
            ->assertOk()
            ->assertJsonPath('message', 'La portada se actualizó correctamente.');

        $this->assertDatabaseHas('homepage_section_article', [
            'homepage_section_id' => $section->id,
            'article_id' => $article->id,
            'position' => 0,
        ]);
        $this->assertFalse($article->fresh()->is_featured);
        $this->assertTrue($featuredArticle->fresh()->is_featured);
    }

    public function test_featured_story_cannot_be_added_to_a_regular_homepage_section(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $section = HomepageSection::create(['name' => 'Ciudad', 'slug' => 'ciudad-portada']);
        $article = $this->publishedArticle();

        $this->actingAs($editor)
            ->postJson(route('admin.organize.save'), [
                'sections' => [
                    ['id' => $section->id, 'articles' => [$article->id]],
                ],
                'featured_article_id' => $article->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('featured_article_id');
    }

    public function test_editor_can_choose_one_published_featured_story_from_the_news_list(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $currentFeatured = $this->publishedArticle();
        $currentFeatured->update(['is_featured' => true]);
        $section = HomepageSection::create(['name' => 'Cultura', 'slug' => 'cultura-portada']);
        $candidate = Article::create([
            'title' => 'Una historia para destacar',
            'slug' => 'una-historia-para-destacar',
            'body' => '<p>Una noticia local.</p>',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);
        $section->articles()->attach($candidate->id, ['position' => 0]);

        $this->actingAs($editor)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Hacer noticia principal: Una historia para destacar');

        $this->from(route('admin.dashboard'))
            ->patch(route('admin.articles.feature', $candidate))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        $this->assertFalse($currentFeatured->fresh()->is_featured);
        $this->assertTrue($candidate->fresh()->is_featured);
        $this->assertSame(1, Article::where('is_featured', true)->count());
        $this->assertDatabaseMissing('homepage_section_article', [
            'homepage_section_id' => $section->id,
            'article_id' => $candidate->id,
        ]);

        $draft = Article::create([
            'title' => 'Un borrador sin publicar',
            'slug' => 'un-borrador-sin-publicar',
            'body' => '<p>En revisión.</p>',
            'status' => 'draft',
        ]);

        $this->from(route('admin.dashboard'))
            ->patch(route('admin.articles.feature', $draft))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('article');

        $this->assertTrue($candidate->fresh()->is_featured);
        $this->assertFalse($draft->fresh()->is_featured);
    }

    public function test_category_page_url_updates_automatically_when_renamed(): void
    {
        $editor = User::factory()->create();
        $category = Category::create(['name' => 'Seguridad', 'slug' => 'seguridad']);
        $this->publishedArticle($category);

        $this->actingAs($editor)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Seguridad local',
                'description' => 'Historias de nuestra comunidad.',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->get('/seguridad-local')
            ->assertOk()
            ->assertSee('Seguridad local')
            ->assertSee('Una historia cercana');

        $this->get('/seguridad')
            ->assertStatus(301)
            ->assertRedirect('/seguridad-local');
    }

    public function test_old_article_slug_redirects_after_an_editor_changes_it(): void
    {
        $editor = User::factory()->create();
        $article = $this->publishedArticle();

        $this->actingAs($editor)
            ->put(route('admin.articles.update', $article), [
                'title' => 'Una historia cercana, actualizada',
                'excerpt' => 'Una historia para la comunidad.',
                'body' => '<p>La noticia actualizada.</p>',
                'status' => 'published',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $this->get('/noticias/una-historia-cercana')
            ->assertStatus(301)
            ->assertRedirect('/noticias/una-historia-cercana-actualizada');
    }

    public function test_newsletter_signups_require_consent_and_can_be_managed_by_an_editor(): void
    {
        Mail::fake();

        $this->withSession(['newsletter_status' => 'Mensaje de prueba'])
            ->get('/')
            ->assertOk()
            ->assertSee('<div hidden data-nice-alert="success"', false)
            ->assertSee('data-nice-alert-text="Mensaje de prueba"', false)
            ->assertDontSee('newsletter-feedback', false);

        $this->from('/')
            ->post(route('newsletter.store'), [
                'email' => 'lectora@example.com',
            ])
            ->assertRedirect('/')
            ->assertSessionHasErrors('consent');

        $this->from('/')
            ->post(route('newsletter.store'), [
                'email' => 'Lectora@example.com',
                'consent' => '1',
            ])
            ->assertRedirect('/')
            ->assertSessionHas('newsletter_status');

        $this->assertDatabaseHas('newsletter_subscribers', [
            'email' => 'lectora@example.com',
            'confirmed_at' => null,
        ]);

        $this->post(route('newsletter.store'), [
            'email' => 'lectora@example.com',
            'consent' => '1',
        ])->assertSessionHas('newsletter_status', 'Ya te enviamos un enlace de confirmación. Revisa tu correo o la carpeta de spam.');

        $this->assertDatabaseCount('newsletter_subscribers', 1);
        Mail::assertSent(NewsletterConfirmationMail::class, 1);

        $editor = User::factory()->create();
        $subscriber = NewsletterSubscriber::firstOrFail();
        $confirmationMail = Mail::sent(NewsletterConfirmationMail::class)->first();
        $confirmationUrl = $confirmationMail->confirmationUrl;
        $this->assertStringContainsString('Revisar solicitud', $confirmationMail->render());
        $expiredUrl = URL::temporarySignedRoute(
            'newsletter.confirm',
            now()->subMinute(),
            ['subscriber' => $subscriber->id],
        );

        $this->get($expiredUrl)->assertForbidden();

        $this->get($confirmationUrl)
            ->assertOk()
            ->assertSee('Tu suscripción quedó confirmada.');
        $this->assertNotNull($subscriber->fresh()->confirmed_at);
        Mail::assertSent(
            NewsletterBroadcastMail::class,
            fn ($mail) => $mail->hasTo($subscriber->email),
        );
        $welcomeMail = Mail::sent(
            NewsletterBroadcastMail::class,
            fn ($mail) => $mail->hasTo($subscriber->email),
        )->first();
        $this->assertStringContainsString('Tu correo quedó confirmado.', $welcomeMail->render());

        $this->actingAs($editor)
            ->get(route('admin.newsletter.index'))
            ->assertOk()
            ->assertSee($subscriber->email);

        $this->get($confirmationUrl)
            ->assertOk()
            ->assertSee('Tu correo ya estaba confirmado.');
        $this->post(route('newsletter.store'), [
            'email' => 'lectora@example.com',
            'consent' => '1',
        ])->assertSessionHas('newsletter_status', 'Este correo ya está suscrito al boletín.');
        $this->assertSame(
            1,
            Mail::sent(NewsletterBroadcastMail::class)
                ->filter(fn ($mail) => $mail->hasTo($subscriber->email))
                ->count(),
        );

        $this->actingAs($editor)
            ->get(route('admin.newsletter.index'))
            ->assertOk()
            ->assertSee($subscriber->email);

        $this->actingAs($editor)
            ->delete(route('admin.newsletter.destroy', $subscriber))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('newsletter_subscribers', ['email' => $subscriber->email]);
    }

    public function test_newsletter_honeypot_rejects_automated_signups_without_sending_email(): void
    {
        Mail::fake();

        $this->from('/')
            ->post(route('newsletter.store'), [
                'email' => 'bot@example.com',
                'consent' => '1',
                'website' => 'https://bot.example',
            ])
            ->assertRedirect('/')
            ->assertSessionHasErrors('website');

        $this->assertDatabaseMissing('newsletter_subscribers', ['email' => 'bot@example.com']);
        Mail::assertNothingSent();
    }

    public function test_newsletter_signup_is_rate_limited_per_ip(): void
    {
        Mail::fake();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from('/')
                ->post(route('newsletter.store'), [
                    'email' => "lector{$attempt}@example.com",
                    'consent' => '1',
                ])
                ->assertRedirect('/');
        }

        $this->from('/')
            ->post(route('newsletter.store'), [
                'email' => 'lector6@example.com',
                'consent' => '1',
            ])
            ->assertTooManyRequests();

        $this->assertDatabaseCount('newsletter_subscribers', 5);
        Mail::assertSent(NewsletterConfirmationMail::class, 5);
    }

    public function test_newsletter_confirms_sends_broadcast_and_supports_unsubscribe(): void
    {
        Mail::fake();

        $this->post(route('newsletter.store'), [
            'email' => 'nuevo@example.com',
            'consent' => '1',
        ])->assertRedirect();

        Mail::assertSent(NewsletterConfirmationMail::class, fn ($mail) => $mail->hasTo('nuevo@example.com'));

        $subscriber = NewsletterSubscriber::firstOrFail();
        $confirmationUrl = Mail::sent(NewsletterConfirmationMail::class)->first()->confirmationUrl;

        $this->get($confirmationUrl)
            ->assertOk()
            ->assertSee('Tu suscripción quedó confirmada.');
        $this->assertNotNull($subscriber->fresh()->confirmed_at);

        NewsletterSubscriber::create([
            'email' => 'pendiente@example.com',
            'consented_at' => now(),
            'subscribed_at' => now(),
            'confirmation_sent_at' => now(),
        ]);

        $editor = User::factory()->create(['role' => 'editor']);
        $article = $this->publishedArticle();

        $this->actingAs($editor)
            ->get(route('admin.newsletter.articles', ['q' => 'cercana']))
            ->assertOk()
            ->assertJsonFragment(['title' => $article->title]);

        config(['mail.from.address' => 'hola@click21.test']);

        $this->actingAs($editor)
            ->post(route('admin.newsletter.send'), [
                'subject' => 'Prueba editorial',
                'message' => 'Vista previa.',
                'send_mode' => 'test',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(NewsletterBroadcastMail::class, fn ($mail) => $mail->hasTo('hola@click21.test'));

        $this->actingAs($editor)
            ->post(route('admin.newsletter.send'), [
                'subject' => 'Resumen semanal',
                'message' => 'Estas son las noticias de la semana.',
                'article_ids' => [$article->id],
                'send_mode' => 'all',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(NewsletterBroadcastMail::class, fn ($mail) => $mail->hasTo('nuevo@example.com'));
        Mail::assertNotSent(NewsletterBroadcastMail::class, fn ($mail) => $mail->hasTo('pendiente@example.com'));

        $unsubscribeUrl = URL::signedRoute('newsletter.unsubscribe', ['subscriber' => $subscriber->id]);

        $this->get($unsubscribeUrl)
            ->assertRedirect(route('home'))
            ->assertSessionHas('newsletter_status');

        $this->assertDatabaseMissing('newsletter_subscribers', ['id' => $subscriber->id]);
    }

    public function test_login_and_user_profile_forms_render_password_eye_toggle(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('data-password-toggle', false)
            ->assertSee('aria-label="Mostrar contraseña"', false);

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->get(route('admin.users.create'))
            ->assertOk();

        $this->assertSame(2, substr_count($response->getContent(), 'data-password-toggle'));
    }

    public function test_legal_pages_and_custom_404_render_properly(): void
    {
        $this->get(route('legal.privacy'))
            ->assertOk()
            ->assertSee('Aviso de')
            ->assertSee('Privacidad');

        $this->get(route('legal.terms'))
            ->assertOk()
            ->assertSee('Términos y')
            ->assertSee('Condiciones');

        $this->get('/ruta-que-no-existe-404')
            ->assertNotFound()
            ->assertSee('EDICIÓN EXTRAVIADA · ERROR 404');
    }

    public function test_reportajes_can_be_created_with_video_and_viewed_publicly(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);

        $this->actingAs($editor)
            ->post(route('admin.articles.store'), [
                'title' => 'Crónica del mercado local',
                'body' => '<p>Recorrido en video por el mercado.</p>',
                'status' => 'published',
                'is_reportaje' => '1',
                'video_source' => 'url',
                'video_url' => 'https://www.facebook.com/click21/videos/123456789/',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('articles', [
            'title' => 'Crónica del mercado local',
            'is_reportaje' => true,
            'video_source' => 'url',
        ]);

        $this->get(route('news.reportajes'))
            ->assertOk()
            ->assertSee('Crónica del mercado local')
            ->assertSee('VIDEO')
            ->assertSee('loading="lazy"', false);

        $this->get('/noticias/cronica-del-mercado-local')
            ->assertOk()
            ->assertSee('REPORTAJE')
            ->assertSee('facebook.com/plugins/video.php', false);

        $directVideo = Article::create([
            'title' => 'Video del barrio',
            'slug' => 'video-del-barrio',
            'body' => '<p>Video.</p>',
            'status' => 'published',
            'published_at' => now(),
            'video_source' => 'url',
            'video_url' => 'https://videos.example.test/cronica.mp4',
            'featured_image' => 'articles/mercado.webp',
        ]);

        $this->get(route('news.article', $directVideo->slug))
            ->assertOk()
            ->assertSee('preload="none"', false)
            ->assertSee('poster="'.asset('storage/articles/mercado.webp').'"', false);
    }

    public function test_sitemap_rss_and_security_headers_are_available(): void
    {
        $category = Category::create(['name' => 'Ciudad', 'slug' => 'ciudad']);
        $article = $this->publishedArticle($category);

        $this->get(route('news.sitemap'))
            ->assertOk()
            ->assertHeader('content-type', 'application/xml; charset=UTF-8')
            ->assertSee(route('news.article', $article->slug), false);

        $this->get(route('news.rss'))
            ->assertOk()
            ->assertHeader('content-type', 'application/rss+xml; charset=UTF-8')
            ->assertSee($article->title);

        $this->get('/')
            ->assertHeader('x-content-type-options', 'nosniff')
            ->assertHeader('x-frame-options', 'SAMEORIGIN')
            ->assertHeader('referrer-policy', 'strict-origin-when-cross-origin');

        $this->get('/robots.txt')
            ->assertSee('Sitemap: /sitemap.xml');
    }

    public function test_editors_can_preview_drafts_and_password_reset_is_available(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $draft = Article::create([
            'user_id' => $editor->id,
            'title' => 'Nota pendiente',
            'slug' => 'nota-pendiente',
            'body' => '<p>Contenido pendiente de aprobación.</p>',
            'status' => 'draft',
        ]);

        $this->actingAs($editor)
            ->get(route('admin.articles.preview', $draft))
            ->assertOk()
            ->assertSee('Nota pendiente')
            ->assertSee('Contenido pendiente de aprobación.');

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->get(route('admin.password.request'))
            ->assertOk()
            ->assertSee('RECUPERAR ACCESO');

        Notification::fake();
        $this->post(route('admin.password.email'), [
            'email' => $editor->email,
        ])->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo(
            $editor,
            ResetPassword::class,
        );
    }

    public function test_scheduled_articles_remain_hidden_and_become_featured_when_due(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $currentFeatured = $this->publishedArticle();
        $currentFeatured->update(['is_featured' => true]);
        $publishAt = now()->addHours(2)->startOfMinute();

        $this->actingAs($editor)
            ->post(route('admin.articles.store'), [
                'title' => 'Historia programada',
                'body' => '<p>Se publicará más tarde.</p>',
                'status' => 'published',
                'published_at' => $publishAt->format('Y-m-d\TH:i'),
                'is_featured' => '1',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $scheduled = Article::where('slug', 'historia-programada')->firstOrFail();
        $this->assertTrue($scheduled->scheduled_feature);
        $this->assertFalse($scheduled->is_featured);
        $this->assertTrue($currentFeatured->fresh()->is_featured);
        $this->assertDatabaseHas('activity_logs', [
            'event' => 'article.scheduled',
            'subject_id' => $scheduled->id,
            'user_id' => $editor->id,
        ]);
        $this->get(route('news.article', $scheduled->slug))->assertNotFound();

        $this->travelTo($publishAt);
        $this->artisan('articles:activate-scheduled-features')->assertExitCode(0);

        $this->assertTrue($scheduled->fresh()->is_featured);
        $this->assertFalse($scheduled->fresh()->scheduled_feature);
        $this->assertFalse($currentFeatured->fresh()->is_featured);
        $this->get(route('news.article', $scheduled->slug))->assertOk();
    }

    public function test_admin_activity_page_lists_editorial_changes_and_is_admin_only(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);

        $this->actingAs($editor)
            ->post(route('admin.articles.store'), [
                'title' => 'Borrador de auditoría',
                'body' => '<p>Contenido de prueba.</p>',
                'status' => 'draft',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.activity.index'))
            ->assertOk()
            ->assertSee('Registro de actividad')
            ->assertSee('Borrador de auditoría')
            ->assertSee('Noticia creada')
            ->assertSee('<details class="activity-log-item"', false)
            ->assertSee('activity-search', false);

        $this->get(route('admin.activity.index', [
            'tipo' => 'noticias',
            'q' => 'Borrador de auditoría',
        ]))
            ->assertOk()
            ->assertSee('Borrador de auditoría');

        ActivityLog::create([
            'event' => 'article.updated',
            'subject_type' => 'Article',
            'subject_label' => 'Reporte 100% local',
        ]);
        ActivityLog::create([
            'event' => 'article.updated',
            'subject_type' => 'Article',
            'subject_label' => 'Reporte 100x local',
        ]);
        $this->get(route('admin.activity.index', ['q' => '100%']))
            ->assertOk()
            ->assertSee('Reporte 100% local')
            ->assertDontSee('Reporte 100x local');

        $this->get(route('admin.activity.index', ['tipo' => 'perfiles']))
            ->assertOk()
            ->assertSee('No encontramos actividad con esos filtros.');

        $this->actingAs($editor)
            ->get(route('admin.activity.index'))
            ->assertForbidden();

        $this->assertSame(1, ActivityLog::where('event', 'article.created')->count());
    }

    public function test_admin_can_configure_homepage_polling_and_disable_live_updates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Actualizar la portada automáticamente')
            ->assertSee('Cada 5 minutos')
            ->assertSee('role="switch"', false)
            ->assertSee('type="radio"', false)
            ->assertDontSee('<select', false);

        $this->put(route('admin.settings.update'), [
            'home_poll_enabled' => '1',
            'home_poll_interval' => '300',
        ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(300, SiteSetting::homePollInterval());
        $homeResponse = $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-home-poll-interval="300"', false);
        preg_match('/data-home-version="([a-f0-9]{64})"/', $homeResponse->getContent(), $matches);

        $this->get(route('news.home-updates', ['version' => $matches[1]]))
            ->assertNoContent()
            ->assertHeader('x-home-poll-interval', '300');

        $this->put(route('admin.settings.update'), [])->assertRedirect();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('data-live-home', false);

        $this->get(route('news.home-updates', ['version' => str_repeat('a', 64)]))
            ->assertNoContent()
            ->assertHeader('x-home-poll-interval', '0');

        $editor = User::factory()->create(['role' => 'editor']);
        $this->actingAs($editor)
            ->get(route('admin.settings.edit'))
            ->assertForbidden();
    }

    private function publishedArticle(?Category $category = null): Article
    {
        return Article::create([
            'category_id' => $category?->id,
            'title' => 'Una historia cercana',
            'slug' => 'una-historia-cercana',
            'excerpt' => 'Una historia para la comunidad.',
            'body' => '<p>Una noticia local.</p>',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);
    }
}
