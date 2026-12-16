<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\ContestController;
use App\Http\Controllers\Admin\NewsletterSubscriberController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PublicContestController;
use App\Http\Controllers\PublicNewsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicNewsController::class, 'home'])->name('home');
Route::get('/actualizaciones/portada', [PublicNewsController::class, 'homeUpdates'])->name('news.home-updates');
Route::get('/sitemap.xml', [PublicNewsController::class, 'sitemap'])->name('news.sitemap');
Route::get('/rss.xml', [PublicNewsController::class, 'rss'])->name('news.rss');
Route::get('/robots.txt', function () {
    $robots = file_get_contents(public_path('robots.txt')) ?: '';

    return response($robots, 200)
        ->header('Content-Type', 'text/plain; charset=UTF-8');
})->name('robots');
Route::get('/buscar', [PublicNewsController::class, 'search'])->name('news.search');
Route::get('/reportajes', [PublicNewsController::class, 'reportajes'])->name('news.reportajes');
Route::get('/concursos', [PublicContestController::class, 'index'])->name('contests.index');
Route::get('/concursos/historial', [PublicContestController::class, 'history'])->name('contests.history');
Route::get('/concursos/{slug}', [PublicContestController::class, 'show'])->name('contests.show');
Route::post('/concursos/{slug}/registrar', [PublicContestController::class, 'register'])
    ->middleware('throttle:10,1')
    ->name('contests.register');
Route::get('/noticias/{slug}', [PublicNewsController::class, 'article'])->name('news.article');
Route::post('/newsletter', [NewsletterController::class, 'store'])
    ->middleware('throttle:5,10,newsletter-signup')
    ->name('newsletter.store');
Route::get('/newsletter/confirmar/{subscriber}', [NewsletterController::class, 'confirm'])
    ->middleware('signed')
    ->name('newsletter.confirm');
Route::get('/newsletter/baja/{subscriber}', [NewsletterController::class, 'unsubscribe'])
    ->middleware('signed')
    ->name('newsletter.unsubscribe');

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('admin.login.store');
    Route::get('/admin/recuperar', [AuthController::class, 'createPasswordReset'])->name('admin.password.request');
    Route::post('/admin/recuperar', [AuthController::class, 'sendPasswordReset'])
        ->middleware('throttle:3,1')
        ->name('admin.password.email');
    Route::get('/admin/restablecer/{token}', [AuthController::class, 'createNewPassword'])->name('admin.password.reset');
    Route::post('/admin/restablecer', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('admin.password.update');
});

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/articulos/crear', [AdminController::class, 'createArticle'])->name('articles.create');
    Route::post('/articulos', [AdminController::class, 'storeArticle'])->name('articles.store');
    Route::get('/articulos/{article}/editar', [AdminController::class, 'editArticle'])->name('articles.edit');
    Route::get('/articulos/{article}/previsualizar', [AdminController::class, 'previewArticle'])->name('articles.preview');
    Route::put('/articulos/{article}', [AdminController::class, 'updateArticle'])->name('articles.update');
    Route::delete('/articulos/{article}', [AdminController::class, 'destroyArticle'])->name('articles.destroy');
    Route::middleware('can:manage-editorial')->patch('/articulos/{article}/principal', [AdminController::class, 'featureArticle'])
        ->name('articles.feature');
    Route::patch('/articulos/{article}/estatus', [AdminController::class, 'updateArticleStatus'])
        ->name('articles.status');
    Route::post('/media', [AdminController::class, 'uploadMedia'])->name('media.store');

    Route::middleware('can:manage-editorial')->group(function () {
        Route::get('/organizar', [AdminController::class, 'organize'])->name('organize');
        Route::get('/newsletter', [NewsletterSubscriberController::class, 'index'])->name('newsletter.index');
        Route::get('/newsletter/articulos', [NewsletterSubscriberController::class, 'articles'])->name('newsletter.articles');
        Route::post('/newsletter/enviar', [NewsletterSubscriberController::class, 'send'])
            ->middleware('throttle:2,60,newsletter-broadcast')
            ->name('newsletter.send');
        Route::delete('/newsletter/{subscriber}', [NewsletterSubscriberController::class, 'destroy'])
            ->name('newsletter.destroy');
        Route::post('/organizar', [AdminController::class, 'saveOrganization'])->name('organize.save');
        Route::post('/secciones', [AdminController::class, 'storeSection'])->name('sections.store');
        Route::put('/secciones/{section}', [AdminController::class, 'updateSection'])->name('sections.update');
        Route::delete('/secciones/{section}', [AdminController::class, 'destroySection'])->name('sections.destroy');
        Route::get('/banners', [BannerController::class, 'index'])->name('banners.index');
        Route::get('/banners/crear', [BannerController::class, 'create'])->name('banners.create');
        Route::post('/banners', [BannerController::class, 'store'])->name('banners.store');
        Route::get('/banners/{banner}/editar', [BannerController::class, 'edit'])->name('banners.edit');
        Route::put('/banners/{banner}', [BannerController::class, 'update'])->name('banners.update');
        Route::patch('/banners/{banner}/estatus', [BannerController::class, 'toggleStatus'])->name('banners.status');
        Route::post('/banners/posiciones', [BannerController::class, 'savePositions'])->name('banners.positions');
        Route::delete('/banners/{banner}', [BannerController::class, 'destroy'])->name('banners.destroy');

        Route::get('/concursos', [ContestController::class, 'index'])->name('contests.index');
        Route::get('/concursos/crear', [ContestController::class, 'create'])->name('contests.create');
        Route::post('/concursos', [ContestController::class, 'store'])->name('contests.store');
        Route::get('/concursos/{contest}/editar', [ContestController::class, 'edit'])->name('contests.edit');
        Route::put('/concursos/{contest}', [ContestController::class, 'update'])->name('contests.update');
        Route::patch('/concursos/{contest}/estatus', [ContestController::class, 'toggleStatus'])->name('contests.status');
        Route::get('/concursos/{contest}/sorteo', [ContestController::class, 'draw'])->name('contests.draw');
        Route::post('/concursos/{contest}/sorteo', [ContestController::class, 'storeWinner'])->name('contests.winner');
        Route::post('/concursos/{contest}/cerrar', [ContestController::class, 'closeContest'])->name('contests.close');
        Route::delete('/concursos/{contest}/sorteo', [ContestController::class, 'resetWinner'])->name('contests.reset');
        Route::delete('/concursos/{contest}/participantes/{entry}', [ContestController::class, 'destroyEntry'])->name('contests.entries.destroy');
        Route::delete('/concursos/{contest}', [ContestController::class, 'destroy'])->name('contests.destroy');
        Route::put('/categorias/{category}', [AdminController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categorias/{category}', [AdminController::class, 'destroyCategory'])->name('categories.destroy');
    });

    Route::middleware('can:manage-users')->group(function () {
        Route::get('/configuracion', [SiteSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/configuracion', [SiteSettingController::class, 'update'])->name('settings.update');
        Route::get('/actividad', [ActivityLogController::class, 'index'])->name('activity.index');
        Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
        Route::get('/usuarios/crear', [UserController::class, 'create'])->name('users.create');
        Route::post('/usuarios', [UserController::class, 'store'])->name('users.store');
        Route::get('/usuarios/{user}/editar', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/usuarios/{user}', [UserController::class, 'update'])->name('users.update');
    });
});

Route::get('/aviso-de-privacidad', [PublicNewsController::class, 'privacy'])->name('legal.privacy');
Route::get('/terminos-y-condiciones', [PublicNewsController::class, 'terms'])->name('legal.terms');

Route::get('/{slug}', [PublicNewsController::class, 'category'])
    ->where('slug', '[a-z0-9-]+')
    ->name('category.show');
