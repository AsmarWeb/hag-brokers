<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminShipmentController;
use App\Http\Controllers\Admin\AdminQuotationController;
use App\Http\Controllers\Admin\AdminCustomerController;
use App\Http\Controllers\Admin\AdminUserController;

use App\Http\Controllers\Admin\AdminDocumentController;

use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\AdminPortController;
use App\Http\Controllers\Admin\AdminCarrierController;
use App\Http\Controllers\Admin\AdminCompanySettingController;
use App\Http\Controllers\Admin\AdminVesselController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AccountDeletionConfirmationController;
use App\Http\Controllers\AccountDeletionRequestController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\PublicContactController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuickRfqController;

use App\Http\Controllers\OpportunityController;

/*
|--------------------------------------------------------------------------
| Language
|--------------------------------------------------------------------------
*/

Route::get('/language/{locale}', function (string $locale) {
    if (! in_array($locale, ['en', 'ar'])) {
        abort(400);
    }

    session(['locale' => $locale]);

    return redirect(app(\App\Services\Seo\PublicSeo::class)->languageReturn(request(), $locale));
})->name('language.switch');



// Public account deletion request and email ownership verification.
Route::get('/account-deletion', [
    AccountDeletionRequestController::class,
    'create',
])->middleware('throttle:30,1')->name('account-deletion.request');

Route::post('/account-deletion', [
    AccountDeletionRequestController::class,
    'store',
])->middleware('throttle:5,1,account-deletion-request:')->name('account-deletion.request.store');

Route::get('/account-deletion/request/{token}', [
    AccountDeletionRequestController::class,
    'showVerification',
])
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:10,1')
    ->name('account-deletion.request.verify.show');

Route::post('/account-deletion/request/{token}', [
    AccountDeletionRequestController::class,
    'verify',
])
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:5,1')
    ->name('account-deletion.request.verify');

// Public account deletion confirmation (no login required).
Route::get('/account-deletion/confirm/{token}', [
    AccountDeletionConfirmationController::class,
    'show',
])
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:10,1')
    ->name('account-deletion.confirm.show');

Route::post('/account-deletion/confirm/{token}', [
    AccountDeletionConfirmationController::class,
    'confirm',
])
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:5,1')
    ->name('account-deletion.confirm');

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/

Route::middleware('maintenance.check')->group(function () {
    Route::get('/freight/sailings', [\App\Http\Controllers\FreightSailingController::class, 'index'])
        ->middleware('throttle:60,1')->name('freight.sailings');
    Route::get('/freight/rates', [\App\Http\Controllers\FreightRateController::class, 'page'])
        ->middleware('throttle:60,1')->name('freight.rates');

    // Public request forms. A guest may prepare a draft; account checks happen at final confirmation.
    Route::get('/quotations/create', [QuotationController::class, 'create'])
        ->middleware([\App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:30,1'])->name('quotations.create');
    Route::post('/quotations', [QuotationController::class, 'store'])
        ->middleware([\App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:10,1,freight-quotation-draft:'])->name('quotations.store');
    Route::get('/quotations/continue/{draft}', [QuotationController::class, 'resume'])
        ->whereUuid('draft')->middleware(['auth', 'verified', \App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:30,1'])->name('quotations.resume');
    Route::post('/quotations/continue/{draft}', [QuotationController::class, 'complete'])
        ->whereUuid('draft')->middleware(['auth', 'verified', \App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:10,1,freight-quotation-submit:'])->name('quotations.resume.submit');

    Route::post('/freight/rates/{rate}/select', [\App\Http\Controllers\FreightRateSelectionController::class, 'store'])
        ->whereNumber('rate')->middleware([\App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:10,1,freight-rate-selection:'])->name('freight.rates.select');
    Route::get('/freight/rate-selection/continue/{draft}', [\App\Http\Controllers\FreightRateSelectionController::class, 'resume'])
        ->whereUuid('draft')->middleware(['auth', 'verified', \App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:30,1'])->name('freight.rates.resume');
    Route::post('/freight/rate-selection/continue/{draft}', [\App\Http\Controllers\FreightRateSelectionController::class, 'complete'])
        ->whereUuid('draft')->middleware(['auth', 'verified', \App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:10,1,freight-rate-submit:'])->name('freight.rates.resume.submit');
    Route::get('/freight/sailings/{sailing}/select', [\App\Http\Controllers\FreightSailingController::class, 'select'])
        ->whereNumber('sailing')->middleware([\App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:30,1'])->name('freight.sailings.select');


    // Public website routes

    Route::get('/', [HomeController::class, 'index'])
        ->name('home');
});

/*
|--------------------------------------------------------------------------
| Authenticated
|--------------------------------------------------------------------------
*/

Route::get('/carrier/join/{token}', [\App\Http\Controllers\CarrierPartnerController::class, 'onboarding'])
    ->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:20,1,carrier-join-view:')->name('carrier.onboarding.show');
Route::post('/carrier/join/{token}', [\App\Http\Controllers\CarrierPartnerController::class, 'register'])
    ->where('token', '[A-Za-z0-9]{64}')->middleware(['guest', 'throttle:5,1,carrier-register:'])->name('carrier.onboarding.register');

Route::middleware(['auth', \App\Http\Middleware\EnsureUserNotBlocked::class, \App\Http\Middleware\EnsureCompanyEmailVerified::class, 'throttle:30,1,carrier-web:'])
    ->prefix('carrier')->name('carrier.')->group(function () {
        Route::get('/invitations/{token}', [\App\Http\Controllers\CarrierPartnerController::class, 'show'])
            ->where('token', '[A-Za-z0-9]{64}')->name('invitation.show');
        Route::post('/invitations/{token}', [\App\Http\Controllers\CarrierPartnerController::class, 'accept'])
            ->where('token', '[A-Za-z0-9]{64}')->name('invitation.accept');
        Route::get('/freight-bookings', [\App\Http\Controllers\CarrierFreightRateBookingController::class, 'index'])->name('freight-bookings.index');
        Route::get('/freight-bookings/{booking}', [\App\Http\Controllers\CarrierFreightRateBookingController::class, 'show'])->whereNumber('booking')->name('freight-bookings.show');
        Route::patch('/freight-bookings/{booking}/decision', [\App\Http\Controllers\CarrierFreightRateBookingController::class, 'decision'])
            ->whereNumber('booking')->middleware('throttle:10,1,carrier-booking-decision:')->name('freight-bookings.decision');
        Route::get('/schedules', [\App\Http\Controllers\CarrierScheduleController::class, 'index'])->name('schedules.index');
        Route::get('/schedules/template', [\App\Http\Controllers\CarrierScheduleController::class, 'template'])->name('schedules.template');
        Route::post('/schedules', [\App\Http\Controllers\CarrierScheduleController::class, 'preview'])
            ->middleware('throttle:10,1,carrier-schedule-preview:')->name('schedules.preview');
        Route::post('/schedules/submit', [\App\Http\Controllers\CarrierScheduleController::class, 'submit'])
            ->middleware('throttle:10,1,carrier-schedule-submit:')->name('schedules.submit');
        Route::get('/fleet', [\App\Http\Controllers\CarrierPartnerController::class, 'fleet'])->name('fleet');
        Route::post('/fleet/requests', [\App\Http\Controllers\CarrierVesselRequestController::class, 'store'])
            ->middleware('throttle:10,1,carrier-vessels:')->name('fleet.requests.store');
        Route::patch('/profile', [\App\Http\Controllers\CarrierPartnerController::class, 'updateProfile'])->name('profile.update');
        Route::post('/api-token', [\App\Http\Controllers\CarrierPartnerController::class, 'issueToken'])->middleware('throttle:5,1,carrier-token:')->name('token.issue');
        Route::delete('/api-token', [\App\Http\Controllers\CarrierPartnerController::class, 'revokeToken'])->middleware('throttle:5,1,carrier-token:')->name('token.revoke');
    });

Route::middleware(['auth', 'verified', \App\Http\Middleware\EnsureUserNotBlocked::class])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [
        DashboardController::class,
        'index',
    ])->name('dashboard');

    Route::get('/dashboard/freight/sailings', [\App\Http\Controllers\FreightSailingController::class, 'index'])
        ->middleware('throttle:60,1')->name('dashboard.freight.sailings');


    /*
    |--------------------------------------------------------------------------
    | Shipments
    |--------------------------------------------------------------------------
    */

    Route::middleware(\App\Http\Middleware\EnsureCompanyWorkspace::class)->group(function () {
    Route::get('/shipments', [
        ShipmentController::class,
        'index',
    ])->name('shipments.index');

    Route::get('/shipments/{shipment}', [
        ShipmentController::class,
        'show',
    ])->name('shipments.show');

    Route::get('/shipments/{shipment}/tracking', [
        ShipmentController::class,
        'tracking',
    ])->name('shipments.tracking');


    /*
    |--------------------------------------------------------------------------
    | Shipment Documents
    |--------------------------------------------------------------------------
    */

    Route::get('/shipments/{shipment}/documents', [
        DocumentController::class,
        'index',
    ])->name('shipments.documents.index');

    Route::post('/shipments/{shipment}/documents', [
        DocumentController::class,
        'store',
    ])->name('shipments.documents.store');


    /*
    |--------------------------------------------------------------------------
    | Quotations
    |--------------------------------------------------------------------------
    */

    Route::get('/quotations', [
        QuotationController::class,
        'index',
    ])->name('quotations.index');






    Route::get('/quotations/{quotation}', [
        QuotationController::class,
        'show',
    ])->name('quotations.show');

    Route::post('/quotations/{quotation}/freight-booking/accept', [\App\Http\Controllers\FreightBookingController::class, 'accept'])
        ->middleware('throttle:15,1')->name('quotations.freight-booking.accept');



    /*
|--------------------------------------------------------------------------
| Notifications
|--------------------------------------------------------------------------
*/

    });

    Route::get('/notifications', [
        NotificationController::class,
        'index',
    ])->name('notifications.index');

    Route::patch('/notifications/read-all', [
        NotificationController::class,
        'markAllRead',
    ])->name('notifications.markAllRead');

    Route::get('/notifications/{notification}', [
        NotificationController::class,
        'show',
    ])->name('notifications.show');

    Route::patch('/notifications/{notification}/read', [
        NotificationController::class,
        'markRead',
    ])->name('notifications.markRead');

    Route::delete('/notifications/{notification}', [
        NotificationController::class,
        'destroy',
    ])->name('notifications.destroy');


    /*
    |--------------------------------------------------------------------------
    | Profile
    |--------------------------------------------------------------------------
    */

    Route::get('/profile', [
        ProfileController::class,
        'edit',
    ])->name('profile.edit');

    Route::patch('/profile', [
        ProfileController::class,
        'update',
    ])->name('profile.update');

    Route::delete('/profile', [
        ProfileController::class,
        'destroy',
    ])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Opportunities
|--------------------------------------------------------------------------
*/

Route::view('/about', 'public.about')->name('about');
Route::get('/contact', [PublicContactController::class, 'show'])
    ->middleware('throttle:30,1')->name('contact.show');
Route::post('/contact', [PublicContactController::class, 'store'])
    ->middleware('throttle:5,1,public-contact:')->name('contact.store');

Route::get('/legal/{slug}', [\App\Http\Controllers\LegalDocumentController::class, 'show'])->where('slug','privacy|terms')->name('legal.show');

Route::get('/robots.txt', [\App\Http\Controllers\SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [\App\Http\Controllers\SeoController::class, 'index'])->name('seo.sitemap.index');
Route::get('/sitemaps/pages.xml', [\App\Http\Controllers\SeoController::class, 'pages'])->name('seo.sitemap.pages');
Route::get('/sitemaps/opportunities-{page}.xml', [\App\Http\Controllers\SeoController::class, 'opportunities'])->where('page', '[1-9][0-9]{0,5}')->name('seo.sitemap.opportunities');

Route::get('/opportunities', [
    OpportunityController::class,
    'index',
])->name('opportunities.index');

Route::get('/opportunities/create', [OpportunityController::class, 'create'])
    ->middleware([\App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:30,1'])->name('opportunities.create');
Route::post('/opportunities', [OpportunityController::class, 'store'])
    ->middleware([\App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:10,1,opportunity-publication-draft:'])->name('opportunities.store');
Route::get('/opportunities/continue/{draft}', [OpportunityController::class, 'resumePublication'])
    ->whereUuid('draft')->middleware(['auth', 'verified', \App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:30,1'])->name('opportunities.create.resume');
Route::post('/opportunities/continue/{draft}', [OpportunityController::class, 'completePublication'])
    ->whereUuid('draft')->middleware(['auth', 'verified', \App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:10,1,opportunity-publication-submit:'])->name('opportunities.create.resume.submit');

Route::post('/company/opportunity-assistant', \App\Http\Controllers\OpportunityAssistantController::class)
    ->middleware(['auth', \App\Http\Middleware\EnsureUserNotBlocked::class, \App\Http\Middleware\EnsureCompanyEmailVerified::class, \App\Http\Middleware\EnsureCompanyWorkspace::class, 'throttle:4,1'])->name('company.opportunity-assistant');

Route::get('/opportunities/{opportunity:slug}', [
    OpportunityController::class,
    'show',
])->name('opportunities.show');

Route::get('/opportunities/{opportunity:slug}/interest', [
    OpportunityController::class,
    'interest',
])->middleware([\App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:30,1'])->name('opportunities.interest');

Route::post('/opportunities/{opportunity:slug}/interest', [
    OpportunityController::class,
    'storeInterest',
])->middleware([\App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:10,1,opportunity-interest-draft:'])->name('opportunities.interest.store');

Route::get('/opportunities/interest/continue/{draft}', [
    OpportunityController::class,
    'resumeInterest',
])->whereUuid('draft')->middleware(['auth', 'verified', \App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:30,1'])->name('opportunities.interest.resume');

Route::post('/opportunities/interest/continue/{draft}', [
    OpportunityController::class,
    'completeInterest',
])->whereUuid('draft')->middleware(['auth', 'verified', \App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:10,1,opportunity-interest-submit:'])->name('opportunities.interest.resume.submit');


Route::get('/bring-a-deal', [LeadController::class, 'create'])
    ->name('leads.create');

Route::post('/bring-a-deal', [LeadController::class, 'store'])
    ->name('leads.store');


// Dedicated HAG maritime cargo and open-vessel board. Legacy opportunities remain separate.
Route::middleware('maintenance.check')->group(function () {
    Route::get('/quick-rfq', [QuickRfqController::class, 'create'])
        ->middleware('throttle:30,1')->name('quick-rfq.create');
    Route::get('/quick-rfq/{kind}/{reference}', [QuickRfqController::class, 'create'])
        ->where(['kind' => 'cargo|vessel', 'reference' => '[A-Z0-9-]{6,24}'])
        ->middleware('throttle:30,1')->name('quick-rfq.board.create');
    Route::post('/quick-rfq', [QuickRfqController::class, 'store'])
        ->middleware([\App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:8,1,quick-rfq-submit:'])
        ->name('quick-rfq.store');
});
Route::middleware('maintenance.check')->group(function () {
    Route::get('/maritime-board', [\App\Http\Controllers\MarineBoardController::class, 'index'])
        ->middleware('throttle:60,1')->name('maritime-board.index');
    Route::get('/maritime-board/submit/{kind}', [\App\Http\Controllers\MarineBoardController::class, 'create'])
        ->where('kind', 'cargo|vessel')->middleware('throttle:30,1')->name('maritime-board.submit.create');
    Route::post('/maritime-board/submit/{kind}', [\App\Http\Controllers\MarineBoardController::class, 'store'])
        ->where('kind', 'cargo|vessel')->middleware([\App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:8,1,marine-board-submit:'])->name('maritime-board.submit.store');
    Route::get('/maritime-board/inquiry/{kind}/{reference}', [\App\Http\Controllers\MarineBoardController::class, 'inquiryForm'])
        ->where(['kind' => 'cargo|vessel', 'reference' => '[A-Z0-9-]{6,24}'])->middleware('throttle:30,1')->name('maritime-board.inquiry.create');
    Route::post('/maritime-board/inquiry/{kind}/{reference}', [\App\Http\Controllers\MarineBoardController::class, 'inquire'])
        ->where(['kind' => 'cargo|vessel', 'reference' => '[A-Z0-9-]{6,24}'])->middleware([\App\Http\Middleware\EnsureUserNotBlocked::class, 'throttle:6,1,marine-board-inquiry:'])->name('maritime-board.inquiry.store');
});

// ======================================================
// ADMIN + SUPER ADMIN
// ======================================================

Route::middleware(['auth', 'verified', \App\Http\Middleware\EnsureUserNotBlocked::class, 'role:super-admin|admin',])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/maritime-board', [\App\Http\Controllers\Admin\AdminMarineBoardController::class, 'index'])->name('maritime-board.index');
        Route::patch('/maritime-board/{kind}/{listing}/review', [\App\Http\Controllers\Admin\AdminMarineBoardController::class, 'review'])
            ->where(['kind' => 'cargo|vessel', 'listing' => '[0-9]+'])->middleware('throttle:20,1')->name('maritime-board.review');
        Route::patch('/maritime-board/inquiries/{inquiry}', [\App\Http\Controllers\Admin\AdminMarineBoardController::class, 'updateInquiry'])
            ->whereNumber('inquiry')->middleware('throttle:20,1')->name('maritime-board.inquiries.update');
        Route::get('/freight-bookings', [\App\Http\Controllers\Admin\AdminFreightRateBookingController::class, 'index'])->name('freight-bookings.index');
        Route::get('/freight-bookings/{booking}', [\App\Http\Controllers\Admin\AdminFreightRateBookingController::class, 'show'])->whereNumber('booking')->name('freight-bookings.show');
        Route::patch('/freight-bookings/{booking}/status', [\App\Http\Controllers\Admin\AdminFreightRateBookingController::class, 'updateStatus'])->whereNumber('booking')->middleware('throttle:20,1')->name('freight-bookings.status');

        Route::get('/freight-rates', [\App\Http\Controllers\Admin\AdminFreightRateController::class, 'index'])->name('freight-rates.index');
        Route::post('/freight-rates/sources', [\App\Http\Controllers\Admin\AdminFreightRateController::class, 'storeSource'])->middleware('throttle:20,1')->name('freight-rates.sources.store');
        Route::put('/freight-rates/sources/{source}', [\App\Http\Controllers\Admin\AdminFreightRateController::class, 'updateSource'])->middleware('throttle:20,1')->name('freight-rates.sources.update');
        Route::patch('/freight-rates/sources/{source}/toggle', [\App\Http\Controllers\Admin\AdminFreightRateController::class, 'toggleSource'])->middleware('throttle:20,1')->name('freight-rates.sources.toggle');
        Route::get('/freight-rates/create', [\App\Http\Controllers\Admin\AdminFreightRateController::class, 'create'])->name('freight-rates.create');
        Route::post('/freight-rates', [\App\Http\Controllers\Admin\AdminFreightRateController::class, 'store'])->middleware('throttle:30,1')->name('freight-rates.store');
        Route::get('/freight-rates/{rate}/edit', [\App\Http\Controllers\Admin\AdminFreightRateController::class, 'edit'])->name('freight-rates.edit');
        Route::put('/freight-rates/{rate}', [\App\Http\Controllers\Admin\AdminFreightRateController::class, 'update'])->middleware('throttle:30,1')->name('freight-rates.update');
        Route::delete('/freight-rates/{rate}', [\App\Http\Controllers\Admin\AdminFreightRateController::class, 'destroy'])->middleware('throttle:10,1')->name('freight-rates.destroy');
        Route::prefix('freight-sailings/import')->name('freight-sailings.')->middleware('throttle:15,1')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\AdminSailingImportController::class, 'show'])->name('import');
            Route::get('/template', [\App\Http\Controllers\Admin\AdminSailingImportController::class, 'template'])->name('import.template');
            Route::post('/', [\App\Http\Controllers\Admin\AdminSailingImportController::class, 'preview'])->name('import.preview');
            Route::post('/publish', [\App\Http\Controllers\Admin\AdminSailingImportController::class, 'publish'])->name('import.publish');
        });

        Route::get('freight-sailings/carrier-submissions', [\App\Http\Controllers\CarrierScheduleController::class, 'queue'])
            ->name('freight-sailings.carrier-queue');
        Route::get('freight-sailings/carrier-submissions/{submission}', [\App\Http\Controllers\CarrierScheduleController::class, 'show'])
            ->name('freight-sailings.carrier-review');
        Route::patch('freight-sailings/carrier-submissions/{submission}', [\App\Http\Controllers\CarrierScheduleController::class, 'review'])
            ->middleware('throttle:20,1,carrier-schedule-review:')->name('freight-sailings.carrier-review.store');

        Route::resource('freight-sailings', \App\Http\Controllers\Admin\AdminFreightSailingController::class)
            ->parameters(['freight-sailings' => 'sailing'])
            ->only(['index', 'create', 'store', 'edit', 'update']);
        Route::patch('freight-sailings/{sailing}/cancel', [\App\Http\Controllers\Admin\AdminFreightSailingController::class, 'cancel'])
            ->name('freight-sailings.cancel');

        Route::get(
            '/company',
            [AdminCompanySettingController::class, 'edit']
        )->name('company.edit');

        Route::put(
            '/company',
            [AdminCompanySettingController::class, 'update']
        )->name('company.update');

        // Phase 9D: read-only approved deal and commission reports.
        Route::get('/finance', [\App\Http\Controllers\Admin\AdminFinancialReportController::class, 'index'])->name('finance.index');
        Route::get('/finance/{deal}', [\App\Http\Controllers\Admin\AdminFinancialReportController::class, 'show'])->name('finance.show');

        // Phase 9D.2A: internal invoice drafts only.
        Route::get('/invoice-drafts', [\App\Http\Controllers\Admin\AdminInvoiceDraftController::class, 'index'])->name('invoice-drafts.index');
        Route::get('/invoice-drafts/{invoiceDraft}', [\App\Http\Controllers\Admin\AdminInvoiceDraftController::class, 'show'])->name('invoice-drafts.show');
        Route::patch('/invoice-drafts/{invoiceDraft}', [\App\Http\Controllers\Admin\AdminInvoiceDraftController::class, 'update'])->name('invoice-drafts.update');
        Route::post('/commissions/{commission}/invoice-draft', [\App\Http\Controllers\Admin\AdminInvoiceDraftController::class, 'store'])->name('invoice-drafts.store');

        // Phase 9D.2B: explicit review and immutable invoice issuance.
        Route::get('/platform/billing', [\App\Http\Controllers\Admin\AdminCompanyBillingController::class, 'index'])->name('platform.billing');
        Route::get('/platform/companies', [\App\Http\Controllers\Admin\AdminCompanyWorkspaceController::class, 'index'])->name('platform.index');
        Route::post('/platform/companies', [\App\Http\Controllers\Admin\AdminCompanyWorkspaceController::class, 'store'])->name('platform.store');
        Route::get('/platform/companies/{workspace}', [\App\Http\Controllers\Admin\AdminCompanyWorkspaceController::class, 'show'])->name('platform.show');
        Route::post('/platform/companies/{workspace}/members', [\App\Http\Controllers\Admin\AdminCompanyWorkspaceController::class, 'member'])->name('platform.members');
        Route::delete('/platform/companies/{workspace}/members/{member}', [\App\Http\Controllers\Admin\AdminCompanyWorkspaceController::class, 'remove'])->name('platform.members.remove');
        Route::post('/platform/companies/{workspace}/trial', [\App\Http\Controllers\Admin\AdminCompanyWorkspaceController::class, 'trial'])->name('platform.trial');
        Route::post('/platform/companies/{workspace}/status', [\App\Http\Controllers\Admin\AdminCompanyWorkspaceController::class, 'status'])->name('platform.status');
        Route::post('/platform/closure-requests/{closure}/approve', [\App\Http\Controllers\Admin\AdminCompanyWorkspaceClosureController::class, 'approve'])->middleware('throttle:10,1')->name('platform.closure.approve');
        Route::post('/platform/closure-requests/{closure}/reject', [\App\Http\Controllers\Admin\AdminCompanyWorkspaceClosureController::class, 'reject'])->middleware('throttle:10,1')->name('platform.closure.reject');
        Route::get('/invoices', [\App\Http\Controllers\Admin\AdminInvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/{invoice}/payments', [\App\Http\Controllers\Admin\AdminInvoicePaymentController::class, 'show'])->name('invoices.payments');
        Route::post('/invoices/{invoice}/payments', [\App\Http\Controllers\Admin\AdminInvoicePaymentController::class, 'store'])->name('invoices.payments.store');
        Route::post('/invoices/{invoice}/payments/{payment}/reverse', [\App\Http\Controllers\Admin\AdminInvoicePaymentController::class, 'reverse'])->name('invoices.payments.reverse');
        Route::get('/invoices/{invoice}/pdf/{language}', [\App\Http\Controllers\Admin\AdminInvoicePdfController::class, 'download'])->where('language', 'ar|en')->name('invoices.pdf');
        Route::get('/invoices/{invoice}', [\App\Http\Controllers\Admin\AdminInvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/invoice-drafts/{invoiceDraft}/review', [\App\Http\Controllers\Admin\AdminInvoiceController::class, 'review'])->name('invoices.review');
        Route::post('/invoice-drafts/{invoiceDraft}/preview', [\App\Http\Controllers\Admin\AdminInvoiceController::class, 'preview'])->name('invoices.preview');
        Route::post('/invoice-drafts/{invoiceDraft}/issue', [\App\Http\Controllers\Admin\AdminInvoiceController::class, 'issue'])->name('invoices.issue');

        // Dashboard
        Route::get('/dashboard', [
            AdminDashboardController::class,
            'index',
        ])->name('dashboard');

        Route::resource('leads', \App\Http\Controllers\Admin\AdminLeadController::class);

        Route::resource('contacts', \App\Http\Controllers\Admin\AdminContactController::class);

        Route::resource('activities', \App\Http\Controllers\Admin\AdminActivityController::class);

        Route::resource('tasks', \App\Http\Controllers\Admin\AdminTaskController::class);

        Route::post('/opportunities/{opportunity}/moderation', [\App\Http\Controllers\Admin\AdminOpportunityController::class, 'moderate'])->middleware('throttle:30,1')->name('opportunities.moderate');
        Route::get('/opportunities/{opportunity}/offers',[\App\Http\Controllers\CompanyTradeOfferController::class,'adminComparison'])->name('trade-offers.comparison');
        Route::get('/trade-offers/{offer}/room',[\App\Http\Controllers\TradeOfferRoomController::class,'adminShow'])->name('trade-offers.room');
        Route::get('/trade-offers/{offer}',[\App\Http\Controllers\CompanyTradeOfferController::class,'adminShow'])->name('trade-offers.show');
        Route::get('/trade-offers/{offer}/attachments/{file}',[\App\Http\Controllers\CompanyTradeOfferController::class,'adminDownload'])->whereNumber('file')->name('trade-offers.download');
        Route::resource('opportunities', \App\Http\Controllers\Admin\AdminOpportunityController::class)->only(['index', 'show']);

        // Maritime Deal Operations Center (read-only workbench and detail view).
        Route::get('/deals', [\App\Http\Controllers\Admin\AdminDealController::class, 'index'])->name('deals.index');
        Route::get('/deals/{deal}', [\App\Http\Controllers\Admin\AdminDealController::class, 'show'])->whereNumber('deal')->name('deals.show');


        // Phase 9B: approve agreement and lock commission.
        Route::patch(
            '/deals/{deal}/agreements/{agreement}/approve',
            [\App\Http\Controllers\Admin\AdminDealApprovalController::class, 'approve']
        )->middleware('can:approve-deal-agreement')->name('deals.agreements.approve');

        // Phase 9B: agreement drafts (admin only).
        Route::post(
            '/deals/{deal}/agreements',
            [\App\Http\Controllers\Admin\AdminDealAgreementController::class, 'store']
        )->name('deals.agreements.store');

        // Phase 9B: create a draft deal from an approved quotation.
        Route::post(
            '/quotations/{quotation}/deals',
            [\App\Http\Controllers\Admin\AdminDealController::class, 'storeFromQuotation']
        )->name('quotations.deals.store');

        // Phase 2: immutable maritime deal document workflow.
        Route::get('/deal-documents', [\App\Http\Controllers\Admin\AdminDealDocumentController::class, 'index'])->name('deal-documents.index');
        Route::get('/deal-documents/create', [\App\Http\Controllers\Admin\AdminDealDocumentController::class, 'chooseDeal'])->name('deal-documents.choose');
        Route::get('/deal-documents/start', [\App\Http\Controllers\Admin\AdminDealDocumentController::class, 'start'])->name('deal-documents.start');
        Route::get('/deals/{deal}/documents/create', [\App\Http\Controllers\Admin\AdminDealDocumentController::class, 'create'])->whereNumber('deal')->name('deals.documents.create');
        Route::post('/deals/{deal}/documents', [\App\Http\Controllers\Admin\AdminDealDocumentController::class, 'store'])->whereNumber('deal')->name('deals.documents.store');
        Route::get('/deal-documents/{dealDocument}', [\App\Http\Controllers\Admin\AdminDealDocumentController::class, 'show'])->whereNumber('dealDocument')->name('deal-documents.show');
        Route::get('/deal-documents/{dealDocument}/edit', [\App\Http\Controllers\Admin\AdminDealDocumentController::class, 'edit'])->whereNumber('dealDocument')->name('deal-documents.edit');
        Route::put('/deal-documents/{dealDocument}', [\App\Http\Controllers\Admin\AdminDealDocumentController::class, 'update'])->whereNumber('dealDocument')->name('deal-documents.update');
        Route::post('/deal-documents/{dealDocument}/prepare', [\App\Http\Controllers\Admin\AdminDealDocumentController::class, 'prepare'])->whereNumber('dealDocument')->name('deal-documents.prepare');
        Route::post('/deal-documents/{dealDocument}/parties/{party}/signature', [\App\Http\Controllers\Admin\AdminDealDocumentController::class, 'recordSignature'])->whereNumber('dealDocument')->whereNumber('party')->name('deal-documents.parties.signature');
        Route::get('/deal-documents/{dealDocument}/parties/{party}/evidence', [\App\Http\Controllers\Admin\AdminDealDocumentController::class, 'downloadEvidence'])->whereNumber('dealDocument')->whereNumber('party')->name('deal-documents.parties.evidence');

        // Shipments
        Route::resource(
            'shipments',
            AdminShipmentController::class
        );


        // Quotations
        Route::get('/quotations', [
            AdminQuotationController::class,
            'index',
        ])->name('quotations.index');

        Route::get('/quotations/{quotation}', [
            AdminQuotationController::class,
            'show',
        ])->name('quotations.show');

        Route::post('/quotations/{quotation}/freight-booking/offer', [\App\Http\Controllers\FreightBookingController::class, 'publish'])
            ->middleware('throttle:15,1')->name('quotations.freight-booking.publish');
        Route::post('/quotations/{quotation}/freight-booking/confirm', [\App\Http\Controllers\FreightBookingController::class, 'confirm'])
            ->middleware('throttle:15,1')->name('quotations.freight-booking.confirm');

        Route::patch('/quotations/{quotation}/status', [
            AdminQuotationController::class,
            'updateStatus',
        ])->name('quotations.status');

        Route::patch('/quotations/{quotation}/assign', [
            AdminQuotationController::class,
            'assign',
        ])->name('quotations.assign');

        Route::post('/quotations/{quotation}/offers', [
            \App\Http\Controllers\Admin\AdminQuotationOfferController::class,
            'store',
        ])->name('quotations.offers.store');

        Route::patch('/quotations/{quotation}/offers/{offer}/approve', [
            \App\Http\Controllers\Admin\AdminQuotationOfferController::class,
            'approve',
        ])->name('quotations.offers.approve');

        Route::post('/quotations/{quotation}/final-pdf', [
            \App\Http\Controllers\Admin\AdminFinalQuotationPdfController::class,
            'store',
        ])->name('quotations.final-pdf.store');

        Route::patch('/quotations/{quotation}/final-pdf/{document}/approve', [
            \App\Http\Controllers\Admin\AdminFinalQuotationApprovalController::class,
            'approve',
        ])->name('quotations.final-pdf.approve');

        Route::post('/quotations/{quotation}/final-pdf/{document}/send', [
            \App\Http\Controllers\Admin\AdminQuotationDeliveryController::class,
            'store',
        ])->name('quotations.final-pdf.send');




        Route::get('/account-center', [\App\Http\Controllers\Admin\AdminAccountCenterController::class,'index'])->name('account-center.index');
        Route::put('/account-center/legal/{slug}', [\App\Http\Controllers\Admin\AdminAccountCenterController::class,'save'])->where('slug','privacy|terms')->name('account-center.legal');
        Route::post('/account-center/requests/{id}/review', [\App\Http\Controllers\Admin\AdminAccountCenterController::class,'review'])->whereNumber('id')->name('account-center.review');
        Route::post('/account-center/requests/{id}/send-confirmation', [\App\Http\Controllers\Admin\AdminAccountCenterController::class, 'sendConfirmation'])->whereNumber('id')->name('account-center.send-confirmation');
        Route::post('/account-center/requests/{id}/complete-deletion', [\App\Http\Controllers\Admin\AdminAccountCenterController::class, 'completeDeletion'])->whereNumber('id')->name('account-center.complete-deletion');
        Route::post('/account-center/requests/{id}/reject', [\App\Http\Controllers\Admin\AdminAccountCenterController::class, 'reject'])->whereNumber('id')->name('account-center.reject');
        Route::get('/mobile-app', [\App\Http\Controllers\Admin\AdminMobileAppController::class, 'edit'])->name('mobile-app.edit');
        Route::put('/mobile-app', [\App\Http\Controllers\Admin\AdminMobileAppController::class, 'update'])->name('mobile-app.update');
        Route::get('/settings', [AdminSettingController::class, 'edit'])
            ->name('settings.edit');

        Route::put('/settings', [AdminSettingController::class, 'update'])
            ->name('settings.update');


        // Customers
        Route::resource('customers', AdminCustomerController::class);

        Route::resource('ports', AdminPortController::class);

        Route::post('carriers/{carrier}/invitations', [\App\Http\Controllers\CarrierPartnerController::class, 'invite'])
            ->middleware('throttle:10,1')->name('carriers.invitations.store');
        Route::patch('carriers/{carrier}/invitations/{invitation}/revoke', [\App\Http\Controllers\CarrierPartnerController::class, 'revoke'])
            ->middleware('throttle:10,1')->name('carriers.invitations.revoke');

        Route::resource('carriers', AdminCarrierController::class);

        Route::get('vessels/partner-requests', [\App\Http\Controllers\CarrierVesselRequestController::class, 'index'])
            ->name('vessels.partner-requests.index');
        Route::patch('vessels/partner-requests/{proposal}', [\App\Http\Controllers\CarrierVesselRequestController::class, 'review'])
            ->middleware('throttle:30,1,carrier-vessel-review:')->name('vessels.partner-requests.review');
        Route::resource('vessels', AdminVesselController::class);


        // Users
        Route::resource('users', AdminUserController::class)
            ->names('users');

        Route::patch(
            '/users/{user}/customer',
            [AdminUserController::class, 'updateCustomer']
        )->name('users.customer');

        Route::patch('/users/{user}/block', [AdminUserController::class, 'block'])
            ->middleware('throttle:10,1')->name('users.block');
        Route::patch('/users/{user}/unblock', [AdminUserController::class, 'unblock'])
            ->middleware('throttle:10,1')->name('users.unblock');

        /*
|--------------------------------------------------------------------------
| Document Center
|--------------------------------------------------------------------------
*/

        Route::get('/documents', [AdminDocumentController::class, 'index'])
            ->name('documents.index');

        Route::get('/documents/create', [AdminDocumentController::class, 'create'])
            ->name('documents.create');

        Route::post('/documents', [AdminDocumentController::class, 'store'])
            ->name('documents.store');

        Route::get('/documents/generate-pdf', [AdminDocumentController::class, 'pdfCreate'])
            ->name('documents.pdf.create');

        Route::post(
            '/documents/preview-pdf',
            [AdminDocumentController::class, 'previewPdf']
        )->name('documents.pdf.preview');

        Route::post('/documents/generate-pdf', [AdminDocumentController::class, 'generatePdf'])
            ->name('documents.pdf.generate');

        Route::get('/documents/{document}/edit', [AdminDocumentController::class, 'edit'])
            ->name('documents.edit');

        Route::put('/documents/{document}', [AdminDocumentController::class, 'update'])
            ->name('documents.update');

        Route::get('/documents/{document}/versions', [AdminDocumentController::class, 'versions'])
            ->name('documents.versions');

        Route::post('/documents/{document}/versions', [AdminDocumentController::class, 'uploadVersion'])
            ->name('documents.versions.store');

        Route::get('/documents/{document}/download', [AdminDocumentController::class, 'download'])
            ->name('documents.download');

        Route::get('/documents/{document}/preview', [AdminDocumentController::class, 'preview'])
            ->name('documents.preview');

        Route::delete('/documents/{document}', [AdminDocumentController::class, 'destroy'])
            ->name('documents.destroy');

        // ============================================================
        // DOCUMENT VERSIONS
        // ============================================================

        Route::get(
            '/documents/{document}/versions/{version}/download',
            [AdminDocumentController::class, 'downloadVersion']
        )->name('documents.versions.download');

        Route::get(
            '/documents/{document}/versions/{version}/preview',
            [AdminDocumentController::class, 'previewVersion']
        )->name('documents.versions.preview');


        // ============================================================
        // DOCUMENT TEMPLATES
        // ============================================================

        Route::resource(
            'document-templates',
            \App\Http\Controllers\Admin\AdminDocumentTemplateController::class
        )->except(['show']);

        Route::get('/quotations', [
            AdminQuotationController::class,
            'index',
        ])->name('quotations.index');

        Route::get('/notifications', [
            AdminNotificationController::class,
            'index',
        ])->name('notifications.index');

        Route::get('/notifications/create', [
            AdminNotificationController::class,
            'create',
        ])->name('notifications.create');

        Route::post('/notifications', [
            AdminNotificationController::class,
            'store',
        ])->name('notifications.store');

        Route::patch('/notifications/read-all', [
            AdminNotificationController::class,
            'markAllRead',
        ])->name('notifications.markAllRead');

        Route::patch('/notifications/{notification}/read', [
            AdminNotificationController::class,
            'markRead',
        ])->name('notifications.markRead');


        Route::get('/reports', [
            AdminReportController::class,
            'index',
        ])->name('reports.index');
    });


/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

require __DIR__ . '/deal-execution.php';

require __DIR__ . '/auth.php';

// Email ownership verification is separate from the owner's final authenticated confirmation.
Route::get('/company/workspace/closure/verify/{token}', [\App\Http\Controllers\CompanyWorkspaceClosureController::class, 'showVerification'])
    ->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:10,1')->name('company.workspace.closure.verify.show');
Route::post('/company/workspace/closure/verify/{token}', [\App\Http\Controllers\CompanyWorkspaceClosureController::class, 'verify'])
    ->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:5,1')->name('company.workspace.closure.verify');

Route::middleware(['auth', 'verified', \App\Http\Middleware\EnsureUserNotBlocked::class])->group(function () {
    Route::get('/company/onboarding', [\App\Http\Controllers\CompanyWorkspaceController::class, 'create'])->name('company.onboarding.show');
    Route::post('/company/onboarding', [\App\Http\Controllers\CompanyWorkspaceController::class, 'store'])->middleware('throttle:5,1,company-onboarding:')->name('company.onboarding.store');
    Route::get('/company/workspace', [\App\Http\Controllers\CompanyWorkspaceController::class, 'show'])->name('company.workspace');
    Route::get('/company/workspace/closure', [\App\Http\Controllers\CompanyWorkspaceClosureController::class, 'status'])->name('company.workspace.closure.status');
    Route::post('/company/workspace/closure/request', [\App\Http\Controllers\CompanyWorkspaceClosureController::class, 'start'])->middleware('throttle:3,60,company-closure-start:')->name('company.workspace.closure.start');
    Route::post('/company/workspace/closure/confirm', [\App\Http\Controllers\CompanyWorkspaceClosureController::class, 'confirm'])->middleware('throttle:3,60,company-closure-confirm:')->name('company.workspace.closure.confirm');
});



Route::middleware(['auth', \App\Http\Middleware\EnsureUserNotBlocked::class, \App\Http\Middleware\EnsureCompanyEmailVerified::class, \App\Http\Middleware\EnsureCompanyWorkspace::class])->prefix('company')->name('company.')->group(function () {
    Route::get('/trade-offers/{offer}/room',[\App\Http\Controllers\TradeOfferRoomController::class,'show'])->name('trade-offers.room');
    Route::post('/trade-offers/{offer}/room',[\App\Http\Controllers\TradeOfferRoomController::class,'store'])->middleware('throttle:30,1')->name('trade-offers.room.store');
    Route::post('/trade-offers/{offer}/room/read',[\App\Http\Controllers\TradeOfferRoomController::class,'read'])->middleware('throttle:60,1')->name('trade-offers.room.read');
    Route::get('/trade-offers',[\App\Http\Controllers\CompanyTradeOfferController::class,'index'])->name('trade-offers.index');
    Route::get('/trade-offers/{offer}',[\App\Http\Controllers\CompanyTradeOfferController::class,'show'])->name('trade-offers.show');
    Route::post('/trade-offers/{offer}/decision',[\App\Http\Controllers\CompanyTradeOfferController::class,'decide'])->middleware('throttle:30,1')->name('trade-offers.decide');
    Route::get('/trade-offers/{offer}/attachments/{file}',[\App\Http\Controllers\CompanyTradeOfferController::class,'download'])->whereNumber('file')->name('trade-offers.download');
    Route::get('/opportunities/{opportunity}/offers',[\App\Http\Controllers\CompanyTradeOfferController::class,'comparison'])->name('trade-offers.comparison');
    Route::get('/opportunities/{opportunity}/offer',[\App\Http\Controllers\CompanyTradeOfferController::class,'create'])->name('trade-offers.create');
    Route::post('/opportunities/{opportunity}/offer',[\App\Http\Controllers\CompanyTradeOfferController::class,'store'])->middleware('throttle:15,1')->name('trade-offers.store');
    Route::get('/marketplace', [\App\Http\Controllers\CompanyMarketplaceController::class, 'index'])->name('marketplace');
    Route::get('/opportunities/{opportunity}/edit', [\App\Http\Controllers\CompanyMarketplaceController::class, 'edit'])->name('opportunities.edit');
    Route::patch('/opportunities/{opportunity:slug}', [\App\Http\Controllers\CompanyMarketplaceController::class, 'update'])->name('opportunities.update');
    Route::post('/opportunities/{opportunity}/close', [\App\Http\Controllers\CompanyMarketplaceController::class, 'close'])->name('opportunities.close');
    Route::post('/applications/{interest}/decision', [\App\Http\Controllers\CompanyMarketplaceController::class, 'decide'])->name('applications.decide');
});

Route::middleware(['auth', \App\Http\Middleware\EnsureUserNotBlocked::class, \App\Http\Middleware\EnsureCompanyEmailVerified::class, \App\Http\Middleware\EnsureCompanyWorkspace::class])->prefix('company/billing')->name('company.billing')->group(function () {
    Route::get('/', [\App\Http\Controllers\CompanyBillingController::class, 'show']);
    Route::post('/checkout', [\App\Http\Controllers\CompanyBillingController::class, 'checkout'])->middleware('throttle:10,1')->name('.checkout');
    Route::post('/refresh', [\App\Http\Controllers\CompanyBillingController::class, 'refresh'])->middleware('throttle:10,1')->name('.refresh');
    Route::post('/cancel', [\App\Http\Controllers\CompanyBillingController::class, 'cancel'])->middleware('throttle:10,1')->name('.cancel');
    Route::post('/portal', [\App\Http\Controllers\CompanyBillingController::class, 'portal'])->middleware('throttle:10,1')->name('.portal');
});

// Company-controlled public profile; no internal customer identifiers are accepted.
Route::middleware(['auth', 'verified', \App\Http\Middleware\EnsureUserNotBlocked::class, \App\Http\Middleware\EnsureCompanyWorkspace::class])->group(function () {
    Route::get('/company/profile', [\App\Http\Controllers\CompanyProfileController::class, 'edit'])->name('company.profile.edit');
    Route::put('/company/profile', [\App\Http\Controllers\CompanyProfileController::class, 'update'])->middleware('throttle:20,1')->name('company.profile.update');
    Route::get('/company/profile/preview', [\App\Http\Controllers\CompanyProfileController::class, 'preview'])->name('company.profile.preview');
});
Route::get('/companies/{slug}', [\App\Http\Controllers\CompanyProfileController::class, 'show'])->where('slug', 'company-[a-f0-9-]{36}')->name('companies.show');

Route::middleware(['auth', \App\Http\Middleware\EnsureUserNotBlocked::class, 'verified', \App\Http\Middleware\EnsureCompanyWorkspace::class])->group(function(){
    Route::get('/company/email-settings',[\App\Http\Controllers\CompanyMailController::class,'edit'])->name('company.mail.edit');
    Route::put('/company/email-settings',[\App\Http\Controllers\CompanyMailController::class,'update'])->middleware('throttle:20,1')->name('company.mail.update');
});

// Public release landing page; the existing maintenance policy still applies.
Route::get('/download', [\App\Http\Controllers\PublicExperienceController::class, 'download'])
    ->middleware('maintenance.check')->name('app.download');
Route::prefix('admin/public-experience')->name('admin.public-experience.')
    ->middleware(['auth', 'verified', \App\Http\Middleware\EnsureUserNotBlocked::class, 'role:super-admin|admin'])->group(function () {
        $c = \App\Http\Controllers\PublicExperienceController::class;
        Route::get('/', [$c, 'index'])->name('index');
        Route::put('/', [$c, 'update'])->name('update');
        Route::get('/opportunities/{opportunity}/location', [$c, 'location'])->name('location');
        Route::put('/opportunities/{opportunity}/location', [$c, 'saveLocation'])->name('location.update');
    });
Route::prefix('company/map-locations')->name('company.map-location.')
    ->middleware(['auth', \App\Http\Middleware\EnsureUserNotBlocked::class, \App\Http\Middleware\EnsureCompanyEmailVerified::class, \App\Http\Middleware\EnsureCompanyWorkspace::class, 'throttle:30,1'])->group(function () {
        $c = \App\Http\Controllers\PublicExperienceController::class;
        Route::get('/{opportunity}', [$c, 'location'])->name('edit');
        Route::put('/{opportunity}', [$c, 'saveLocation'])->name('update');
    });
