<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Admin\PneduUsersController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Controllers\Analytics\AnalyticsDebugEventController;
use App\Http\Controllers\Analytics\AnalyticsFormAbandonmentController;
use App\Http\Controllers\Analytics\AnalyticsOrderFormFunnelController;
use App\Http\Controllers\Analytics\AnalyticsRevenueController;
use App\Http\Controllers\Analytics\AnalyticsSalesFunnelController;
use App\Http\Controllers\Analytics\AnalyticsSettingsController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\BankStatementImportController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CertificateTemplateController;
use App\Http\Controllers\ClosedTrainingCaseController;
use App\Http\Controllers\CourseCalendarIcsController;
use App\Http\Controllers\CourseLiveController;
use App\Http\Controllers\CoursePriceVariantController;
use App\Http\Controllers\CoursesController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardLiveVisitorsController;
use App\Http\Controllers\DashboardOrdersController;
use App\Http\Controllers\DashboardOrdersStatsController;
use App\Http\Controllers\DebtPaymentReminderCampaignController;
use App\Http\Controllers\EducationController;
use App\Http\Controllers\FormOrdersController;
use App\Http\Controllers\GrowthOS\AiSettingsController as GrowthOsAiSettingsController;
use App\Http\Controllers\GrowthOS\ApprovalController as GrowthOsApprovalController;
use App\Http\Controllers\GrowthOS\DashboardController as GrowthOsDashboardController;
use App\Http\Controllers\GrowthOS\IdeaController as GrowthOsIdeaController;
use App\Http\Controllers\GrowthOS\ProjectController as GrowthOsProjectController;
use App\Http\Controllers\GrowthOS\PromptController as GrowthOsPromptController;
use App\Http\Controllers\GusLookupController;
use App\Http\Controllers\IfirmaController;
use App\Http\Controllers\InstructorsController;
use App\Http\Controllers\MarketingCampaignController;
use App\Http\Controllers\MarketingFunnelController;
use App\Http\Controllers\MarketingHelpController;
use App\Http\Controllers\MarketingSourceTypeController;
use App\Http\Controllers\NODNSzkoleniaController;
use App\Http\Controllers\OnlineCourseEnrollmentController;
use App\Http\Controllers\OnlineCourseLessonController;
use App\Http\Controllers\OnlineCourseMigrationNoticeController;
use App\Http\Controllers\OnlineCourseModuleController;
use App\Http\Controllers\OnlineCourseSalesController;
use App\Http\Controllers\OnlineCoursesController;
use App\Http\Controllers\OnlinePaymentOrderController;
use App\Http\Controllers\OpsReportController;
use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\ProductPriceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PubligoController;
use App\Http\Controllers\RSPOController;
use App\Http\Controllers\RSPOImportController;
use App\Http\Controllers\SendyController;
use App\Http\Controllers\Settings\PneduPurchasesController;
use App\Http\Controllers\Settings\SurveySettingsController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\SurveyImportController;
use App\Http\Controllers\SurveyTemplateController;
use App\Http\Controllers\SurveyTestimonialController;
use App\Http\Controllers\TrainingOfferController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\UserPreferencesController;
use App\Http\Controllers\WebhookPubligoController;
use App\Http\Controllers\ZamowieniaController;
use App\Http\Controllers\ZamowieniaProdController;
use Illuminate\Support\Facades\Route;

Route::get('/kalendarz/szkolenie/{course}.ics', CourseCalendarIcsController::class)
    ->middleware('signed')
    ->name('courses.calendar-ics')
    ->whereNumber('course');

Route::middleware(['auth', 'check.user.status'])->group(function () {
    Route::get('/', [DashboardOrdersController::class, 'index'])->name('dashboard');
    Route::redirect('/dashboard', '/');
    Route::redirect('/dashboard/zamowienia', '/');

    Route::middleware('growth_os.access')->prefix('growth')->name('growth.')->group(function () {
        Route::post('/ai/limit/reset', [GrowthOsProjectController::class, 'resetAiDailyLimit'])
            ->name('ai.limit.reset');
        Route::get('/', GrowthOsDashboardController::class)->name('dashboard');
        Route::get('/ai-settings', [GrowthOsAiSettingsController::class, 'edit'])->name('ai-settings.edit');
        Route::put('/ai-settings', [GrowthOsAiSettingsController::class, 'update'])->name('ai-settings.update');
        Route::post('/ai-settings/restore', [GrowthOsAiSettingsController::class, 'restoreRecommended'])->name('ai-settings.restore');
        Route::put('/prompts/{key}', [GrowthOsPromptController::class, 'update'])
            ->where('key', '[a-z0-9\-]+')
            ->name('prompts.update');
        Route::delete('/prompts/{key}', [GrowthOsPromptController::class, 'reset'])
            ->where('key', '[a-z0-9\-]+')
            ->name('prompts.reset');
        Route::get('/projects', [GrowthOsProjectController::class, 'index'])->name('projects.index');
        Route::get('/projects/create', [GrowthOsProjectController::class, 'create'])->name('projects.create');
        Route::post('/projects', [GrowthOsProjectController::class, 'store'])->name('projects.store');
        Route::post('/projects/direction-planning', [GrowthOsProjectController::class, 'planDirection'])
            ->middleware('throttle:growth-ai')
            ->name('projects.direction-planning');
        Route::post('/projects/{campaign}/open', [GrowthOsProjectController::class, 'open'])
            ->whereNumber('campaign')
            ->name('projects.open');
        Route::delete('/projects/{campaign}', [GrowthOsProjectController::class, 'destroy'])
            ->whereNumber('campaign')
            ->name('projects.destroy');
        Route::get('/projects/{project}', [GrowthOsProjectController::class, 'show'])->name('projects.show');
        Route::get('/projects/{project}/chatgpt-pdf', [GrowthOsProjectController::class, 'exportProjectChatgptPdf'])
            ->name('projects.chatgpt-pdf');
        Route::put('/projects/{project}/host', [GrowthOsProjectController::class, 'updateHost'])->name('projects.host.update');
        Route::put('/projects/{project}/schedule', [GrowthOsProjectController::class, 'updateSchedule'])->name('projects.schedule.update');
        Route::put('/projects/{project}/links', [GrowthOsProjectController::class, 'updateLinks'])->name('projects.links.update');
        Route::post('/projects/{project}/steps/{step}', [GrowthOsProjectController::class, 'completeStep'])->name('projects.steps.complete');
        Route::post('/projects/{project}/steps/{step}/reopen', [GrowthOsProjectController::class, 'reopenStep'])->name('projects.steps.reopen');
        Route::put('/projects/{project}/direction', [GrowthOsProjectController::class, 'updateDirection'])->name('projects.direction.update');
        Route::post('/projects/{project}/direction/ai', [GrowthOsProjectController::class, 'reviseDirection'])
            ->middleware('throttle:growth-ai')
            ->name('projects.direction.ai');
        Route::post('/projects/{project}/direction/ai/apply', [GrowthOsProjectController::class, 'applyDirectionAi'])->name('projects.direction.ai.apply');
        Route::post('/projects/{project}/direction/ai/reject', [GrowthOsProjectController::class, 'rejectDirectionAi'])->name('projects.direction.ai.reject');
        Route::put('/projects/{project}/concept', [GrowthOsProjectController::class, 'updateConcept'])->name('projects.concept.update');
        Route::post('/projects/{project}/concept/ai', [GrowthOsProjectController::class, 'requestConceptAi'])
            ->middleware('throttle:growth-ai')
            ->name('projects.concept.ai');
        Route::post('/projects/{project}/concept/ai/apply', [GrowthOsProjectController::class, 'applyConceptAi'])->name('projects.concept.ai.apply');
        Route::post('/projects/{project}/concept/ai/reject', [GrowthOsProjectController::class, 'rejectConceptAi'])->name('projects.concept.ai.reject');
        Route::post('/projects/{project}/tasks/{taskKey}', [GrowthOsProjectController::class, 'updateOperationalTask'])->name('projects.tasks.update');
        Route::get('/projects/{project}/materials/{material}', [GrowthOsProjectController::class, 'material'])->name('projects.materials.show');
        Route::post('/projects/{project}/materials/{material}/status', [GrowthOsProjectController::class, 'updateMaterialStatus'])->name('projects.materials.status');
        Route::get('/projects/{project}/materials/{material}/ai/chatgpt-pdf', [GrowthOsProjectController::class, 'exportMaterialAiPdf'])
            ->name('projects.materials.ai.chatgpt-pdf');
        Route::post('/projects/{project}/materials/{material}/ai', [GrowthOsProjectController::class, 'requestMaterialAi'])
            ->middleware('throttle:growth-ai')
            ->name('projects.materials.ai');
        Route::post('/projects/{project}/materials/{material}/ai/apply', [GrowthOsProjectController::class, 'applyMaterialAi'])->name('projects.materials.ai.apply');
        Route::post('/projects/{project}/materials/{material}/ai/reject', [GrowthOsProjectController::class, 'rejectMaterialAi'])->name('projects.materials.ai.reject');
        Route::post('/projects/{project}/materials/{material}/versions/{version}/restore', [GrowthOsProjectController::class, 'restoreMaterialVersion'])
            ->whereNumber('version')
            ->name('projects.materials.versions.restore');
        Route::post('/projects/{project}/materials/{material}/sponsor-logo', [GrowthOsProjectController::class, 'storeSponsorLogo'])
            ->name('projects.materials.sponsor-logo.store');
        Route::delete('/projects/{project}/materials/{material}/sponsor-logo', [GrowthOsProjectController::class, 'deleteSponsorLogo'])
            ->name('projects.materials.sponsor-logo.delete');
        Route::get('/projects/{project}/materials/{material}/sponsor-logo', [GrowthOsProjectController::class, 'showSponsorLogo'])
            ->name('projects.materials.sponsor-logo.show');
        Route::post('/projects/{project}/materials/{material}/images', [GrowthOsProjectController::class, 'generateMaterialImage'])
            ->middleware('throttle:growth-ai')
            ->name('projects.materials.images.generate');
        Route::post('/projects/{project}/materials/{material}/images/description/ai', [GrowthOsProjectController::class, 'requestImageDescriptionAi'])
            ->middleware('throttle:growth-ai')
            ->name('projects.materials.images.description.ai');
        Route::post('/projects/{project}/materials/{material}/images/description/ai/apply', [GrowthOsProjectController::class, 'applyImageDescriptionAi'])
            ->name('projects.materials.images.description.ai.apply');
        Route::post('/projects/{project}/materials/{material}/images/description/ai/reject', [GrowthOsProjectController::class, 'rejectImageDescriptionAi'])
            ->name('projects.materials.images.description.ai.reject');
        Route::get('/projects/{project}/materials/{material}/images/{image}', [GrowthOsProjectController::class, 'showMaterialImage'])
            ->whereNumber('image')
            ->name('projects.materials.images.show');
        Route::post('/projects/{project}/materials/{material}/images/limit/reset', [GrowthOsProjectController::class, 'resetMaterialImageLimit'])
            ->name('projects.materials.images.limit.reset');
        Route::post('/projects/{project}/materials/{material}/images/{image}/revise', [GrowthOsProjectController::class, 'reviseMaterialImage'])
            ->whereNumber('image')
            ->middleware('throttle:growth-ai')
            ->name('projects.materials.images.revise');
        Route::post('/projects/{project}/materials/{material}/images/{image}/square', [GrowthOsProjectController::class, 'adaptMaterialImageToSquare'])
            ->whereNumber('image')
            ->middleware('throttle:growth-ai')
            ->name('projects.materials.images.square');
        Route::post('/projects/{project}/materials/{material}/images/{image}/select', [GrowthOsProjectController::class, 'selectMaterialImage'])
            ->whereNumber('image')
            ->name('projects.materials.images.select');
        Route::delete('/projects/{project}/materials/{material}/images/{image}', [GrowthOsProjectController::class, 'deleteMaterialImage'])
            ->whereNumber('image')
            ->name('projects.materials.images.delete');
        Route::get('/ideas', [GrowthOsIdeaController::class, 'index'])->name('ideas.index');
        Route::get('/inbox', [GrowthOsApprovalController::class, 'index'])->name('inbox.index');
    });

    Route::get('/dashboard/ankiety', [DashboardController::class, 'index'])->name('dashboard.surveys');
    Route::post('/dashboard/ankiety/refresh', [DashboardController::class, 'refresh'])->name('dashboard.surveys.refresh');

    Route::get('/api/dashboard/live-visitors', DashboardLiveVisitorsController::class)
        ->name('api.dashboard.live-visitors');

    Route::get('/api/dashboard/orders-stats', DashboardOrdersStatsController::class)
        ->name('api.dashboard.orders-stats');

    // User Preferences API
    Route::prefix('api/user')->name('api.user.')->group(function () {
        Route::get('preferences', [UserPreferencesController::class, 'get'])->name('preferences.get');
        Route::post('preferences', [UserPreferencesController::class, 'update'])->name('preferences.update');
    });

    // Admin Panel
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UsersController::class);
        Route::patch('users/{user}/toggle-status', [UsersController::class, 'toggleStatus'])->name('users.toggle-status');

        // Statystyki
        Route::get('statistics', [StatisticsController::class, 'index'])->name('statistics.index');

        Route::get('pnedu-users', [PneduUsersController::class, 'index'])->name('pnedu-users.index');
        Route::post('pnedu-users/{pnedu_user}/send-password-reset', [PneduUsersController::class, 'sendPasswordReset'])->name('pnedu-users.send-password-reset');
        Route::post('pnedu-users/{pnedu_user}/send-verification-email', [PneduUsersController::class, 'sendVerificationEmail'])->name('pnedu-users.send-verification-email');
        Route::post('pnedu-users/{pnedu_user}/clear-undeliverable', [PneduUsersController::class, 'clearUndeliverableFlag'])->name('pnedu-users.clear-undeliverable');
        Route::post('pnedu-users/{pnedu_user}/access-credentials-password', [PneduUsersController::class, 'generateAccessCredentialsPassword'])
            ->middleware('throttle:30,1')
            ->name('pnedu-users.access-credentials-password');
        Route::post('pnedu-users/{pnedu_user}/set-password', [PneduUsersController::class, 'setPassword'])->name('pnedu-users.set-password');
        Route::put('pnedu-users/{pnedu_user}', [PneduUsersController::class, 'update'])->name('pnedu-users.update');
        Route::post('pnedu-users/{pnedu_user}/verify-email', [PneduUsersController::class, 'verifyEmail'])->name('pnedu-users.verify-email');
        Route::delete('pnedu-users/{pnedu_user}', [PneduUsersController::class, 'destroy'])->name('pnedu-users.destroy');
        Route::post('pnedu-users/{id}/restore', [PneduUsersController::class, 'restore'])->name('pnedu-users.restore');
        Route::delete('pnedu-users/{id}/force-delete', [PneduUsersController::class, 'forceDelete'])->name('pnedu-users.force-delete');
        Route::get('pnedu-users/{pnedu_user}', [PneduUsersController::class, 'show'])->name('pnedu-users.show');

        // Zarządzanie szablonami certyfikatów
        Route::resource('certificate-templates', CertificateTemplateController::class);
        Route::get('certificate-templates/{certificateTemplate}/preview', [CertificateTemplateController::class, 'preview'])->name('certificate-templates.preview');
        Route::get('certificate-templates/{certificateTemplate}/clone', [CertificateTemplateController::class, 'clone'])->name('certificate-templates.clone');
        Route::post('certificate-templates/{id}/restore', [CertificateTemplateController::class, 'restore'])->name('certificate-templates.restore');
    });

    // Galeria logo/tła edytora szablonów (adresy /api/... wołane fetch() z widoków edytora; sesja + CSRF)
    Route::prefix('api/admin/certificate-templates')->name('admin.certificate-templates.')->group(function () {
        Route::post('upload-logo', [CertificateTemplateController::class, 'uploadLogo'])->name('upload-logo');
        Route::delete('delete-logo', [CertificateTemplateController::class, 'deleteLogo'])->name('delete-logo');
        Route::post('upload-background', [CertificateTemplateController::class, 'uploadBackground'])->name('upload-background');
        Route::delete('delete-background', [CertificateTemplateController::class, 'deleteBackground'])->name('delete-background');
    });

    /**/
    // Dostęp do drugiej bazy danych CERTGEN
    Route::get('/nodn-szkolenia', [NODNSzkoleniaController::class, 'index'])->name('archiwum.certgen_szkolenia.index');
    // Route::get('/nodn-szkolenia/export', [NODNSzkoleniaController::class, 'exportToCourses'])->name('nodn.szkolenia.export');
    Route::post('/nodn-szkolenia/export-selected', [NODNSzkoleniaController::class, 'exportSelectedCourses'])->name('nodn.szkolenia.export.selected');

    Route::get('/nodn/szkolenia/{id}/export-participants', [NODNSzkoleniaController::class, 'exportParticipants'])->name('exportParticipants');
    Route::get('/nodn/szkolenia/export/{id}', [NODNSzkoleniaController::class, 'exportCourse'])->name('exportCourse');

    Route::get('/education', [EducationController::class, 'index'])->name('education.index');
    // trasa dla eksportu danych
    Route::get('/education/export', [EducationController::class, 'exportToCourses'])->name('education.export');
    Route::get('/education/export-participants/{id}', [EducationController::class, 'exportParticipants'])->name('education.exportParticipants');

    /* RSPO - Rejestr Szkół i Placówek Oświatowych */
    Route::prefix('rspo')->name('rspo.')->group(function () {
        Route::get('/search', [RSPOController::class, 'search'])->name('search');
        Route::get('/api/powiaty', [RSPOController::class, 'getPowiaty'])->name('api.powiaty');
        Route::get('/api/gminy', [RSPOController::class, 'getGminy'])->name('api.gminy');
        Route::get('/api/miejscowosci', [RSPOController::class, 'getMiejscowosci'])->name('api.miejscowosci');

        // Import do Sendy
        Route::prefix('import')->name('import.')->group(function () {
            Route::get('/', [RSPOImportController::class, 'index'])->name('index');
            Route::post('/import', [RSPOImportController::class, 'import'])->name('import');
        });
    });

    /* Certgen:publigo */

    Route::get('/archiwum/certgen-publigo', [PubligoController::class, 'index'])->name('archiwum.certgen_publigo.index');

    Route::get('/archiwum/certgen-publigo/create', [PubligoController::class, 'create'])->name('certgen_publigo.create');
    Route::post('/archiwum/certgen-publigo/store', [PubligoController::class, 'store'])->name('certgen_publigo.store');
    Route::delete('/archiwum/certgen-publigo/{id}', [PubligoController::class, 'destroy'])->name('certgen_publigo.destroy');
    Route::get('/archiwum/certgen-publigo/{id}/edit', [PubligoController::class, 'edit'])->name('certgen_publigo.edit');
    Route::put('/archiwum/certgen-publigo/{id}/update', [PubligoController::class, 'update'])->name('certgen_publigo.update');

    // Zarządzanie webhookami Publigo
    Route::get('/publigo/webhooks', [PubligoController::class, 'webhooks'])->name('publigo.webhooks');
    Route::get('/publigo/webhooks/logs', [PubligoController::class, 'webhookLogs'])->name('publigo.webhooks.logs');
    Route::get('/publigo/webhooks/logs/{id}', [PubligoController::class, 'webhookLogDetail'])->name('publigo.webhooks.logs.detail');
    Route::post('/publigo/test-webhook', [PubligoController::class, 'testWebhook'])->name('publigo.test-webhook');
    Route::get('/publigo/test-api', [PubligoController::class, 'testApi'])->name('publigo.test-api');
    Route::get('/publigo/products', [PubligoController::class, 'productsIndex'])->name('publigo.products.index');

    // iFirma.pl - integracja z oprogramowaniem księgowym
    Route::prefix('ifirma')->name('ifirma.')->group(function () {
        Route::get('/test-connection', [IfirmaController::class, 'testConnection'])->name('test-connection');
    });

    Route::get('/import-publigo', [CoursesController::class, 'importFromPubligo'])->name('courses.importPubligo');

    // Baza Certgen - dane dla webhook
    Route::prefix('certgen')->name('certgen.')->group(function () {
        // Formularze zamówień z tabeli zamowienia_PROD
        Route::get('/zamowienia-prod', [ZamowieniaProdController::class, 'index'])->name('zamowienia_prod.index');
        Route::get('/zamowienia-prod/create', [ZamowieniaProdController::class, 'create'])->name('zamowienia_prod.create');
        Route::post('/zamowienia-prod', [ZamowieniaProdController::class, 'store'])->name('zamowienia_prod.store');
        Route::get('/zamowienia-prod/{id}', [ZamowieniaProdController::class, 'show'])->name('zamowienia_prod.show');
        Route::get('/zamowienia-prod/{id}/edit', [ZamowieniaProdController::class, 'edit'])->name('zamowienia_prod.edit');
        Route::put('/zamowienia-prod/{id}', [ZamowieniaProdController::class, 'update'])->name('zamowienia_prod.update');
        Route::delete('/zamowienia-prod/{id}', [ZamowieniaProdController::class, 'destroy'])->name('zamowienia_prod.destroy');

        Route::get('/webhook-data', [WebhookPubligoController::class, 'index'])->name('webhook_data.index');
        Route::get('/webhook-data/create', [WebhookPubligoController::class, 'create'])->name('webhook_data.create');
        Route::post('/webhook-data', [WebhookPubligoController::class, 'store'])->name('webhook_data.store');
        Route::get('/webhook-data/{id}', [WebhookPubligoController::class, 'show'])->name('webhook_data.show');
        Route::get('/webhook-data/{id}/edit', [WebhookPubligoController::class, 'edit'])->name('webhook_data.edit');
        Route::put('/webhook-data/{id}', [WebhookPubligoController::class, 'update'])->name('webhook_data.update');
        Route::delete('/webhook-data/{id}', [WebhookPubligoController::class, 'destroy'])->name('webhook_data.destroy');

        // Baza Certgen - zamówienia
        Route::get('/zamowienia', [ZamowieniaController::class, 'index'])->name('zamowienia.index');
        Route::get('/zamowienia/{id}', [ZamowieniaController::class, 'show'])->name('zamowienia.show');
        Route::get('/zamowienia/{id}/edit', [ZamowieniaController::class, 'edit'])->name('zamowienia.edit');
        Route::put('/zamowienia/{id}', [ZamowieniaController::class, 'update'])->name('zamowienia.update');
        Route::delete('/zamowienia/{id}', [ZamowieniaController::class, 'destroy'])->name('zamowienia.destroy');
    });

    // ClickMeeting – lista zaplanowanych szkoleń
    Route::middleware(['auth', 'verified', 'check.user.status'])->group(function () {
        Route::get('/clickmeeting/trainings', [\App\Http\Controllers\ClickMeetingTrainingController::class, 'index'])
            ->name('clickmeeting.trainings.index');
        Route::get('/clickmeeting/trainings/{eventId}/create-course', [CoursesController::class, 'createFromClickMeeting'])
            ->whereNumber('eventId')
            ->name('clickmeeting.trainings.create-course');
        Route::post('/clickmeeting/trainings/{eventId}/sync-room-url', [\App\Http\Controllers\ClickMeetingTrainingController::class, 'syncRoomUrl'])
            ->whereNumber('eventId')
            ->name('clickmeeting.trainings.sync-room-url');
    });

    // Sendy - listy mailingowe
    Route::prefix('sendy')->name('sendy.')->group(function () {
        Route::get('/', [SendyController::class, 'index'])->name('index');
        Route::get('/{listId}', [SendyController::class, 'show'])->name('show');
        Route::get('/api/refresh', [SendyController::class, 'refresh'])->name('refresh');
        Route::get('/api/test-connection', [SendyController::class, 'testConnection'])->name('test-connection');
        Route::post('/api/subscribe', [SendyController::class, 'subscribe'])->name('subscribe');
        Route::post('/api/unsubscribe', [SendyController::class, 'unsubscribe'])->name('unsubscribe');
        Route::post('/api/delete-subscriber', [SendyController::class, 'deleteSubscriber'])->name('delete-subscriber');
        Route::post('/api/check-status', [SendyController::class, 'checkSubscriptionStatus'])->name('check-status');
    });

    // Form Orders - nowa tabela w bazie pneadm
    Route::middleware(['auth', 'verified', 'check.user.status'])
        ->prefix('form-orders')
        ->name('form-orders.')
        ->group(function () {
            Route::get('/', [FormOrdersController::class, 'index'])->name('index');
            Route::get('/index-stats', [FormOrdersController::class, 'indexStats'])->name('index-stats');
            Route::get('/navigation-filter-count', [FormOrdersController::class, 'navigationFilterCount'])->name('navigation-filter-count');
            Route::get('/courses/search', [FormOrdersController::class, 'searchCourses'])->name('courses.search');
            Route::get('/products/search', [FormOrdersController::class, 'searchCatalogProducts'])->name('products.search');
            Route::get('/products/{product}/prices', [FormOrdersController::class, 'catalogProductPrices'])->name('products.prices');
            Route::get('/create', [FormOrdersController::class, 'create'])->name('create');
            Route::post('/gus-lookup-by-nip', GusLookupController::class)
                ->middleware('throttle:30,1')
                ->name('gus-lookup');
            Route::post('/', [FormOrdersController::class, 'store'])->name('store');
            Route::get('/duplicates', [FormOrdersController::class, 'duplicates'])->name('duplicates');
            Route::get('/{id}/pdf', [FormOrdersController::class, 'downloadPdf'])->whereNumber('id')->name('pdf');
            Route::get('/{id}', [FormOrdersController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [FormOrdersController::class, 'edit'])->name('edit');
            Route::put('/{id}', [FormOrdersController::class, 'update'])->name('update');
            Route::delete('/{id}', [FormOrdersController::class, 'destroy'])->name('destroy');
            Route::delete('/duplicates/{id}', [FormOrdersController::class, 'destroyDuplicate'])->name('duplicates.destroy');
            Route::delete('/duplicates/group/{email}/{productId}', [FormOrdersController::class, 'destroyAllDuplicatesForGroup'])->name('duplicates.destroy-group');
            Route::delete('/duplicates/group/{email}/{productId}/keep/{keepOrderId}', [FormOrdersController::class, 'destroyDuplicatesKeepSelected'])->name('duplicates.keep-selected');
            Route::post('/duplicates/{id}/mark-completed', [FormOrdersController::class, 'markAsCompleted'])->name('duplicates.mark-completed');
            Route::post('/duplicates/{id}/update-notes', [FormOrdersController::class, 'updateNotes'])->name('duplicates.update-notes');
            Route::post('/{id}/publigo/create', [FormOrdersController::class, 'createPubligoOrder'])->name('publigo.create');
            Route::post('/{id}/publigo/reset', [FormOrdersController::class, 'resetPubligoStatus'])->name('publigo.reset');
            Route::post('/{id}/pnedu/provision', [FormOrdersController::class, 'provisionPneduAccess'])->name('pnedu.provision');
            Route::post('/{id}/pnedu/provision-all', [FormOrdersController::class, 'provisionPneduAccessAll'])->name('pnedu.provision-all');
            Route::post('/{id}/participants/course-list-only', [FormOrdersController::class, 'addParticipantsToCourseListOnly'])->name('participants.course-list-only');
            Route::post('/{id}/product/fulfill', [FormOrdersController::class, 'fulfillProductOrder'])->name('product.fulfill');
            Route::post('/{id}/product/revoke', [FormOrdersController::class, 'revokeProductAccess'])->name('product.revoke');
            Route::get('/{id}/product/access-email-preview', [FormOrdersController::class, 'previewProductAccessEmail'])->name('product.access-email-preview');
            Route::post('/{id}/product/resend-access-email', [FormOrdersController::class, 'resendProductAccessEmail'])->name('product.resend-access-email');
            Route::get('/{id}/product-fulfillment', [FormOrdersController::class, 'productFulfillmentPartial'])->name('product-fulfillment');
            Route::get('/{id}/pnedu/access-email-preview', [FormOrdersController::class, 'previewPneduAccessEmail'])->name('pnedu.access-email-preview');
            Route::post('/{id}/pnedu/resend-access-email', [FormOrdersController::class, 'resendPneduAccessEmail'])->name('pnedu.resend-access-email');
            Route::post('/{id}/online-payment/send-recovery-email', [FormOrdersController::class, 'sendOnlinePaymentRecoveryEmail'])->name('online-payment.send-recovery-email');
            Route::get('/{id}/online-payment/recovery-email-preview', [FormOrdersController::class, 'previewOnlinePaymentRecoveryEmail'])->name('online-payment.recovery-email-preview');
            Route::post('/{id}/cancel', [FormOrdersController::class, 'cancelOrder'])->name('cancel');
            Route::post('/{id}/restore', [FormOrdersController::class, 'restoreOrder'])->name('restore');
            Route::post('/{id}/invoice-exempt', [FormOrdersController::class, 'markInvoiceExempt'])->name('invoice-exempt');
            Route::post('/{id}/invoice-exempt/clear', [FormOrdersController::class, 'clearInvoiceExempt'])->name('invoice-exempt.clear');
            Route::post('/{id}/pnedu/extend-access', [FormOrdersController::class, 'extendPneduAccess'])->name('pnedu.extend-access');
            Route::post('/{id}/pnedu/reset', [FormOrdersController::class, 'resetPneduStatus'])->name('pnedu.reset');
            Route::get('/{id}/participants-cards', [FormOrdersController::class, 'participantsCardsPartial'])->name('participants-cards');
            Route::get('/{id}/operational-status', [FormOrdersController::class, 'operationalStatusPartial'])->name('operational-status');
            Route::get('/{id}/ifirma/check-invoice', [FormOrdersController::class, 'checkInvoiceStatus'])->name('ifirma.check-invoice');
            Route::post('/{id}/ifirma/proforma', [FormOrdersController::class, 'createIfirmaProForma'])->name('ifirma.proforma');
            Route::post('/{id}/ifirma/invoice', [FormOrdersController::class, 'createIfirmaInvoice'])->name('ifirma.invoice');
            Route::post('/{id}/ifirma/invoice-with-receiver', [FormOrdersController::class, 'createIfirmaInvoiceWithReceiver'])->name('ifirma.invoice-with-receiver');
            Route::post('/{id}/ifirma/invoice-with-ksef', [FormOrdersController::class, 'createIfirmaInvoiceWithKsef'])->name('ifirma.invoice-with-ksef');
            Route::post('/{id}/ifirma/sync-ksef', [FormOrdersController::class, 'syncIfirmaKsefMetadata'])->name('ifirma.sync-ksef');
            Route::get('/{id}/ifirma/ksef-status', [FormOrdersController::class, 'ifirmaKsefStatus'])->name('ifirma.ksef-status');
            Route::patch('/{id}/ksef-settings', [FormOrdersController::class, 'updateKsefSettings'])->name('ksef-settings.update');
        });

    // Online Payment Orders - zamówienia PayU/Paynow (pnedu.pl)
    Route::middleware(['auth', 'verified', 'check.user.status'])
        ->prefix('online-payment-orders')
        ->name('online-payment-orders.')
        ->group(function () {
            Route::get('/', [OnlinePaymentOrderController::class, 'index'])->name('index');
            Route::get('/{id}', [OnlinePaymentOrderController::class, 'show'])->name('show');
        });

    // Marketing Funnel - lejek konwersji
    Route::middleware(['auth', 'verified', 'check.user.status'])
        ->prefix('marketing-funnel')
        ->name('marketing-funnel.')
        ->group(function () {
            Route::get('/', [MarketingFunnelController::class, 'index'])->name('index');
        });

    // Marketing — dokumentacja / pomoc
    Route::middleware(['auth', 'verified', 'check.user.status'])
        ->prefix('marketing')
        ->name('marketing.')
        ->group(function () {
            Route::get('/help/links', [MarketingHelpController::class, 'links'])->name('help.links');
        });

    Route::middleware(['auth', 'verified', 'check.user.status', 'analytics.debug.access'])
        ->prefix('analytics')
        ->name('analytics.')
        ->group(function () {
            Route::get('/debug-events', [AnalyticsDebugEventController::class, 'index'])->name('debug-events.index');
            Route::get('/sales-funnel', [AnalyticsSalesFunnelController::class, 'index'])->name('sales-funnel.index');
            Route::post('/sales-funnel/recompute', [AnalyticsSalesFunnelController::class, 'recompute'])->name('sales-funnel.recompute');
            Route::get('/form-abandonments', [AnalyticsFormAbandonmentController::class, 'index'])->name('form-abandonments.index');
            Route::get('/form-abandonments/export/courses', [AnalyticsFormAbandonmentController::class, 'exportCourses'])->name('form-abandonments.export.courses');
            Route::get('/form-abandonments/export/campaigns', [AnalyticsFormAbandonmentController::class, 'exportCampaigns'])->name('form-abandonments.export.campaigns');
            Route::get('/form-abandonments/export/daily', [AnalyticsFormAbandonmentController::class, 'exportDaily'])->name('form-abandonments.export.daily');
            Route::post('/form-abandonments/recompute', [AnalyticsFormAbandonmentController::class, 'recompute'])->name('form-abandonments.recompute');
            Route::get('/order-form-funnels', [AnalyticsOrderFormFunnelController::class, 'index'])->name('order-form-funnels.index');
            Route::get('/order-form-funnels/export/channels', [AnalyticsOrderFormFunnelController::class, 'exportChannels'])->name('order-form-funnels.export.channels');
            Route::get('/order-form-funnels/export/courses', [AnalyticsOrderFormFunnelController::class, 'exportCourses'])->name('order-form-funnels.export.courses');
            Route::get('/order-form-funnels/export/campaigns', [AnalyticsOrderFormFunnelController::class, 'exportCampaigns'])->name('order-form-funnels.export.campaigns');
            Route::get('/order-form-funnels/export/gus', [AnalyticsOrderFormFunnelController::class, 'exportGus'])->name('order-form-funnels.export.gus');
            Route::get('/order-form-funnels/export/data-quality', [AnalyticsOrderFormFunnelController::class, 'exportDataQuality'])->name('order-form-funnels.export.data-quality');
            Route::post('/order-form-funnels/recompute', [AnalyticsOrderFormFunnelController::class, 'recompute'])->name('order-form-funnels.recompute');
            Route::get('/revenue', [AnalyticsRevenueController::class, 'index'])->name('revenue.index');
            Route::get('/revenue/export/courses', [AnalyticsRevenueController::class, 'exportCourses'])->name('revenue.export.courses');
            Route::get('/revenue/export/campaigns', [AnalyticsRevenueController::class, 'exportCampaigns'])->name('revenue.export.campaigns');
            Route::get('/revenue/export/daily', [AnalyticsRevenueController::class, 'exportDaily'])->name('revenue.export.daily');
            Route::post('/revenue/recompute', [AnalyticsRevenueController::class, 'recompute'])->name('revenue.recompute');
            Route::get('/settings', [AnalyticsSettingsController::class, 'index'])->name('settings.index');
            Route::post('/settings', [AnalyticsSettingsController::class, 'update'])->name('settings.update');
        });

    // Marketing Campaigns - kampanie marketingowe
    Route::middleware(['auth', 'verified', 'check.user.status'])
        ->prefix('marketing-campaigns')
        ->name('marketing-campaigns.')
        ->group(function () {
            Route::get('/', [MarketingCampaignController::class, 'index'])->name('index');
            Route::get('/courses/search', [OnlineCourseLessonController::class, 'searchLinkableCourses'])
                ->name('courses.search');
            Route::get('/create', [MarketingCampaignController::class, 'create'])->name('create');
            Route::post('/', [MarketingCampaignController::class, 'store'])->name('store');
            Route::get('/{marketingCampaign}/duplicate', [MarketingCampaignController::class, 'duplicate'])
                ->name('duplicate');
            Route::get('/{marketingCampaign}/verify-short-link', [MarketingCampaignController::class, 'verifyShortLink'])
                ->name('verify-short-link');
            Route::get('/{marketingCampaign}', [MarketingCampaignController::class, 'show'])->name('show');
            Route::get('/{marketingCampaign}/edit', [MarketingCampaignController::class, 'edit'])->name('edit');
            Route::put('/{marketingCampaign}', [MarketingCampaignController::class, 'update'])->name('update');
            Route::delete('/{marketingCampaign}', [MarketingCampaignController::class, 'destroy'])->name('destroy');
        });

    // Marketing Source Types - zarządzanie typami źródeł
    Route::middleware(['auth', 'verified', 'check.user.status'])
        ->prefix('marketing-source-types')
        ->name('marketing-source-types.')
        ->group(function () {
            Route::get('/', [MarketingSourceTypeController::class, 'index'])->name('index');
            Route::post('/reorder', [MarketingSourceTypeController::class, 'reorder'])->name('reorder');
            Route::get('/create', [MarketingSourceTypeController::class, 'create'])->name('create');
            Route::post('/', [MarketingSourceTypeController::class, 'store'])->name('store');
            Route::get('/{marketingSourceType}', [MarketingSourceTypeController::class, 'show'])->name('show');
            Route::get('/{marketingSourceType}/edit', [MarketingSourceTypeController::class, 'edit'])->name('edit');
            Route::put('/{marketingSourceType}', [MarketingSourceTypeController::class, 'update'])->name('update');
            Route::delete('/{marketingSourceType}', [MarketingSourceTypeController::class, 'destroy'])->name('destroy');
        });

    /**/

    Route::get('/articles/example-preview', [ArticleController::class, 'examplePreview'])->name('articles.example-preview');
    Route::post('articles/reorder', [ArticleController::class, 'reorder'])->name('articles.reorder');
    Route::resource('articles', ArticleController::class);
    Route::get('/closed-training-cases', [ClosedTrainingCaseController::class, 'index'])->name('closed-training-cases.index');
    Route::get('/closed-training-cases/create', [ClosedTrainingCaseController::class, 'create'])->name('closed-training-cases.create');
    Route::post('/closed-training-cases', [ClosedTrainingCaseController::class, 'store'])->name('closed-training-cases.store');
    Route::get('/closed-training-cases/{closedTrainingCase}', [ClosedTrainingCaseController::class, 'show'])->name('closed-training-cases.show');
    Route::put('/closed-training-cases/{closedTrainingCase}', [ClosedTrainingCaseController::class, 'update'])->name('closed-training-cases.update');
    Route::put('/closed-training-cases/{closedTrainingCase}/contact', [ClosedTrainingCaseController::class, 'updateContact'])->name('closed-training-cases.contact.update');
    Route::put('/closed-training-cases/{closedTrainingCase}/topic', [ClosedTrainingCaseController::class, 'updateTopic'])->name('closed-training-cases.topic.update');
    Route::put('/closed-training-cases/{closedTrainingCase}/negotiation', [ClosedTrainingCaseController::class, 'updateNegotiation'])
        ->name('closed-training-cases.negotiation.update');
    Route::post('/closed-training-cases/{closedTrainingCase}/trainer-panel', [ClosedTrainingCaseController::class, 'shareWithTrainer'])
        ->name('closed-training-cases.trainer-panel.send');
    Route::post('/closed-training-cases/{closedTrainingCase}/trainer-panel/hide', [ClosedTrainingCaseController::class, 'hideFromTrainer'])
        ->name('closed-training-cases.trainer-panel.hide');
    Route::post('/closed-training-cases/{closedTrainingCase}/notes', [ClosedTrainingCaseController::class, 'storeNote'])->name('closed-training-cases.notes.store');
    Route::post('/closed-training-cases/{closedTrainingCase}/email', [ClosedTrainingCaseController::class, 'sendEmail'])->name('closed-training-cases.email.send');
    Route::post('/closed-training-cases/{closedTrainingCase}/email/prepare-scheduled', [ClosedTrainingCaseController::class, 'prepareScheduledEmail'])
        ->name('closed-training-cases.email.prepare-scheduled');
    Route::post('/closed-training-cases/{closedTrainingCase}/email/prepare-onsite-follow-up', [ClosedTrainingCaseController::class, 'prepareOnsiteFollowUpEmail'])
        ->name('closed-training-cases.email.prepare-onsite-follow-up');
    Route::post('/closed-training-cases/{closedTrainingCase}/email/prepare-thank-you', [ClosedTrainingCaseController::class, 'prepareThankYouEmail'])
        ->name('closed-training-cases.email.prepare-thank-you');
    Route::post('/closed-training-cases/{closedTrainingCase}/email/revoke-school-certificates', [ClosedTrainingCaseController::class, 'revokeSchoolCertificateLink'])
        ->name('closed-training-cases.email.revoke-school-certificates');
    Route::post('/closed-training-cases/{closedTrainingCase}/email/prepare-school-proposal', [ClosedTrainingCaseController::class, 'prepareSchoolProposalEmail'])
        ->name('closed-training-cases.email.prepare-school-proposal');
    Route::post('/closed-training-cases/{closedTrainingCase}/email/prepare-instructor', [ClosedTrainingCaseController::class, 'prepareInstructorEmail'])
        ->name('closed-training-cases.email.prepare-instructor');
    Route::post('/closed-training-cases/{closedTrainingCase}/email/prepare-instructor-details', [ClosedTrainingCaseController::class, 'prepareInstructorDetailsEmail'])
        ->name('closed-training-cases.email.prepare-instructor-details');
    Route::get('/closed-training-cases/{closedTrainingCase}/create-course', [CoursesController::class, 'createFromClosedTrainingCase'])
        ->name('closed-training-cases.create-course');
    Route::post('/closed-training-cases/{closedTrainingCase}/course', [ClosedTrainingCaseController::class, 'bindCourse'])
        ->name('closed-training-cases.course.bind');
    Route::delete('/closed-training-cases/{closedTrainingCase}/course', [ClosedTrainingCaseController::class, 'unbindCourse'])
        ->name('closed-training-cases.course.unbind');
    Route::post('/closed-training-cases/{closedTrainingCase}/course/sync-negotiation', [ClosedTrainingCaseController::class, 'syncNegotiationFromCourse'])
        ->name('closed-training-cases.course.sync-negotiation');
    Route::put('/closed-training-cases/{closedTrainingCase}/events/{event}', [ClosedTrainingCaseController::class, 'updateEvent'])->name('closed-training-cases.events.update');
    Route::delete('/closed-training-cases/{closedTrainingCase}/events/{event}', [ClosedTrainingCaseController::class, 'destroyEvent'])->name('closed-training-cases.events.destroy');
    Route::get('/powiadomienia', [\App\Http\Controllers\TrainerPortalNotificationController::class, 'index'])->name('trainer-portal.notifications');
    Route::get('/powiadomienia/{notification}', [\App\Http\Controllers\TrainerPortalNotificationController::class, 'open'])->whereNumber('notification')->name('trainer-portal.notifications.open');
    Route::post('training-offers/reorder', [TrainingOfferController::class, 'reorder'])
        ->name('training-offers.reorder');
    Route::post('training-offers/random-order', [TrainingOfferController::class, 'updateRandomOrder'])
        ->name('training-offers.random-order');
    Route::resource('training-offers', TrainingOfferController::class);
    Route::get('/training-offers/{training_offer}/create-course', [CoursesController::class, 'createFromTrainingOffer'])
        ->name('training-offers.create-course');
    Route::get('/courses', [CoursesController::class, 'index'])->name('courses.index');
    Route::get('/courses/index-stats', [CoursesController::class, 'indexStats'])->name('courses.index-stats');
    Route::resource('courses/series', \App\Http\Controllers\CourseSeriesController::class)->names([
        'index' => 'courses.series.index',
        'create' => 'courses.series.create',
        'store' => 'courses.series.store',
        'show' => 'courses.series.show',
        'edit' => 'courses.series.edit',
        'update' => 'courses.series.update',
        'destroy' => 'courses.series.destroy',
    ]);
    Route::put('/courses/series/{series}/update-courses', [\App\Http\Controllers\CourseSeriesController::class, 'updateCourses'])->name('courses.series.update-courses');
    Route::get('/courses/pdf', [CoursesController::class, 'generatePdf'])->name('courses.pdf');
    Route::get('/courses/statistics', [CoursesController::class, 'generateCourseStatistics'])->name('courses.statistics');
    // Ustawiamy create PRZED trasami z parametrem {id}, aby uniknąć kolizji z /courses/{id}
    Route::get('/courses/create', [CoursesController::class, 'create'])->name('courses.create');
    Route::post('/courses', [CoursesController::class, 'store'])->name('courses.store');
    // Trasy z parametrem {id} ograniczamy do wartości numerycznych
    Route::get('/courses/{id}', [CoursesController::class, 'show'])->whereNumber('id')->name('courses.show');
    Route::get('/courses/live-search', [CourseLiveController::class, 'search'])
        ->name('courses.live.search');
    Route::get('/courses/{id}/live', [CourseLiveController::class, 'show'])
        ->whereNumber('id')
        ->name('courses.live');
    Route::patch('/courses/{id}/live', [CourseLiveController::class, 'update'])
        ->whereNumber('id')
        ->name('courses.live.update');
    Route::patch('/courses/{id}/live-offer', [CourseLiveController::class, 'updateOffer'])
        ->whereNumber('id')
        ->name('courses.live.offer');
    Route::post('/courses/{id}/email-instructor-training-links', [CoursesController::class, 'emailInstructorTrainingLinks'])
        ->whereNumber('id')
        ->name('courses.email-instructor-training-links');
    Route::post('/courses/{id}/sync-google-calendar', [CoursesController::class, 'syncGoogleCalendar'])
        ->whereNumber('id')
        ->name('courses.sync-google-calendar');
    Route::post('/courses/{id}/sync-clickmeeting-room-url', [CoursesController::class, 'syncClickMeetingRoomUrl'])
        ->whereNumber('id')
        ->name('courses.sync-clickmeeting-room-url');
    Route::post('/courses/{id}/create-clickmeeting-event', [CoursesController::class, 'createClickMeetingEvent'])
        ->whereNumber('id')
        ->name('courses.create-clickmeeting-event');
    Route::delete('/courses/{id}', [CoursesController::class, 'destroy'])->whereNumber('id')->name('courses.destroy');
    Route::get('/courses/{id}/edit', [CoursesController::class, 'edit'])->whereNumber('id')->name('courses.edit');
    Route::put('/courses/{id}', [CoursesController::class, 'update'])->whereNumber('id')->name('courses.update');

    Route::post('/courses/{course}/recording-share-links', [\App\Http\Controllers\CourseRecordingShareLinkController::class, 'store'])
        ->name('courses.recording-share-links.store');
    Route::put('/courses/{course}/recording-share-links/{link}', [\App\Http\Controllers\CourseRecordingShareLinkController::class, 'update'])
        ->name('courses.recording-share-links.update');
    Route::post('/courses/{course}/recording-share-links/{link}/revoke', [\App\Http\Controllers\CourseRecordingShareLinkController::class, 'revoke'])
        ->name('courses.recording-share-links.revoke');

    // Nagrania wideo dla kursów
    Route::prefix('courses/{course}/videos')->name('courses.videos.')->group(function () {
        Route::get('/', [\App\Http\Controllers\CourseVideoController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\CourseVideoController::class, 'store'])->name('store');
        Route::put('/{video}', [\App\Http\Controllers\CourseVideoController::class, 'update'])->name('update');
        Route::delete('/{video}', [\App\Http\Controllers\CourseVideoController::class, 'destroy'])->name('destroy');
    });

    // Linki do materiałów (np. Dysk Google) dla kursów
    Route::prefix('courses/{course}/file-links')->name('courses.file-links.')->group(function () {
        Route::get('/', [\App\Http\Controllers\CourseFileLinkController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\CourseFileLinkController::class, 'store'])->name('store');
        Route::put('/{fileLink}', [\App\Http\Controllers\CourseFileLinkController::class, 'update'])->name('update');
        Route::delete('/{fileLink}', [\App\Http\Controllers\CourseFileLinkController::class, 'destroy'])->name('destroy');
    });

    // Rozliczenia trenerów i notatka o instruktorze — tylko Super Administrator
    Route::middleware('super_admin')->group(function () {
        Route::put('/courses/{course}/instructor-note', [\App\Http\Controllers\CourseInstructorNoteController::class, 'update'])
            ->whereNumber('course')
            ->name('courses.instructor-note.update');
        Route::get('/instructors/{instructor}/instructor-invoices', [\App\Http\Controllers\CourseInstructorSettlementController::class, 'instructorInvoices'])
            ->name('instructors.instructor-invoices.index');
        Route::post('/instructor-invoices/{instructorInvoice}/mark-paid', [\App\Http\Controllers\CourseInstructorSettlementController::class, 'markPaid'])
            ->name('instructor-invoices.mark-paid');
        Route::prefix('courses/{course}/instructor-settlement')->name('courses.instructor-settlement.')->group(function () {
            Route::get('/', [\App\Http\Controllers\CourseInstructorSettlementController::class, 'show'])->name('show');
            Route::post('/', [\App\Http\Controllers\CourseInstructorSettlementController::class, 'store'])->name('store');
            Route::delete('/', [\App\Http\Controllers\CourseInstructorSettlementController::class, 'destroy'])->name('destroy');
            Route::delete('/document', [\App\Http\Controllers\CourseInstructorSettlementController::class, 'destroyDocument'])->name('destroy-document');
        });
    });

    // Linki do zewnętrznych ankiet (np. Google Forms) dla kursów
    Route::prefix('courses/{course}/survey-links')->name('courses.survey-links.')->group(function () {
        Route::get('/', [\App\Http\Controllers\CourseSurveyLinkController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\CourseSurveyLinkController::class, 'store'])->name('store');
        Route::put('/{surveyLink}', [\App\Http\Controllers\CourseSurveyLinkController::class, 'update'])->name('update');
        Route::delete('/{surveyLink}', [\App\Http\Controllers\CourseSurveyLinkController::class, 'destroy'])->name('destroy');
    });

    // Warianty cenowe kursów
    Route::prefix('courses/{courseId}/price-variants')->name('courses.price-variants.')->group(function () {
        Route::get('/create', [CoursePriceVariantController::class, 'create'])->name('create');
        Route::post('/', [CoursePriceVariantController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [CoursePriceVariantController::class, 'edit'])->name('edit');
        Route::put('/{id}', [CoursePriceVariantController::class, 'update'])->name('update');
        Route::delete('/{id}', [CoursePriceVariantController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/restore', [CoursePriceVariantController::class, 'restore'])->name('restore');
        Route::post('/{id}/deactivate', [CoursePriceVariantController::class, 'deactivate'])->name('deactivate');
        Route::post('/{id}/activate', [CoursePriceVariantController::class, 'activate'])->name('activate');
        Route::post('/{id}/omnibus/{history}/exclude', [\App\Http\Controllers\PriceOfferHistoryController::class, 'excludeCourseVariant'])->name('omnibus.exclude');
        Route::post('/{id}/omnibus/{history}/restore', [\App\Http\Controllers\PriceOfferHistoryController::class, 'restoreCourseVariant'])->name('omnibus.restore');
    });

    // Kursy online nagraniowe (LMS) — oddzielnie od szkoleń (courses).
    Route::get('online-courses/search/linkable-courses', [OnlineCourseLessonController::class, 'searchLinkableCourses'])
        ->name('online-courses.linkable-courses.search');
    Route::post('online-courses/reorder', [OnlineCoursesController::class, 'reorder'])
        ->name('online-courses.reorder');
    Route::get('online-courses/migration-notice', [OnlineCourseMigrationNoticeController::class, 'index'])
        ->name('online-courses.migration-notice.index');
    Route::get('online-courses/migration-notice/preview', [OnlineCourseMigrationNoticeController::class, 'preview'])
        ->name('online-courses.migration-notice.preview');
    Route::get('online-courses/migration-notice/unsent-count', [OnlineCourseMigrationNoticeController::class, 'unsentCount'])
        ->name('online-courses.migration-notice.unsent-count');
    Route::post('online-courses/migration-notice/send', [OnlineCourseMigrationNoticeController::class, 'send'])
        ->name('online-courses.migration-notice.send');
    Route::post('online-courses/migration-notice/send-bulk', [OnlineCourseMigrationNoticeController::class, 'sendBulk'])
        ->name('online-courses.migration-notice.send-bulk');
    Route::get('online-courses/migration-notice/batch-status', [OnlineCourseMigrationNoticeController::class, 'batchStatus'])
        ->name('online-courses.migration-notice.batch-status');
    Route::post('online-courses/migration-notice/batch-cancel', [OnlineCourseMigrationNoticeController::class, 'cancelBatch'])
        ->name('online-courses.migration-notice.batch-cancel');
    Route::resource('online-courses', OnlineCoursesController::class);
    Route::get('online-courses/{online_course}/sales', [OnlineCourseSalesController::class, 'edit'])
        ->name('online-courses.sales.edit');
    Route::put('online-courses/{online_course}/sales', [OnlineCourseSalesController::class, 'update'])
        ->name('online-courses.sales.update');
    Route::post('online-courses/{online_course}/sales/prices', [ProductPriceController::class, 'store'])
        ->name('online-courses.sales.prices.store');
    Route::put('online-courses/{online_course}/sales/prices/{product_price}', [ProductPriceController::class, 'update'])
        ->name('online-courses.sales.prices.update');
    Route::delete('online-courses/{online_course}/sales/prices/{product_price}', [ProductPriceController::class, 'destroy'])
        ->name('online-courses.sales.prices.destroy');
    Route::post('online-courses/{online_course}/sales/prices/{product_price}/omnibus/{history}/exclude', [\App\Http\Controllers\PriceOfferHistoryController::class, 'excludeProductPrice'])
        ->name('online-courses.sales.prices.omnibus.exclude');
    Route::post('online-courses/{online_course}/sales/prices/{product_price}/omnibus/{history}/restore', [\App\Http\Controllers\PriceOfferHistoryController::class, 'restoreProductPrice'])
        ->name('online-courses.sales.prices.omnibus.restore');
    Route::post('online-courses/{online_course}/modules/reorder', [OnlineCoursesController::class, 'reorderModules'])
        ->name('online-courses.modules.reorder');
    Route::post('online-courses/{online_course}/lessons/reorder', [OnlineCourseLessonController::class, 'reorder'])
        ->name('online-courses.lessons.reorder');
    Route::post('online-courses/{online_course}/modules', [OnlineCourseModuleController::class, 'store'])->name('online-courses.modules.store');
    Route::put('online-courses/{online_course}/modules/{module}', [OnlineCourseModuleController::class, 'update'])->name('online-courses.modules.update');
    Route::delete('online-courses/{online_course}/modules/{module}', [OnlineCourseModuleController::class, 'destroy'])->name('online-courses.modules.destroy');
    Route::get('online-courses/{online_course}/modules/{module}/lessons/create', [OnlineCourseLessonController::class, 'create'])->name('online-courses.lessons.create');
    Route::post('online-courses/{online_course}/modules/{module}/lessons', [OnlineCourseLessonController::class, 'store'])->name('online-courses.lessons.store');
    Route::get('online-courses/{online_course}/modules/{module}/lessons/{lesson}/edit', [OnlineCourseLessonController::class, 'edit'])->name('online-courses.lessons.edit');
    Route::put('online-courses/{online_course}/modules/{module}/lessons/{lesson}', [OnlineCourseLessonController::class, 'update'])->name('online-courses.lessons.update');
    Route::delete('online-courses/{online_course}/modules/{module}/lessons/{lesson}', [OnlineCourseLessonController::class, 'destroy'])->name('online-courses.lessons.destroy');
    Route::get('online-courses/{online_course}/enrollments', [OnlineCourseEnrollmentController::class, 'index'])->name('online-courses.enrollments.index');
    Route::get('online-courses/{online_course}/enrollments/create', [OnlineCourseEnrollmentController::class, 'create'])->name('online-courses.enrollments.create');
    Route::post('online-courses/{online_course}/enrollments/import', [OnlineCourseEnrollmentController::class, 'import'])->name('online-courses.enrollments.import');
    Route::post('online-courses/{online_course}/enrollments/send-platform-migration-bulk', [OnlineCourseEnrollmentController::class, 'sendPlatformMigrationEmailsBulk'])->name('online-courses.enrollments.send-platform-migration-bulk');
    Route::get('online-courses/{online_course}/enrollments/platform-migration-email-preview-bulk', [OnlineCourseEnrollmentController::class, 'previewPlatformMigrationEmailsBulk'])->name('online-courses.enrollments.preview-platform-migration-bulk');
    Route::get('online-courses/{online_course}/enrollments/platform-migration-email-status', [OnlineCourseEnrollmentController::class, 'platformMigrationEmailBatchStatus'])->name('online-courses.enrollments.platform-migration-email-status');
    Route::post('online-courses/{online_course}/enrollments/platform-migration-email-cancel', [OnlineCourseEnrollmentController::class, 'cancelPlatformMigrationEmailBatch'])->name('online-courses.enrollments.platform-migration-email-cancel');
    Route::post('online-courses/{online_course}/enrollments', [OnlineCourseEnrollmentController::class, 'store'])->name('online-courses.enrollments.store');
    Route::get('online-courses/{online_course}/enrollments/{enrollment}/edit', [OnlineCourseEnrollmentController::class, 'edit'])->name('online-courses.enrollments.edit');
    Route::put('online-courses/{online_course}/enrollments/{enrollment}', [OnlineCourseEnrollmentController::class, 'update'])->name('online-courses.enrollments.update');
    Route::delete('online-courses/{online_course}/enrollments/{enrollment}', [OnlineCourseEnrollmentController::class, 'destroy'])->name('online-courses.enrollments.destroy');
    Route::get('online-courses/{online_course}/enrollments/{enrollment}/platform-migration-email-preview', [OnlineCourseEnrollmentController::class, 'previewPlatformMigrationEmail'])->name('online-courses.enrollments.preview-platform-migration');
    Route::post('online-courses/{online_course}/enrollments/{enrollment}/send-platform-migration', [OnlineCourseEnrollmentController::class, 'sendPlatformMigrationEmail'])->name('online-courses.enrollments.send-platform-migration');
    Route::get('online-courses/{online_course}/enrollments/{enrollment}/certificate', [OnlineCourseEnrollmentController::class, 'storeCertificate'])->name('online-courses.enrollments.certificate.store');
    Route::get('online-courses/{online_course}/enrollments/{enrollment}/certificate/generate', [OnlineCourseEnrollmentController::class, 'generateCertificate'])->name('online-courses.enrollments.certificate.generate');

    // Uzupełnienie danych uczestników
    Route::prefix('data-completion')->name('data-completion.')->group(function () {
        Route::get('/test', [\App\Http\Controllers\DataCompletionController::class, 'test'])->name('test');
        Route::get('/collect', [\App\Http\Controllers\DataCompletionController::class, 'collect'])->name('collect');
        Route::get('/simulate-test/{courseId}', [\App\Http\Controllers\DataCompletionController::class, 'simulateTest'])->name('simulate-test');
        Route::post('/send-test-email/{courseId}', [\App\Http\Controllers\DataCompletionController::class, 'sendTestEmail'])->name('send-test-email');
        Route::post('/send-for-course/{courseId}', [\App\Http\Controllers\DataCompletionController::class, 'sendForCourse'])->name('send-for-course');
        Route::post('/refresh-bd-certgen-stats', [\App\Http\Controllers\DataCompletionController::class, 'refreshBDCertgenEducationStats'])->name('refresh-bd-certgen-stats');
        Route::get('/conflicts', [\App\Http\Controllers\DataCompletionController::class, 'conflicts'])->name('conflicts');
        Route::post('/unify-conflict', [\App\Http\Controllers\DataCompletionController::class, 'unifyConflict'])->name('unify-conflict');
    });

    // Lista wszystkich uczestników
    Route::get('/participants', [ParticipantController::class, 'all'])->name('participants.all');
    Route::get('/participants/emails', [ParticipantController::class, 'emailsList'])->name('participants.emails-list');
    Route::get('/participants/emails/export-csv', [ParticipantController::class, 'exportToCsv'])->name('participants.emails.export-csv');
    Route::post('/participants/collect-emails', [ParticipantController::class, 'collectEmails'])->name('participants.collect-emails');
    Route::put('/participants/emails/{participantEmail}', [ParticipantController::class, 'updateEmail'])->name('participants.emails.update');
    Route::delete('/participants/emails/{participantEmail}', [ParticipantController::class, 'destroyEmail'])->name('participants.emails.destroy');

    Route::prefix('courses/{course}/participants')->group(function () {
        Route::get('/', [ParticipantController::class, 'index'])->name('participants.index'); // Lista uczestników
        Route::get('/create', [ParticipantController::class, 'create'])->name('participants.create'); // Formularz dodawania
        Route::post('/', [ParticipantController::class, 'store'])->name('participants.store'); // Dodawanie uczestnika
        Route::post('/{participant}/send-certificate-link', [ParticipantController::class, 'sendCertificateLink'])->name('participants.send-certificate-link'); // Wyślij e-mail z linkiem do zaświadczeń
        Route::post('/{participant}/send-single-certificate-link', [ParticipantController::class, 'sendSingleCertificateLink'])->name('participants.send-single-certificate-link'); // Wyślij e-mail z linkiem do konkretnego zaświadczenia
        Route::post('/{participant}/send-course-access-email', [ParticipantController::class, 'sendCourseAccessEmail'])->name('participants.send-course-access-email'); // Wyślij e-mail o dostępie do nagrań/materiałów
        Route::post('/{participant}/provision-live-access', [ParticipantController::class, 'provisionLiveAccess'])->name('participants.provision-live-access'); // ClickMeeting: rejestracja + token
        Route::post('/{participant}/invalidate-live-access-token', [ParticipantController::class, 'invalidateLiveAccessToken'])->name('participants.invalidate-live-access-token'); // ClickMeeting: unieważnij token
        Route::post('/{participant}/send-live-meeting-link', [ParticipantController::class, 'sendLiveMeetingLink'])->name('participants.send-live-meeting-link'); // E-mail z linkiem live CM
        Route::post('/{participant}/send-access-expiry-reminder', [ParticipantController::class, 'sendAccessExpiryReminder'])->name('participants.send-access-expiry-reminder'); // Przypomnienie o wygaśnięciu dostępu
        Route::post('/send-live-meeting-links-bulk', [ParticipantController::class, 'sendLiveMeetingLinksBulk'])->name('participants.send-live-meeting-links-bulk'); // Masowa wysyłka linków live CM
        Route::post('/send-custom-notice', [ParticipantController::class, 'sendCustomNotice'])->name('participants.send-custom-notice'); // Dowolna wiadomość do wszystkich uczestników
        Route::post('/send-access-expiry-reminders-bulk', [ParticipantController::class, 'sendAccessExpiryRemindersBulk'])->name('participants.send-access-expiry-reminders-bulk'); // Masowa wysyłka przypomnień o wygaśnięciu dostępu
        Route::post('/send-certificate-links-bulk', [ParticipantController::class, 'sendCertificateLinksBulk'])->name('participants.send-certificate-links-bulk'); // Masowa wysyłka linków do zaświadczeń
        Route::post('/bulk-access-expires', [ParticipantController::class, 'bulkSetAccessExpires'])->name('participants.bulk-set-access-expires'); // Masowe ustawienie daty wygaśnięcia dostępu
        Route::get('/certificate-emails/status', [ParticipantController::class, 'certificateEmailBatchStatus'])->name('participants.certificate-emails.status'); // Status wysyłki e-maili (batch)
        Route::post('/certificate-emails/cancel', [ParticipantController::class, 'cancelCertificateEmailBatch'])->name('participants.certificate-emails.cancel'); // Anulowanie wysyłki e-maili (batch)
        Route::post('/import', [ParticipantController::class, 'import'])->name('participants.import'); // Import CSV
        Route::post('/import-certificates', [CertificateController::class, 'importFromPubligo'])->name('certificates.import'); // Import certyfikatów z Publigo
        Route::get('/{participant}/edit', [ParticipantController::class, 'edit'])->name('participants.edit'); // Edycja uczestnika
        Route::put('/{participant}', [ParticipantController::class, 'update'])->name('participants.update'); // Aktualizacja
        Route::delete('/{participant}', [ParticipantController::class, 'destroy'])->name('participants.destroy'); // Usuwanie
        Route::get('/download-pdf', [ParticipantController::class, 'downloadParticipantsList'])->name('participants.download-pdf'); // Pobieranie listy PDF
        Route::get('/download-registry', [ParticipantController::class, 'downloadCertificateRegistry'])->name('participants.download-registry'); // Pobieranie rejestru zaświadczeń
        Route::get('/download-data-docx', [ParticipantController::class, 'downloadParticipantsDataDocx'])->name('participants.download-data-docx'); // Pobieranie edytowalnej listy DOCX z danymi
    });

    Route::get('/certificates/generate/{participant}', [CertificateController::class, 'generate'])->name('certificates.generate');
    Route::get('/certificates/{certificate}/download-pdf', [CertificateController::class, 'downloadCertificatePdf'])->name('certificates.download-pdf');
    Route::post('/certificates/{certificate}/delete-pdf', [CertificateController::class, 'deleteCertificatePdf'])->name('certificates.delete-pdf');
    Route::delete('/certificates/{certificate}', [CertificateController::class, 'destroy'])->name('certificates.destroy');
    Route::get('/courses/{course}/certificates/bulk-generate', [CertificateController::class, 'bulkGenerate'])->name('certificates.bulk-generate');
    Route::get('/courses/{course}/certificates/bulk-generate-all', [CertificateController::class, 'bulkGenerateAll'])->name('certificates.bulk-generate-all');
    Route::post('/courses/{course}/certificates/generate-all-pdfs', [CertificateController::class, 'generateAllPdfs'])->name('certificates.generate-all-pdfs');
    Route::get('/courses/{course}/certificates/pdf-generation-progress', [CertificateController::class, 'pdfGenerationProgress'])->name('certificates.pdf-generation-progress');
    Route::get('/courses/{course}/certificates/pdf-generation-status', [CertificateController::class, 'pdfGenerationStatus'])->name('certificates.pdf-generation-status');
    Route::get('/certificates/pdf-generation-status-any', [CertificateController::class, 'pdfGenerationStatusAny'])->name('certificates.pdf-generation-status-any');
    Route::post('/courses/{course}/certificates/cancel-pdf-generation', [CertificateController::class, 'cancelPdfGeneration'])->name('certificates.cancel-pdf-generation');
    Route::post('/courses/{course}/certificates/delete-pdf-files', [CertificateController::class, 'deleteCertificatePdfFiles'])->name('certificates.delete-pdf-files');
    Route::get('/courses/{course}/certificates/bulk-delete', [CertificateController::class, 'bulkDelete'])->name('certificates.bulk-delete');

    Route::get('participants/{participant}/certificate', [CertificateController::class, 'store'])->name('certificates.store');

    Route::get('/instructors', [InstructorsController::class, 'index'])->name('courses.instructors.index');
    Route::post('/instructors', [InstructorsController::class, 'store'])->name('courses.instructors.store');
    Route::get('/instructors/create', [InstructorsController::class, 'create'])->name('courses.instructors.create');
    Route::get('/instructors/{id}', [InstructorsController::class, 'show'])->name('courses.instructors.show');
    Route::get('/instructors/{id}/edit', [InstructorsController::class, 'edit'])->name('courses.instructors.edit');
    // Route::post('/instructors/{id}/update', [InstructorsController::class, 'update'])->name('courses.instructors.update');
    Route::put('/instructors/{id}', [InstructorsController::class, 'update'])->name('courses.instructors.update');
    Route::delete('/instructors/{id}', [InstructorsController::class, 'destroy'])->name('courses.instructors.destroy');

    // Ankiety
    Route::get('/surveys/bulk-report', [SurveyController::class, 'generateBulkReport'])->name('surveys.bulk-report');
    Route::get('/surveys/templates', [SurveyTemplateController::class, 'index'])->name('surveys.templates.index');
    Route::get('/surveys/templates/{template}/edit', [SurveyTemplateController::class, 'edit'])->name('surveys.templates.edit');
    Route::put('/surveys/templates/{template}', [SurveyTemplateController::class, 'update'])->name('surveys.templates.update');
    Route::post('/surveys/templates/{template}/questions', [SurveyTemplateController::class, 'storeQuestion'])->name('surveys.templates.questions.store');
    Route::put('/surveys/templates/{template}/questions/{question}', [SurveyTemplateController::class, 'updateQuestion'])->name('surveys.templates.questions.update');
    Route::delete('/surveys/templates/{template}/questions/{question}', [SurveyTemplateController::class, 'destroyQuestion'])->name('surveys.templates.questions.destroy');
    Route::get('/surveys/testimonials', [SurveyTestimonialController::class, 'index'])->name('surveys.testimonials.index');
    Route::put('/surveys/testimonials/{testimonial}', [SurveyTestimonialController::class, 'update'])->name('surveys.testimonials.update');
    Route::post('/surveys/testimonials/{testimonial}/publish', [SurveyTestimonialController::class, 'publish'])->name('surveys.testimonials.publish');
    Route::post('/surveys/testimonials/{testimonial}/unpublish', [SurveyTestimonialController::class, 'unpublish'])->name('surveys.testimonials.unpublish');
    Route::post('/surveys/testimonials/{testimonial}/feature', [SurveyTestimonialController::class, 'feature'])->name('surveys.testimonials.feature');
    Route::post('/surveys/testimonials/{testimonial}/unfeature', [SurveyTestimonialController::class, 'unfeature'])->name('surveys.testimonials.unfeature');
    Route::delete('/surveys/testimonials/{testimonial}', [SurveyTestimonialController::class, 'destroy'])->name('surveys.testimonials.destroy');
    Route::resource('surveys', SurveyController::class);
    Route::get('/courses/{course}/surveys', [SurveyController::class, 'courseSurveys'])->name('surveys.course');
    Route::get('/surveys/{survey}/report/form', [SurveyController::class, 'showReportForm'])->name('surveys.report.form');
    Route::post('/surveys/{survey}/report', [SurveyController::class, 'generateReport'])->name('surveys.report');
    Route::get('/surveys/{survey}/download-file', [SurveyController::class, 'downloadOriginalFile'])->name('surveys.download-file');
    Route::delete('/surveys/{survey}/original-file', [SurveyController::class, 'deleteOriginalFile'])->name('surveys.delete-original-file');
    Route::post('/surveys/search-course', [SurveyController::class, 'searchCourse'])->name('surveys.search-course');

    // Import ankiet
    Route::get('/courses/{course}/surveys/import', [SurveyImportController::class, 'showImportForm'])->name('surveys.import');
    Route::post('/courses/{course}/surveys/import', [SurveyImportController::class, 'import'])->name('surveys.import.store');

    Route::get('/changelog/{app}', [\App\Http\Controllers\ReleaseChangelogController::class, 'show'])
        ->whereIn('app', ['adm', 'pnedu'])
        ->name('changelog.show');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Kosz (Soft Delete Management)
    Route::prefix('trash')->name('trash.')->group(function () {
        Route::get('/', [TrashController::class, 'index'])->name('index');
        Route::post('/restore/{table}/{id}', [TrashController::class, 'restore'])->name('restore');
        Route::delete('/force-delete/{table}/{id}', [TrashController::class, 'forceDelete'])->name('force-delete');
        Route::delete('/empty-table/{table}', [TrashController::class, 'emptyTable'])->name('empty-table');
        Route::delete('/empty-all', [TrashController::class, 'emptyAll'])->name('empty-all');
    });

    // Raporty automatów (KSeF w tle, przypomnienia o wygaśnięciu, …)
    Route::prefix('ops-reports')->name('ops-reports.')->group(function () {
        Route::get('/', [OpsReportController::class, 'index'])->name('index');
        Route::get('/{opsRun}', [OpsReportController::class, 'show'])->name('show');
    });

    // Logi aktywności (Activity Logs)
    Route::prefix('activity-logs')->name('activity-logs.')->group(function () {
        Route::get('/', [ActivityLogController::class, 'index'])->name('index');
        Route::get('/statistics', [ActivityLogController::class, 'statistics'])->name('statistics');
        Route::get('/export', [ActivityLogController::class, 'export'])->name('export');
        Route::get('/user/{userId}', [ActivityLogController::class, 'userLogs'])->name('user-logs');
        Route::get('/model/{modelType}/{modelId}', [ActivityLogController::class, 'modelLogs'])->name('model-logs');
        Route::get('/{id}', [ActivityLogController::class, 'show'])->name('show');
    });

    // Księgowość — Raporty (+ Wprowadź dane z przycisku na stronie raportów; trasy data-entry bez pozycji w menu)
    Route::prefix('accounting')->name('accounting.')->group(function () {
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [AccountingController::class, 'reportsIndex'])->name('index');
        });
        Route::prefix('data-entry')->name('data-entry.')->group(function () {
            Route::get('/', [AccountingController::class, 'dataEntryIndex'])->name('index');
            Route::post('/', [AccountingController::class, 'dataEntryStore'])->name('store');
            Route::put('/{id}', [AccountingController::class, 'dataEntryUpdate'])->name('update');
            Route::delete('/{id}', [AccountingController::class, 'dataEntryDestroy'])->name('destroy');
        });
        Route::prefix('debtors')->name('debtors.')->group(function () {
            Route::get('/', [AccountingController::class, 'debtorsIndex'])->name('index');
            Route::get('/lookup', [AccountingController::class, 'debtorsLookup'])->name('lookup');
        });
        Route::prefix('collections')->name('collections.')->group(function () {
            Route::get('/', [AccountingController::class, 'collectionsIndex'])->name('index');
            Route::post('/', [AccountingController::class, 'collectionsStore'])->name('store');
            Route::get('/effectiveness', [AccountingController::class, 'collectionsEffectiveness'])->name('effectiveness');
            Route::get('/recovered-overdue', [AccountingController::class, 'collectionsRecoveredOverdue'])->name('recovered-overdue');
            Route::get('/recovered-overdue/export-csv', [AccountingController::class, 'collectionsRecoveredOverdueExportCsv'])->name('recovered-overdue.export-csv');
            Route::get('/settings', [AccountingController::class, 'collectionsSettingsEdit'])->name('settings.edit');
            Route::post('/settings', [AccountingController::class, 'collectionsSettingsUpdate'])->name('settings.update');
            Route::get('/{debtCase}', [AccountingController::class, 'collectionsShow'])->name('show');
            Route::put('/{debtCase}', [AccountingController::class, 'collectionsUpdate'])->name('update');
            Route::delete('/{debtCase}', [AccountingController::class, 'collectionsDestroy'])->name('destroy');
            Route::post('/{debtCase}/actions', [AccountingController::class, 'collectionsActionStore'])->name('actions.store');
            Route::post('/{debtCase}/contacts', [AccountingController::class, 'collectionsContactStore'])->name('contacts.store');
            Route::delete('/{debtCase}/contacts/{contact}', [AccountingController::class, 'collectionsContactDestroy'])->name('contacts.destroy');
            Route::post('/{debtCase}/sync-ifirma', [AccountingController::class, 'collectionsSyncIfirma'])->name('sync-ifirma');
            Route::post('/{debtCase}/refresh-invoice-from-order', [AccountingController::class, 'collectionsRefreshInvoiceFromOrder'])->name('refresh-invoice-from-order');
            Route::post('/{debtCase}/send-reminder', [AccountingController::class, 'collectionsSendReminder'])->name('send-reminder');
            Route::post('/{debtCase}/send-reminder-sms', [AccountingController::class, 'collectionsSendReminderSms'])->name('send-reminder-sms');
            Route::post('/{debtCase}/invoice-pdf', [AccountingController::class, 'collectionsInvoicePdfUpload'])->name('invoice-pdf.upload');
            Route::get('/{debtCase}/invoice-pdf', [AccountingController::class, 'collectionsInvoicePdfPreview'])->name('invoice-pdf.preview');
            Route::delete('/{debtCase}/invoice-pdf', [AccountingController::class, 'collectionsInvoicePdfDestroy'])->name('invoice-pdf.destroy');
            Route::get('/{debtCase}/bank-transactions/search', [AccountingController::class, 'collectionsBankTransactionSearch'])->name('bank-transactions.search');
            Route::post('/{debtCase}/bank-transactions/{transaction}/link', [AccountingController::class, 'collectionsBankTransactionLink'])->name('bank-transactions.link');
            Route::post('/{debtCase}/bank-transactions/{transaction}/mark-refunded', [AccountingController::class, 'collectionsBankTransactionMarkRefunded'])->name('bank-transactions.mark-refunded');
            Route::post('/{debtCase}/bank-matches/{match}/unlink', [AccountingController::class, 'collectionsBankTransactionUnlink'])->name('bank-matches.unlink');
            Route::post('/{debtCase}/bank-matches/{match}/register-ifirma', [AccountingController::class, 'collectionsBankTransactionRegisterIfirma'])->name('bank-matches.register-ifirma');
        });
        Route::prefix('bank-imports')->name('bank-imports.')->group(function () {
            Route::get('/', [BankStatementImportController::class, 'index'])->name('index');
            Route::post('/', [BankStatementImportController::class, 'store'])->name('store');
            Route::get('/lookup-cases', [BankStatementImportController::class, 'lookupDebtCases'])->name('lookup-cases');
            Route::get('/lookup-order-preview', [BankStatementImportController::class, 'lookupOrderPreview'])->name('lookup-order-preview');
            Route::post('/lookup-ifirma-status', [BankStatementImportController::class, 'lookupIfirmaStatus'])->name('lookup-ifirma-status');
            Route::get('/payment-reminders', [DebtPaymentReminderCampaignController::class, 'index'])->name('payment-reminders.index');
            Route::post('/payment-reminders', [DebtPaymentReminderCampaignController::class, 'store'])->name('payment-reminders.store');
            Route::get('/payment-reminders/campaigns/{campaign}', [DebtPaymentReminderCampaignController::class, 'show'])->name('payment-reminders.show');
            Route::post('/payment-reminders/campaigns/{campaign}/cancel', [DebtPaymentReminderCampaignController::class, 'cancel'])->name('payment-reminders.cancel');
            Route::get('/{bankImport}', [BankStatementImportController::class, 'show'])->name('show');
            Route::delete('/{bankImport}', [BankStatementImportController::class, 'destroy'])->name('destroy');
            Route::post('/{bankImport}/rematch', [BankStatementImportController::class, 'rematch'])->name('rematch');
            Route::post('/{bankImport}/ignore-paynow-payouts', [BankStatementImportController::class, 'ignorePayNowGatewayPayouts'])->name('ignore-paynow-payouts');
            Route::post('/{bankImport}/matches/{match}/ifirma-status', [BankStatementImportController::class, 'ifirmaStatus'])->name('matches.ifirma-status');
            Route::post('/{bankImport}/matches/{match}/register-ifirma-payment', [BankStatementImportController::class, 'registerIfirmaPayment'])->name('matches.register-ifirma-payment');
            Route::post('/{bankImport}/matches/{match}/accept', [BankStatementImportController::class, 'accept'])->name('matches.accept');
            Route::post('/{bankImport}/transactions/{transaction}/accept-package', [BankStatementImportController::class, 'acceptPackage'])->name('transactions.accept-package');
            Route::post('/{bankImport}/matches/{match}/reject', [BankStatementImportController::class, 'reject'])->name('matches.reject');
            Route::post('/{bankImport}/matches/{match}/unlink', [BankStatementImportController::class, 'unlink'])->name('matches.unlink');
            Route::post('/{bankImport}/matches/{match}/ignore', [BankStatementImportController::class, 'ignoreMatch'])->name('matches.ignore');
            Route::post('/{bankImport}/transactions/{transaction}/ignore', [BankStatementImportController::class, 'ignoreTransaction'])->name('transactions.ignore');
            Route::post('/{bankImport}/transactions/{transaction}/defer', [BankStatementImportController::class, 'deferTransaction'])->name('transactions.defer');
            Route::post('/{bankImport}/transactions/{transaction}/undefer', [BankStatementImportController::class, 'undeferTransaction'])->name('transactions.undefer');
            Route::post('/{bankImport}/transactions/{transaction}/link-case', [BankStatementImportController::class, 'linkTransactionToCase'])->name('transactions.link-case');
            Route::post('/{bankImport}/transactions/{transaction}/mark-refunded', [BankStatementImportController::class, 'markTransactionRefunded'])->name('transactions.mark-refunded');
        });

        Route::middleware('super_admin')->prefix('instructor-invoices')->name('instructor-invoices.')->group(function () {
            Route::get('/', [\App\Http\Controllers\InstructorInvoicesController::class, 'index'])->name('index');
            Route::get('/{instructorInvoice}', [\App\Http\Controllers\InstructorInvoicesController::class, 'show'])->name('show');
            Route::put('/{instructorInvoice}', [\App\Http\Controllers\InstructorInvoicesController::class, 'update'])->name('update');
            Route::delete('/{instructorInvoice}', [\App\Http\Controllers\InstructorInvoicesController::class, 'destroy'])->name('destroy');
            Route::post('/{instructorInvoice}/mark-paid', [\App\Http\Controllers\InstructorInvoicesController::class, 'markPaid'])->name('mark-paid');
            Route::post('/{instructorInvoice}/mark-unpaid', [\App\Http\Controllers\InstructorInvoicesController::class, 'markUnpaid'])->name('mark-unpaid');
            Route::delete('/{instructorInvoice}/items/{item}', [\App\Http\Controllers\InstructorInvoicesController::class, 'destroyItem'])->name('items.destroy');
        });
    });

    // Ustawienia
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('pnedu-zakupy', [PneduPurchasesController::class, 'index'])->name('pnedu-purchases.index');
        Route::get('analityka', [PneduPurchasesController::class, 'analytics'])->name('analytics.index');
        Route::post('pnedu-zakupy', [PneduPurchasesController::class, 'store'])->name('pnedu-purchases.store');
        Route::get('analityka/lejek-opt-out/{scope}/{action}', [PneduPurchasesController::class, 'funnelSkipToggle'])
            ->whereIn('scope', ['funnel', 'analytics'])
            ->whereIn('action', ['enable', 'disable'])
            ->name('pnedu-purchases.funnel-skip');
        Route::get('ankiety', [SurveySettingsController::class, 'edit'])->name('surveys.edit');
        Route::post('ankiety', [SurveySettingsController::class, 'update'])->name('surveys.update');
    });
});

require __DIR__.'/auth.php';

if (app()->environment(['local', 'testing'])) {
    Route::get('/dev/clickmeeting-embed-poc', [\App\Http\Controllers\Dev\ClickMeetingEmbedPocController::class, 'show'])
        ->name('dev.clickmeeting-embed-poc');
}

// Publiczny formularz uzupełniania danych (bez auth)
Route::get('/uzupelnij-dane/{token}', [\App\Http\Controllers\DataCompletionFormController::class, 'show'])->name('data-completion.form');
Route::post('/uzupelnij-dane/{token}', [\App\Http\Controllers\DataCompletionFormController::class, 'store'])->name('data-completion.form.store');

// Webhook dla Publigo.pl - bez CSRF protection
Route::post('/api/publigo/webhook', [PubligoController::class, 'webhook'])
    ->middleware('publigo.webhook')
    ->name('publigo.webhook')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);

Route::post('/api/publigo/webhook-test', [PubligoController::class, 'webhookTest'])
    ->name('publigo.webhook.test')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class]);
