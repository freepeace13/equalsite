<?php

use App\Contracts\Spider;
use App\Exceptions\Spider\SpiderException;
use App\Http\Controllers\AccessibilityController;
use App\Http\Controllers\Audit\CancelController;
use App\Http\Controllers\Audit\ExportMarkdownController;
use App\Http\Controllers\Audit\IndexController as AuditIndexController;
use App\Http\Controllers\Audit\ProgressController;
use App\Http\Controllers\Audit\ShowController as AuditShowController;
use App\Http\Controllers\Audit\ShowLocalArtifactController;
use App\Http\Controllers\Audit\StoreController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\SecurityTxtController;
use App\Http\Controllers\Sites\IndexController;
use App\Http\Controllers\Sites\ShowController;
use App\Http\Controllers\TermsController;
use Illuminate\Support\Facades\Route;

// The MVP routes — also named 'home' so Fortify logout/redirect targets resolve
Route::get('/', HomeController::class)->name('home');

Route::get('/contact', [ContactController::class, 'edit'])->name('contact.edit');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:contact-form')
    ->name('contact.store');
Route::get('/faq', FaqController::class)->name('faq');
Route::get('/accessibility-statement', AccessibilityController::class)->name('accessibility-statement');
Route::get('/terms', TermsController::class)->name('terms');
Route::get('/privacy-policy', PrivacyController::class)->name('privacy-policy');
Route::get('/security', SecurityController::class)->name('security');
Route::get('/.well-known/security.txt', SecurityTxtController::class)->name('security.txt');

// Intentionally outside the auth group — the signed URL itself (time-bound, tamper-evident)
// is the access control, matching how the s3/B2 temporaryUrl() path works in production.
Route::get('/audit-artifacts/show', ShowLocalArtifactController::class)
    ->name('audit-artifacts.show')
    ->middleware('signed');

Route::get('/healthcheck', function (Spider $spider) {
    try {
        return response()->json($spider->healthcheck());
    } catch (SpiderException $e) {
        return response()->json([
            'ok' => false,
            'error' => $e->getMessage(),
        ], 503);
    }
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/audit', AuditIndexController::class)->name('audit.index');
    Route::get('/sites', IndexController::class)->name('sites.index');
    Route::get('/sites/{domain}', ShowController::class)->name('sites.show');
    Route::post('/audit', StoreController::class)
        ->middleware('throttle:audit-submission')
        ->name('audit.store');
    Route::delete('/audit/{id}', CancelController::class)->name('audit.cancel');
    Route::get('/audit/{id}/progress', ProgressController::class)->name('audit.progress');
    Route::get('/audit/{id}/export-markdown', ExportMarkdownController::class)->name('audit.export-markdown');
    Route::get('/audit/{id}', AuditShowController::class)->name('audit.show');
});
