<?php

use App\Enums\AnimalTab;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Admin\AboutController;
use App\Http\Controllers\Admin\AnimalImportController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\CustomFieldDefinitionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DocumentTemplateController;
use App\Http\Controllers\Admin\LookupController;
use App\Http\Controllers\Admin\ObservationTypeController;
use App\Http\Controllers\Admin\PersonImportController;
use App\Http\Controllers\Admin\PublishingController;
use App\Http\Controllers\Admin\ReleaseUploadController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UnmatchedLookupController;
use App\Http\Controllers\Admin\UpdaterController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AnimalControlCaseController;
use App\Http\Controllers\AnimalController;
use App\Http\Controllers\AnimalMediaController;
use App\Http\Controllers\AnimalObservationController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\Auth\CloudronOidcController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\BulkAnimalObservationController;
use App\Http\Controllers\CitesCertificateController;
use App\Http\Controllers\CitesRegisterController;
use App\Http\Controllers\DevLoginController;
use App\Http\Controllers\DiaryTaskController;
use App\Http\Controllers\DietController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DwaInspectionController;
use App\Http\Controllers\DwaLicenceController;
use App\Http\Controllers\EnclosureController;
use App\Http\Controllers\EnclosureEquipmentController;
use App\Http\Controllers\EnclosureLogController;
use App\Http\Controllers\EnclosureQrController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InstallerController;
use App\Http\Controllers\LostFoundReportController;
use App\Http\Controllers\MedicalRecordController;
use App\Http\Controllers\MobileController;
use App\Http\Controllers\MovementController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\Public\AdoptableAnimalController;
use App\Http\Controllers\Public\PartnerFeedController;
use App\Http\Controllers\Public\PublicApplicationController;
use App\Http\Controllers\QuickLinkController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SponsorshipController;
use App\Http\Controllers\StockItemController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SubjectAccessRequestController;
use App\Http\Controllers\UpdateCheckCronController;
use App\Http\Controllers\WaitingListEntryController;
use App\Http\Controllers\WebManifestController;
use App\Http\Middleware\DeduplicateClientRequests;
use App\Http\Middleware\RedirectIfAuthenticated;
use Illuminate\Support\Facades\Route;

Route::get('/install', [InstallerController::class, 'show'])->name('install.show');
Route::post('/install', [InstallerController::class, 'store'])->name('install.store');
Route::get('/install/requirements', [InstallerController::class, 'requirements'])->name('install.requirements');
Route::post('/install/database', [InstallerController::class, 'database'])->name('install.database');
Route::post('/install/details', [InstallerController::class, 'details'])->name('install.details');
Route::post('/install/oidc-discovery', [InstallerController::class, 'oidcDiscovery'])->name('install.oidc-discovery');
Route::post('/install/migrate', [InstallerController::class, 'migrate'])->name('install.migrate');
Route::post('/install/finish', [InstallerController::class, 'finish'])->name('install.finish');

Route::middleware(RedirectIfAuthenticated::class)->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->name('password.update');
    Route::get('/auth/cloudron', [CloudronOidcController::class, 'redirect'])->name('auth.cloudron.redirect');
});

Route::get('/auth/cloudron/callback', [CloudronOidcController::class, 'callback'])->name('auth.cloudron.callback');

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/qa', [DevLoginController::class, 'show'])->name('qa.index');
Route::post('/qa/login', [DevLoginController::class, 'login'])->name('qa.login');
Route::post('/qa/logout', [DevLoginController::class, 'logout'])->name('qa.logout');
Route::get('/dev/login-as/{role}', DevLoginController::class)->name('dev.login-as');

Route::get('/manifest.webmanifest', WebManifestController::class)->name('webmanifest');

Route::get('/cron/update-check', UpdateCheckCronController::class)
    ->middleware('throttle:30,1')
    ->name('cron.update-check');

Route::get('/adopt', [AdoptableAnimalController::class, 'index'])->name('public.adopt.index');
Route::get('/adopt/embed', [AdoptableAnimalController::class, 'embed'])->name('public.adopt.embed');
Route::get('/adopt/{animal}/apply', [PublicApplicationController::class, 'createForAnimal'])->name('public.adopt.apply');
Route::post('/adopt/{animal}/apply', [PublicApplicationController::class, 'storeForAnimal'])
    ->middleware('throttle:10,1')
    ->name('public.adopt.apply.store');
Route::get('/adopt/{animal}', [AdoptableAnimalController::class, 'show'])->name('public.adopt.show');

Route::get('/feeds/adoptable.{format}', [PartnerFeedController::class, 'show'])
    ->whereIn('format', PartnerFeedController::FORMATS)
    ->middleware('throttle:60,1')
    ->name('feeds.adoptable');

Route::get('/apply', [PublicApplicationController::class, 'index'])->name('public.apply.index');
Route::get('/apply/thanks', [PublicApplicationController::class, 'thanks'])->name('public.apply.thanks');
Route::get('/apply/{type}', [PublicApplicationController::class, 'create'])->name('public.apply.create');
Route::post('/apply/{type}', [PublicApplicationController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('public.apply.store');

Route::middleware(['auth', DeduplicateClientRequests::class])->group(function (): void {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/activity', ActivityController::class)->name('activity');

    Route::get('/search', [SearchController::class, 'index'])->name('search');
    Route::get('/search.json', [SearchController::class, 'json'])->name('search.json');

    Route::get('/quick-links', [QuickLinkController::class, 'edit'])->name('quick-links.edit');
    Route::put('/quick-links', [QuickLinkController::class, 'update'])->name('quick-links.update');

    Route::get('/animals', [AnimalController::class, 'index'])->name('animals.index');
    Route::get('/animals/shelter', [AnimalController::class, 'shelter'])->name('animals.shelter');
    Route::get('/animals/create', [AnimalController::class, 'create'])->name('animals.create');
    Route::post('/animals', [AnimalController::class, 'store'])->name('animals.store');
    Route::get('/animals/{animal}/edit', [AnimalController::class, 'edit'])->name('animals.edit');
    Route::get('/animals/{animal}/{tab?}', [AnimalController::class, 'show'])
        ->whereIn('tab', AnimalTab::values())
        ->name('animals.show');
    Route::put('/animals/{animal}', [AnimalController::class, 'update'])->name('animals.update');
    Route::get('/animals/{animal}/movements/create', [MovementController::class, 'create'])->name('animals.movements.create');
    Route::post('/animals/{animal}/movements', [MovementController::class, 'store'])->name('animals.movements.store');

    Route::get('/m', [MobileController::class, 'index'])->name('mobile.index');
    Route::get('/m/animals', [MobileController::class, 'animals'])->name('mobile.animals');
    Route::get('/m/animals/{animal}', [MobileController::class, 'animal'])->name('mobile.animals.show');
    Route::get('/m/enclosures/{enclosure}', [MobileController::class, 'enclosure'])->name('mobile.enclosures.show');
    Route::get('/m/scan', [MobileController::class, 'scan'])->name('mobile.scan');
    Route::get('/m/token', [MobileController::class, 'token'])->name('mobile.token.json');

    Route::get('/enclosures', [EnclosureController::class, 'index'])->name('enclosures.index');
    Route::get('/enclosures/qr-labels', [EnclosureQrController::class, 'index'])->name('enclosures.qr-labels');
    Route::get('/enclosures/create', [EnclosureController::class, 'create'])->name('enclosures.create');
    Route::get('/enclosures/{enclosure}/qr', [EnclosureQrController::class, 'show'])->name('enclosures.qr');
    Route::post('/enclosures', [EnclosureController::class, 'store'])->name('enclosures.store');
    Route::get('/enclosures/{enclosure}', [EnclosureController::class, 'show'])->name('enclosures.show');
    Route::get('/enclosures/{enclosure}/edit', [EnclosureController::class, 'edit'])->name('enclosures.edit');
    Route::put('/enclosures/{enclosure}', [EnclosureController::class, 'update'])->name('enclosures.update');
    Route::post('/enclosures/{enclosure}/logs', [EnclosureLogController::class, 'store'])->name('enclosures.logs.store');
    Route::post('/enclosures/{enclosure}/equipment', [EnclosureEquipmentController::class, 'store'])->name('enclosures.equipment.store');
    Route::get('/equipment/{equipment}/edit', [EnclosureEquipmentController::class, 'edit'])->name('equipment.edit');
    Route::put('/equipment/{equipment}', [EnclosureEquipmentController::class, 'update'])->name('equipment.update');
    Route::post('/equipment/{equipment}/replaced', [EnclosureEquipmentController::class, 'replaced'])->name('equipment.replaced');

    Route::get('/compliance/cites', [CitesRegisterController::class, 'index'])->name('compliance.cites.index');
    Route::get('/compliance/cites.csv', [CitesRegisterController::class, 'csv'])->name('compliance.cites.csv');
    Route::get('/compliance/dwa', [DwaLicenceController::class, 'index'])->name('compliance.dwa.index');
    Route::get('/compliance/dwa/create', [DwaLicenceController::class, 'create'])->name('compliance.dwa.create');
    Route::post('/compliance/dwa', [DwaLicenceController::class, 'store'])->name('compliance.dwa.store');
    Route::get('/compliance/dwa/{dwaLicence}', [DwaLicenceController::class, 'show'])->name('compliance.dwa.show');
    Route::get('/compliance/dwa/{dwaLicence}/edit', [DwaLicenceController::class, 'edit'])->name('compliance.dwa.edit');
    Route::put('/compliance/dwa/{dwaLicence}', [DwaLicenceController::class, 'update'])->name('compliance.dwa.update');
    Route::post('/compliance/dwa/{dwaLicence}/inspections', [DwaInspectionController::class, 'store'])->name('compliance.dwa.inspections.store');
    Route::post('/animals/{animal}/cites-certificates', [CitesCertificateController::class, 'store'])->name('animals.cites-certificates.store');
    Route::get('/cites-certificates/{citesCertificate}/download', [CitesCertificateController::class, 'download'])->name('cites-certificates.download');
    Route::delete('/cites-certificates/{citesCertificate}', [CitesCertificateController::class, 'destroy'])->name('cites-certificates.destroy');

    Route::get('/animals/{animal}/medical/create', [MedicalRecordController::class, 'create'])->name('animals.medical.create');
    Route::post('/animals/{animal}/medical', [MedicalRecordController::class, 'store'])->name('animals.medical.store');
    Route::get('/medical/{medicalRecord}/edit', [MedicalRecordController::class, 'edit'])->name('medical.edit');
    Route::put('/medical/{medicalRecord}', [MedicalRecordController::class, 'update'])->name('medical.update');
    Route::post('/medical/{medicalRecord}/given', [MedicalRecordController::class, 'given'])->name('medical.given');

    Route::get('/animals/{animal}/diets/create', [DietController::class, 'create'])->name('animals.diets.create');
    Route::post('/animals/{animal}/diets', [DietController::class, 'store'])->name('animals.diets.store');
    Route::get('/diets/{diet}/edit', [DietController::class, 'edit'])->name('diets.edit');
    Route::put('/diets/{diet}', [DietController::class, 'update'])->name('diets.update');

    Route::get('/observations/bulk', [BulkAnimalObservationController::class, 'create'])->name('observations.bulk');
    Route::post('/observations/bulk', [BulkAnimalObservationController::class, 'store'])->name('observations.bulk.store');

    Route::get('/animals/{animal}/observations/create', [AnimalObservationController::class, 'create'])->name('animals.observations.create');
    Route::post('/animals/{animal}/observations', [AnimalObservationController::class, 'store'])->name('animals.observations.store');
    Route::get('/animals/{animal}/observations/{observation}/edit', [AnimalObservationController::class, 'edit'])->name('animals.observations.edit');
    Route::put('/animals/{animal}/observations/{observation}', [AnimalObservationController::class, 'update'])->name('animals.observations.update');
    Route::delete('/animals/{animal}/observations/{observation}', [AnimalObservationController::class, 'destroy'])->name('animals.observations.destroy');

    Route::get('/animals/{animal}/diary/create', [DiaryTaskController::class, 'create'])->name('animals.diary.create');
    Route::post('/animals/{animal}/diary', [DiaryTaskController::class, 'store'])->name('animals.diary.store');
    Route::get('/diary', [DiaryTaskController::class, 'index'])->name('diary.index');
    Route::post('/diary/{task}/complete', [DiaryTaskController::class, 'complete'])->name('diary.complete');
    Route::post('/diary/{task}/reopen', [DiaryTaskController::class, 'reopen'])->name('diary.reopen');

    Route::get('/animals/{animal}/media/create', [AnimalMediaController::class, 'create'])->name('animals.media.create');
    Route::post('/animals/{animal}/media', [AnimalMediaController::class, 'store'])->name('animals.media.store');
    Route::delete('/media/{medium}', [AnimalMediaController::class, 'destroy'])->name('media.destroy');

    Route::get('/documents/create', [DocumentController::class, 'create'])->name('documents.create');
    Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
    Route::post('/documents/{document}/sign', [DocumentController::class, 'sign'])->name('documents.sign');
    Route::get('/documents/{document}/pdf', [DocumentController::class, 'pdf'])->name('documents.pdf');

    Route::get('/stock', [StockItemController::class, 'index'])->name('stock.index');
    Route::get('/stock/create', [StockItemController::class, 'create'])->name('stock.create');
    Route::post('/stock', [StockItemController::class, 'store'])->name('stock.store');
    Route::get('/stock/{stockItem}', [StockItemController::class, 'show'])->name('stock.show');
    Route::get('/stock/{stockItem}/edit', [StockItemController::class, 'edit'])->name('stock.edit');
    Route::put('/stock/{stockItem}', [StockItemController::class, 'update'])->name('stock.update');
    Route::post('/stock/{stockItem}/movements', [StockMovementController::class, 'store'])->name('stock.movements.store');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/occupancy', [ReportController::class, 'occupancy'])->name('reports.occupancy');
    Route::get('/reports/occupancy.csv', [ReportController::class, 'occupancyCsv'])->name('reports.occupancy.csv');
    Route::get('/reports/intake-outcome', [ReportController::class, 'intakeOutcome'])->name('reports.intake-outcome');
    Route::get('/reports/intake-outcome.csv', [ReportController::class, 'intakeOutcomeCsv'])->name('reports.intake-outcome.csv');
    Route::get('/reports/timeline', [ReportController::class, 'timeline'])->name('reports.timeline');
    Route::get('/reports/timeline.csv', [ReportController::class, 'timelineCsv'])->name('reports.timeline.csv');

    Route::get('/finance', [PaymentController::class, 'index'])->name('finance.index');
    Route::get('/finance/payments/create', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('/finance/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('/finance/payments/{payment}/edit', [PaymentController::class, 'edit'])->name('payments.edit');
    Route::put('/finance/payments/{payment}', [PaymentController::class, 'update'])->name('payments.update');
    Route::get('/sponsorships/create', [SponsorshipController::class, 'create'])->name('sponsorships.create');
    Route::post('/sponsorships', [SponsorshipController::class, 'store'])->name('sponsorships.store');
    Route::post('/sponsorships/{sponsorship}/end', [SponsorshipController::class, 'end'])->name('sponsorships.end');

    Route::get('/people', [PersonController::class, 'index'])->name('people.index');
    Route::get('/people/create', [PersonController::class, 'create'])->name('people.create');
    Route::post('/people', [PersonController::class, 'store'])->name('people.store');
    Route::get('/people/{person}', [PersonController::class, 'show'])->name('people.show');
    Route::get('/people/{person}/edit', [PersonController::class, 'edit'])->name('people.edit');
    Route::put('/people/{person}', [PersonController::class, 'update'])->name('people.update');
    Route::get('/people/{person}/erase', [PersonController::class, 'confirmErase'])->name('people.erase.confirm');
    Route::post('/people/{person}/erase', [PersonController::class, 'erase'])->name('people.erase');
    Route::get('/people/{person}/sar', [SubjectAccessRequestController::class, 'index'])->name('people.sar.index');
    Route::get('/people/{person}/sar/create', [SubjectAccessRequestController::class, 'create'])->name('people.sar.create');
    Route::post('/people/{person}/sar', [SubjectAccessRequestController::class, 'store'])->name('people.sar.store');
    Route::get('/people/{person}/sar/{sar}', [SubjectAccessRequestController::class, 'show'])->name('people.sar.show');
    Route::put('/people/{person}/sar/{sar}', [SubjectAccessRequestController::class, 'update'])->name('people.sar.update');
    Route::post('/people/{person}/sar/{sar}/withhold', [SubjectAccessRequestController::class, 'storeWithhold'])->name('people.sar.withhold');
    Route::post('/people/{person}/sar/{sar}/export', [SubjectAccessRequestController::class, 'export'])->name('people.sar.export');

    Route::get('/waiting-list', [WaitingListEntryController::class, 'index'])->name('waiting-list.index');
    Route::get('/waiting-list/create', [WaitingListEntryController::class, 'create'])->name('waiting-list.create');
    Route::post('/waiting-list', [WaitingListEntryController::class, 'store'])->name('waiting-list.store');
    Route::get('/waiting-list/{waitingListEntry}/edit', [WaitingListEntryController::class, 'edit'])->name('waiting-list.edit');
    Route::put('/waiting-list/{waitingListEntry}', [WaitingListEntryController::class, 'update'])->name('waiting-list.update');
    Route::post('/waiting-list/{waitingListEntry}/close', [WaitingListEntryController::class, 'close'])->name('waiting-list.close');
    Route::post('/waiting-list/{waitingListEntry}/reopen', [WaitingListEntryController::class, 'reopen'])->name('waiting-list.reopen');

    Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show');
    Route::patch('/applications/{application}/status', [ApplicationController::class, 'updateStatus'])->name('applications.status');
    Route::post('/applications/{application}/accept', [ApplicationController::class, 'accept'])->name('applications.accept');

    Route::get('/lost-found', [LostFoundReportController::class, 'index'])->name('lost-found.index');
    Route::get('/lost-found/create', [LostFoundReportController::class, 'create'])->name('lost-found.create');
    Route::post('/lost-found', [LostFoundReportController::class, 'store'])->name('lost-found.store');
    Route::get('/lost-found/{lostFoundReport}', [LostFoundReportController::class, 'show'])->name('lost-found.show');
    Route::get('/lost-found/{lostFoundReport}/edit', [LostFoundReportController::class, 'edit'])->name('lost-found.edit');
    Route::put('/lost-found/{lostFoundReport}', [LostFoundReportController::class, 'update'])->name('lost-found.update');

    Route::get('/animal-control', [AnimalControlCaseController::class, 'index'])->name('animal-control.index');
    Route::get('/animal-control/create', [AnimalControlCaseController::class, 'create'])->name('animal-control.create');
    Route::post('/animal-control', [AnimalControlCaseController::class, 'store'])->name('animal-control.store');
    Route::get('/animal-control/{animalControlCase}', [AnimalControlCaseController::class, 'show'])->name('animal-control.show');
    Route::get('/animal-control/{animalControlCase}/edit', [AnimalControlCaseController::class, 'edit'])->name('animal-control.edit');
    Route::put('/animal-control/{animalControlCase}', [AnimalControlCaseController::class, 'update'])->name('animal-control.update');
    Route::post('/animal-control/{animalControlCase}/dispatch', [AnimalControlCaseController::class, 'assignDispatch'])->name('animal-control.dispatch');
    Route::post('/animal-control/{animalControlCase}/close', [AnimalControlCaseController::class, 'close'])->name('animal-control.close');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/about', AboutController::class)->name('about');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::get('/observation-types', [ObservationTypeController::class, 'index'])->name('observation-types.index');
        Route::get('/observation-types/create', [ObservationTypeController::class, 'create'])->name('observation-types.create');
        Route::post('/observation-types', [ObservationTypeController::class, 'store'])->name('observation-types.store');
        Route::get('/observation-types/{observationType}/edit', [ObservationTypeController::class, 'edit'])->name('observation-types.edit');
        Route::put('/observation-types/{observationType}', [ObservationTypeController::class, 'update'])->name('observation-types.update');

        Route::get('/custom-fields', [CustomFieldDefinitionController::class, 'index'])->name('custom-fields.index');
        Route::get('/custom-fields/create', [CustomFieldDefinitionController::class, 'create'])->name('custom-fields.create');
        Route::post('/custom-fields', [CustomFieldDefinitionController::class, 'store'])->name('custom-fields.store');
        Route::get('/custom-fields/{customField}/edit', [CustomFieldDefinitionController::class, 'edit'])->name('custom-fields.edit');
        Route::put('/custom-fields/{customField}', [CustomFieldDefinitionController::class, 'update'])->name('custom-fields.update');
        Route::get('/lookups', [LookupController::class, 'index'])->name('lookups.index');
        Route::get('/lookups/lists/create', [LookupController::class, 'createList'])->name('lookups.lists.create');
        Route::post('/lookups/lists', [LookupController::class, 'storeList'])->name('lookups.lists.store');
        Route::get('/lookups/unmatched', UnmatchedLookupController::class)->name('lookups.unmatched');
        Route::get('/lookups/{lookupList}/list/edit', [LookupController::class, 'editList'])->name('lookups.lists.edit');
        Route::put('/lookups/{lookupList}/list', [LookupController::class, 'updateList'])->name('lookups.lists.update');
        Route::get('/lookups/{lookupList}', [LookupController::class, 'show'])->name('lookups.show');
        Route::get('/lookups/{lookupList}/values/create', [LookupController::class, 'create'])->name('lookups.values.create');
        Route::post('/lookups/{lookupList}/values', [LookupController::class, 'store'])->name('lookups.values.store');
        Route::get('/lookups/{lookupList}/values/{lookupValue}/edit', [LookupController::class, 'edit'])->name('lookups.values.edit');
        Route::put('/lookups/{lookupList}/values/{lookupValue}', [LookupController::class, 'update'])->name('lookups.values.update');
        Route::get('/document-templates', [DocumentTemplateController::class, 'index'])->name('document-templates.index');
        Route::get('/document-templates/create', [DocumentTemplateController::class, 'create'])->name('document-templates.create');
        Route::post('/document-templates', [DocumentTemplateController::class, 'store'])->name('document-templates.store');
        Route::get('/document-templates/{documentTemplate}/edit', [DocumentTemplateController::class, 'edit'])->name('document-templates.edit');
        Route::put('/document-templates/{documentTemplate}', [DocumentTemplateController::class, 'update'])->name('document-templates.update');
        Route::get('/publishing', [PublishingController::class, 'edit'])->name('publishing.edit');
        Route::put('/publishing', [PublishingController::class, 'update'])->name('publishing.update');
        Route::post('/publishing/token', [PublishingController::class, 'regenerate'])->name('publishing.regenerate');
        Route::get('/publishing/adoptable.csv', [PublishingController::class, 'download'])->name('publishing.csv');
        Route::get('/import/animals', [AnimalImportController::class, 'create'])->name('import.animals.create');
        Route::post('/import/animals', [AnimalImportController::class, 'storeUpload'])->name('import.animals.upload');
        Route::get('/import/animals/map', [AnimalImportController::class, 'map'])->name('import.animals.map');
        Route::post('/import/animals/map', [AnimalImportController::class, 'storeMap'])->name('import.animals.map.store');
        Route::get('/import/animals/preview', [AnimalImportController::class, 'preview'])->name('import.animals.preview');
        Route::post('/import/animals/commit', [AnimalImportController::class, 'commit'])->name('import.animals.commit');
        Route::get('/import/people', [PersonImportController::class, 'create'])->name('import.people.create');
        Route::post('/import/people', [PersonImportController::class, 'storeUpload'])->name('import.people.upload');
        Route::get('/import/people/map', [PersonImportController::class, 'map'])->name('import.people.map');
        Route::post('/import/people/map', [PersonImportController::class, 'storeMap'])->name('import.people.map.store');
        Route::get('/import/people/preview', [PersonImportController::class, 'preview'])->name('import.people.preview');
        Route::post('/import/people/decisions', [PersonImportController::class, 'storeDecisions'])->name('import.people.decisions');
        Route::post('/import/people/commit', [PersonImportController::class, 'commit'])->name('import.people.commit');
        Route::get('/backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('/backups', [BackupController::class, 'store'])->name('backups.store');
        Route::get('/backups/{backup}/download', [BackupController::class, 'download'])->name('backups.download');
        Route::get('/update', [UpdaterController::class, 'index'])->name('update.index');
        Route::get('/update/status.json', [UpdaterController::class, 'status'])->name('update.status.json');
        Route::post('/update/start', [UpdaterController::class, 'start'])->name('update.start');
        Route::post('/update/step', [UpdaterController::class, 'step'])->name('update.step');
        Route::post('/update/upload/begin', [ReleaseUploadController::class, 'begin'])->name('update.upload.begin');
        Route::post('/update/upload/chunk', [ReleaseUploadController::class, 'chunk'])->name('update.upload.chunk');
        Route::post('/update/upload/finish', [ReleaseUploadController::class, 'finish'])->name('update.upload.finish');
    });
});
