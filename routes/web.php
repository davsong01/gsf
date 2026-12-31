<?php

use App\Errors\Controllers\ErrorLogFileController;
use App\Errors\Controllers\SystemLogController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminConferenceVolunteerController;
use App\Http\Controllers\AdminReportsController;
use App\Http\Controllers\AdminStakeholderAppraisalController;
use App\Http\Controllers\AlumniController;
use App\Http\Controllers\AwardController;
use App\Http\Controllers\AwardShortlistStageController;
use App\Http\Controllers\ChapterController;
use App\Http\Controllers\ChapterGalleryController;
use App\Http\Controllers\ChapterMeetingController;
use App\Http\Controllers\ChapterNeedController;
use App\Http\Controllers\ConferenceController;
use App\Http\Controllers\ConferenceEditionController;
use App\Http\Controllers\ConferenceFaqController;
use App\Http\Controllers\ConferenceManagementController;
use App\Http\Controllers\ConferencePlanController;
use App\Http\Controllers\ConferenceScheduleController;
use App\Http\Controllers\ConferenceSettingController;
use App\Http\Controllers\ConferenceSpeakerController;
use App\Http\Controllers\ConferenceUtilityToolsController;
use App\Http\Controllers\ConferenceVolunteerController;
use App\Http\Controllers\CriticalEmailController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\DynamicImageGeneratorController;
use App\Http\Controllers\EmailContactController;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\FieldController;
use App\Http\Controllers\ServicePointController;
use App\Http\Controllers\GrowthAnalysisController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HostelController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MinistryController;
use App\Http\Controllers\MinistryFieldController;
use App\Http\Controllers\ModeratorController;
use App\Http\Controllers\NecController;
use App\Http\Controllers\OfficialController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentProviderController;
use App\Http\Controllers\PayoutController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\RecordBookCronController;
use App\Http\Controllers\RecordBookExtractedRecordController;
use App\Http\Controllers\RecordBookUploadController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StakeholderAccountController;
use App\Http\Controllers\StakeholderAppraisalController;
use App\Http\Controllers\StakeholderController;
use App\Http\Controllers\StakeholderDesignationController;
use App\Http\Controllers\StakeholderLoginController;
use App\Http\Controllers\StakeholderPaymentController;
use App\Http\Controllers\StakeholderPermissionController;
use App\Http\Controllers\StakeholderReportQuestionController;
use App\Http\Controllers\StakeholderCampaignController;
use App\Http\Controllers\StakeholderReportsController;
use App\Http\Controllers\StakeholderReportSectionController;
use App\Http\Controllers\StakeholderReportSubSectionController;
use App\Http\Controllers\StakeholderRoleController;
use App\Http\Controllers\StakeholderSettingController;
use App\Http\Controllers\SwitchUserController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserEmailsController;
use App\Http\Controllers\ZoneController;
use App\Models\Chapter;
use App\Models\CriticalEmail;
use App\Models\Stakeholder;
use App\Services\EmailService;
use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/session/reset', function (Request $request) {
    $isStakeholder = $request->string('scope')->toString() === 'stakeholder';

    Auth::guard('stakeholder')->logout();
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()
        ->route($isStakeholder ? 'stakeholders.loginpage' : 'login')
        ->with('message', 'Your old session was cleared. Please sign in again.');
})->name('session.reset');

// Route::get('migrate-award-entries', [CronController::class, 'migrateAwardEntries'])->name('verify.registration.show');

Route::get('/queue', function () {
    // Artisan::call('queue:retry all');
    Artisan::call('queue:work --tries=2');
});

Route::get('verify-registration', [HomeController::class, 'showVerifyConferenceRegistration'])->name('verify.registration.show');
Route::post('process-verify-registration', [HomeController::class, 'verifyConferenceRegistration'])->name('registration.search');

// Route::get('/fix-stakeholder', function () {
//     $stakeholders = Stakeholder::with('chapter')
//         ->where('role_id', 5)
//         ->whereNull('zone_id')
//         ->get();

//     foreach ($stakeholders as $stakeholder) {

//         if (!$stakeholder->chapter) {
//             continue; // prevent error if chapter is missing
//         }

//         $stakeholder->update([
//             'zone_id'  => $stakeholder->chapter->zone_id,
//             'field_id' => $stakeholder->chapter->field_id,
//         ]);
//     }

//     return response()->json([
//         'message' => 'Stakeholders updated successfully',
//         'count' => $stakeholders->count()
//     ]);
// });

Route::post('google-form-webhook', [AwardController::class, 'webhook']);
// routes/api.php
Route::get('form-chapters', function () {
    $chapters = Chapter::where('name', '!=', 'Other')->select('id', 'name')->orderBy('name')->get();

    return response()->json($chapters);
});
Route::get('/retry', function () {
    Artisan::call('queue:retry all');
});

Route::get('test/{data?}', [CriticalEmailController::class, 'getContent']);

Route::controller(ConferenceUtilityToolsController::class)->group(function () {
    Route::get('cron-fix-attempted-registration', 'fixAttemptedRegistration')->name('cron.edition.fix.attempted');
    Route::get('cron-fix-no-hostel', 'fixNoHostel')->name('cron.edition.fix.no_hostel');
    Route::get('cron-fix-no-food', 'fixNoFood')->name('cron.edition.fix.no_food');
});

// Campus Tracker routes
Route::controller(ChapterController::class)->group(function () {
    Route::get('campus-tracker', 'campusUpdate')->name('campus.tracker'); // http://127.0.0.1:8000/campus-view?chapter=1&token=387130
    Route::get('/campus-view', 'campusView')->name('campus.view');
    Route::post('/campus/{id}', 'campusSave')->name('campus.save');
});

Route::post('ajax-create-temp-details', [ConferenceManagementController::class, 'ajaxPayment']);
Route::get('ajax/zones-by-fields', [ZoneController::class, 'getZonesByFields']);

Auth::routes(['verify' => false, 'register' => false]);

Route::get('/clear', function () {
    Artisan::call('cache:clear');
    Artisan::call('view:clear');
    Artisan::call('config:clear');
    Artisan::call('route:clear');
    echo '<p>Fully optimized.*</p>';
});

Route::get('cron/birthday-notification', [CronController::class, 'cron']);
Route::get('cron/process-approved-record-book-images/{token}', [RecordBookCronController::class, 'processApproved'])->name('cron.record-book.process-approved');
Route::get('create-nec', [CronController::class, 'createNecDummyCredentials']);
Route::get('cron/birthday-reminder/{days}', [CronController::class, 'birthdayReminderForNec']);
Route::get('cron/critical-messages-sender/{pick?}', [CronController::class, 'emailCron']);
Route::get('cron/send-report-reminders', [CronController::class, 'sendReportReminders']);
// Route::get('cron/generate-report-files/{pick?}', [CronController::class, 'generateReportFiles']);

Route::get('send-stakeholder-credentials', [CronController::class, 'sendStakeholderCredentials'])->name('send.chapter.credentials');
Route::get('send-zonal-pastor-credentials', [CronController::class, 'sendZonalPastorCredentials'])->name('send.zone.credentials');
Route::get('send-field-pastor-credentials', [CronController::class, 'sendFieldPastorCredentials'])->name('send.field.credentials');
Route::get('send-national-credentials', [CronController::class, 'sendNationalCredentials'])->name('send.national.credentials');

Route::get('utility-populate-designation', [StakeholderDesignationController::class, 'populate']);

Route::get('/preview-email/{id}', function ($id) {
    $email = CriticalEmail::with('settings')->findOrFail($id);

    $data = [
        'settings' => $email->settings,
        'type' => $email->type,
        'recipient' => $email->recipient,
        'content' => $email->content,
        'subject' => $email->subject,
        'attachments' => $email->attachments,
    ];

    return EmailService::sendEmail($data, true);
});

Route::get('/conference', [ConferenceController::class, 'index']);
Route::get('/conferences', [ConferenceController::class, 'archive'])->name('conferences.index');
Route::get('/conferences/{slug}', [ConferenceController::class, 'show'])->name('conferences.show');
Route::get('/call-for-conference-volunteers', [ConferenceVolunteerController::class, 'create'])
    ->name('conference.volunteers.create');
Route::post('/call-for-conference-volunteers', [ConferenceVolunteerController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('conference.volunteers.store');

Route::prefix('award')->as('award.')->group(function () {
    Route::get('first-class', [AwardController::class, 'firstClassSubmission'])->name('first-class-entry-submission');
    Route::get('etf-entry-submission', [AwardController::class, 'etfEntrySubmission'])->name('etf-entry-submission');

    Route::post('submit-award', [AwardController::class, 'submitAwardEntry'])->name('submit');
});

Route::get('/education-excellence-awards/etf', [AwardController::class, 'publicEducationTrustFundBeneficiaries'])
    ->name('public.awards.etf');
Route::get('/education-excellence-awards/go', [AwardController::class, 'publicGoExcellenceBeneficiaries'])
    ->name('public.awards.go');
Route::get('/education-excellence-awards/applicants/{award}/photo', [AwardController::class, 'publicApplicantPhoto'])
    ->name('public.awards.applicant-photo');
Route::get('/education-excellence-awards/{type}/{year}/applicants', [AwardController::class, 'publicBeneficiaryYearApplicants'])
    ->whereIn('type', ['etf', 'go'])
    ->whereNumber('year')
    ->name('public.awards.year-applicants');

Route::controller(HomeController::class)->group(function () {
    Route::get('/', 'index')->name('home.index');
    Route::get('/about/foundational-concept', [HomeController::class, 'foundationalConcept'])->name('about.foundational-concept');
    Route::get('/about/our-story', [HomeController::class, 'ourStory'])->name('about.our-story');
    Route::get('/about/mission-strategies', [HomeController::class, 'missionStrategies'])->name('about.mission-strategies');
    Route::get('/about/contact', [HomeController::class, 'contact'])->name('about.contact');
    Route::post('/about/contact', [HomeController::class, 'submitContact'])->middleware('throttle:5,1')->name('about.contact.submit');
    Route::get('/privacy', [HomeController::class, 'privacy'])->name('site.privacy');
    Route::get('/terms', [HomeController::class, 'terms'])->name('site.terms');
    Route::get('/leaders/our-leaders', [HomeController::class, 'ourFathers'])->name('leaders.fathers');
    Route::redirect('/leaders/our-fathers', '/leaders/our-leaders', 301);
    Route::get('/documents/{document}', [HomeController::class, 'siteDocument'])
        ->whereIn('document', ['constitution', 'code-of-conduct'])
        ->name('site.documents.show');
    Route::get('/directory', [HomeController::class, 'directory'])->name('directory.index');
    // Campus auto complete
    Route::get('/autocomplete-search', 'campusAutocomplete')->name('campus.suggestions');
    Route::get('/alumni-autocomplete-search', 'alumniAutoComplete')->name('alumni.suggestions');
    Route::get('/member-autocomplete-search', 'memberAutoComplete')->name('member.suggestions');
    // Campus routes
    Route::get('/people/campuses', 'chapters')->name('people.campuses');
    Route::post('search', 'search')->name('search');
    Route::POST('autocompletecampus', 'autocomplete')->name('campus.autocomplete');
    Route::any('people/singlecampus/{chapter?}', 'singleCampus')->name('campus.single');
    Route::get('campus-membersx/{slug}', 'studentsByChapter')->name('members.campus');
    Route::get('campus-members/{slug}', 'alumniByChapter')->name('alumni.campus');

    Route::post('contactcampus', 'contactCampus')->name('campus.contact');
    // Alumni routes
    Route::get('all-alumni', 'alumni')->name('people.alumni');
    Route::get('all-nec', 'nec')->name('people.nec');

    Route::get('all-members', 'students')->name('people.students');
    Route::get('people/{slug}', 'singleUser')->name('user.single');
    Route::get('people/{student}', 'singleStudent')->name('student.single');

    Route::POST('listing/contact', 'userContact')->name('listing.contact');
    // Student routes
    Route::POST('student/search', 'studentSearch')->name('student.search');
    // Route::POST('student/contact', 'alumniContact')->name('student.contact');

    // Events
    Route::get('/people/programs', 'programs')->name('people.programs');
    // Homepage search
    Route::get('general-search', 'generalSearch')->name('general.search');
    Route::get('search-alumni', 'alumniSearch')->name('search.alumni');
    Route::get('member/search', 'memberSearch')->name('member.search');

    Route::get('newalumni', 'newAlumni')->name('newalumni');
    Route::post('newalumni', 'saveNewAlumni')->name('newalumni.save');
    Route::get('conference-registration/{page?}', 'regPage')->name('conference.registration');
    // Route::post('/registration/{type}', 'registrationType')->name('registration');

    Route::get('newdonation', 'newDonation')->name('newdonation');
    Route::post('upload-alumni/{type}', [HomeController::class, 'uploadAlumni'])->name('upload-alumni');
    Route::get('upload-multiple', [HomeController::class, 'uploadMultiple'])->name('upload.multiple');

    Route::get('sample-listing', [HomeCOntroller::class, 'getListingSample'])->name('sample-listing');
});

Route::post('newdonation', [DonationController::class, 'redirectToGateway'])->name('newdonation.save');

// Registration links
Route::get('/registration', [ConferenceController::class, 'index'])->name('index');
Route::get('/nec/registration/portal/pay', [ConferenceController::class, 'necRegistration'])->name('nec.registration');

Route::post('checkout', [PaymentController::class, 'checkout'])->name('checkout');
Route::get('checkout/{transaction}', [PaymentController::class, 'showCheckout'])->name('show.checkout');
Route::get('checkout/{transaction}/retry', [PaymentController::class, 'retryCheckout'])
    ->middleware('signed')
    ->name('checkout.retry');

Route::post('/pay', [PaymentController::class, 'redirectToGateway'])->name('pay');
Route::get('/payment/verify/{reference}', [PaymentController::class, 'handleGatewayCallback']);
Route::any('/payment/webhook', [PaymentController::class, 'dumpWebhook']);
Route::get('/payment/analyze-webhook', [PaymentController::class, 'analyze']);
Route::get('/payment/donation-callback', [DonationController::class, 'handleDonationGatewayCallback']);
Route::get('/campaign/{slug}', [StakeholderCampaignController::class, 'showPublic'])->name('campaigns.public.show');
Route::get('/campaign/{slug}/designation/{designation}/stakeholder-name', [StakeholderCampaignController::class, 'publicDesignationStakeholderName'])
    ->middleware('throttle:30,1')
    ->name('campaigns.public.designation-name');
Route::post('/campaign/{slug}', [StakeholderCampaignController::class, 'submitPublic'])->middleware('throttle:5,1')->name('campaigns.public.submit');

Route::middleware(['auth', 'SwitchUser'])->group(function () {
    Route::get('/account', [AccountController::class, 'index'])->name('account');
    Route::get('/home', [AccountController::class, 'index'])->name('home');
    Route::get('/profile', [AccountController::class, 'profile'])->name('member.profile');
    Route::resource('stakeholderpersonnel', StakeholderController::class);
    Route::post('stakeholderpersonnel/bulk-action', [StakeholderController::class, 'bulkAction'])->name('stakeholderpersonnel.bulk-action');
    Route::post('stakeholderpersonnel/{stakeholderpersonnel}/resend-credentials', [StakeholderController::class, 'resendCredentials'])->name('stakeholderpersonnel.resend-credentials');
    Route::get('enquiries', [EmailContactController::class, 'index'])->name('enquiries.index');
    Route::post('enquiries/bulk-action', [EmailContactController::class, 'bulkAction'])->name('enquiries.bulk-action');
    Route::delete('enquiries/{emailContact}', [EmailContactController::class, 'destroy'])->name('enquiries.destroy');
    Route::controller(AdminConferenceVolunteerController::class)
        ->prefix('enquiries/conference-volunteers')->name('enquiries.volunteers.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/export', 'export')->name('export');
            Route::post('/bulk-action', 'bulkAction')->name('bulk-action');
        });
    Route::resource('stakeholdersetting', StakeholderSettingController::class);
    Route::controller(AdminStakeholderAppraisalController::class)->prefix('stakeholder-appraisals')->name('stakeholderappraisals.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/editions', 'createEdition')->name('editions.create');
        Route::put('/editions/{edition}', 'updateEdition')->name('editions.update');
        Route::post('/editions/{edition}/archive', 'archiveEdition')->name('editions.archive');
        Route::get('/{edition}/appraisals', 'appraisals')->name('edition.appraisals');
        Route::get('/export', 'export')->name('export');
        Route::get('/statistics', 'statistics')->name('statistics');
        Route::get('/statistics/export', 'statisticsExport')->name('statistics.export');
        Route::get('/statistics/pdf', 'statisticsPdf')->name('statistics.pdf');
        Route::get('/statistics/charts-pdf', 'statisticsChartsPdf')->name('statistics.charts-pdf');
        Route::get('/{stakeholder}/pdf', 'pdf')->name('pdf');
        Route::get('/{stakeholder}/self', 'editSelf')->name('self.edit');
        Route::post('/{stakeholder}/self', 'updateSelf')->name('self.update');
        Route::post('/{stakeholder}/self/silent-save', 'silentSaveSelf')->name('self.silent-save');
        Route::get('/{stakeholder}/evaluation', 'editEvaluation')->name('evaluation.edit');
        Route::post('/{stakeholder}/evaluation', 'updateEvaluation')->name('evaluation.update');
        Route::post('/{stakeholder}/evaluation/silent-save', 'silentSaveEvaluation')->name('evaluation.silent-save');
        Route::post('/{stakeholder}/unlock-self', 'unlockSelf')->name('unlock-self');
        Route::post('/{stakeholder}/unlock-evaluation', 'unlockEvaluation')->name('unlock-evaluation');
        Route::post('/{stakeholder}/remind', 'remind')->name('remind');
        Route::post('/bulk-remind', 'bulkRemind')->name('bulk-remind');
    });

    Route::resource('designation', StakeholderDesignationController::class);

    Route::resource('email', EmailController::class);
    Route::resource('paymentproviders', PaymentProviderController::class);
    Route::resource('stakeholderroles', StakeholderRoleController::class);
    Route::resource('stakeholderpermissions', StakeholderPermissionController::class);
    Route::resource('stakeholderreportsection', StakeholderReportSectionController::class);
    Route::resource('stakeholderreportsubsection', StakeholderReportSubSectionController::class);
    Route::resource('stakeholderreports', AdminReportsController::class);

    Route::controller(AwardController::class)->group(function () {
        Route::get('award-enties/go', 'goAwardEntries')->name('award.go');
        Route::get('award-enties/etf', 'etfAwardEntries')->name('award.etf');
        Route::get('award-enties/{award}', 'edit')->name('awards.edit');
        Route::get('award-enties-single/{award}', 'show')->name('awards.show');
        Route::get('award-enties-download/{award}', 'download')->name('awards.download');
        Route::delete('delete/{award}', 'destroy')->name('awards.delete');
        Route::post('archive-award/{award}', 'archive')->name('awards.archive');
        Route::delete('permanent-delete/{id}', 'permanentDelete')->name('awards.permanent.delete');
        Route::post('award-shortlist', 'shortlist')->name('awards.shortlist');
        Route::post('bulkarchive', 'bulkArchive')->name('awards.bulk-archive');
        Route::post('bulkdelete', 'bulkDelete')->name('awards.bulk-delete');
        Route::post('bulkpermanantdelete', 'bulkPermanentDelete')->name('awards.bulk-permanent-delete');
        Route::post('bulkapprove', 'bulkApprove')->name('awards.bulk-approve');
        Route::post('bulkreject', 'bulkReject')->name('awards.bulk-reject');
        Route::post('bulkshortlist', 'bulkShortlist')->name('awards.bulk.shortlist');

        Route::get('award-approve/{award}', 'approveEntry')->name('award.approve');
        Route::post('award-reject/{award}', 'rejectEntry')->name('award.reject');

        Route::post('award-update', 'updateAward')->name('awards.update');
        Route::get('download-award-report/{type}', 'awardReportsDownload')->name('award.report.download');
        Route::get('download-award-asset', 'awardAssetsDownload')->name('award.report.assets');
        Route::get('sync-asset/{id}', 'syncAsset')->name('award.sync.asset');
        Route::post('shortlist/{shortlist}/move-matching-awards', [AwardShortlistStageController::class, 'moveMatchingAwards'])->name('shortlist.move-matching-awards');
        Route::get('shortlist/{shortlist}/download-entries', [AwardShortlistStageController::class, 'downloadEntries'])->name('shortlist.download-entries');

        Route::resource('shortlist', AwardShortlistStageController::class);

    });

    Route::post('adjust-award-status/{award}', [AwardController::class, 'adjustAwardStatus'])->name('awards.adjust.status');

    Route::post('stakeholderreports-adjust-status/{report}', [AdminReportsController::class, 'adjustReportStatus'])->name('stakeholderreports.adjust.status');

    Route::get('fix-orphan-reports', [AdminReportsController::class, 'fixOrphanReport'])->name('report.fix.orphan');
    Route::get('report-analytics', [AdminReportsController::class, 'reportAnalyticsIndex'])->name('reports.analytics');
    Route::get('report-analytics/growth', [GrowthAnalysisController::class, 'admin'])->name('reports.analytics.growth');
    Route::get('/ajax/sub-sections-by-sections', [AdminReportsController::class, 'getSubSectionsBySections'])->name('get.sub-sections');

    Route::any('report-analytics/{type}', [AdminReportsController::class, 'reportAnalyticsType'])->name('reports.analytics.type');
    Route::get('stakeholderreports/export', [AdminReportsController::class, 'export'])->name('stakeholderreports.export');

    Route::get('stakeholderreports/download/{report}', [StakeholderReportsController::class, 'download'])->name('stakeholderreports.download');
    Route::get('stakeholderreports-nudge/{report}', [AdminReportsController::class, 'nudge'])->name('stakeholderreports.nudge');
    Route::post('/admin/reports/toggle-edit-mode', [AdminReportsController::class, 'toggleEditMode']);

    Route::prefix('stakeholder')->as('stakeholder.')->group(function () {
        Route::post('questions/bulk-action', [StakeholderReportQuestionController::class, 'bulkAction'])->name('questions.bulk-action');
        Route::post('questions/reorder', [StakeholderReportQuestionController::class, 'reorder'])->name('questions.reorder');
        Route::resource('questions', StakeholderReportQuestionController::class);
        Route::get('clone-question/{question}', [StakeholderReportQuestionController::class, 'cloneQuestion'])->name('questions.clone');
    });
    Route::get('campaigns/{campaign}/responses/export', [StakeholderCampaignController::class, 'exportResponses'])->name('campaigns.responses.export');
    Route::get('campaigns/{campaign}/responses', [StakeholderCampaignController::class, 'responses'])->name('campaigns.responses');
    Route::delete('campaigns/{campaign}/responses/{response}', [StakeholderCampaignController::class, 'deleteResponse'])->whereNumber('response')->name('campaigns.responses.destroy');
    Route::post('campaigns/{campaign}/duplicate', [StakeholderCampaignController::class, 'duplicate'])->name('campaigns.duplicate');
    Route::resource('campaigns', StakeholderCampaignController::class)->except(['show']);

    // Official
    Route::resource('nec', NecController::class);
    Route::get('award-settings', [AwardController::class, 'awardSettings'])->name('award.settings');
    Route::post('award-settings', [AwardController::class, 'updateAwardSettings'])->name('award.settings.update');
    Route::get('general-settings', [SettingController::class, 'editGeneralSettings'])
        ->name('general-settings.edit');
    Route::patch('general-settings', [SettingController::class, 'updateGeneralSettings'])
        ->name('general-settings.update');

    Route::get('archived-nec', [NecController::class, 'archivedNec'])->name('archive.nec.index');
    Route::post('process-archive-nec', [NecController::class, 'archiveNec'])->name('nec.archive');

    Route::get('nec-delete/{id}', [NecController::class, 'delete'])->name('nec.delete');
    Route::resource('users', UserController::class);

    Route::get('users-extraction', [RecordBookUploadController::class, 'index'])->name('users.extraction.index');
    Route::post('users-extraction/bulk-action', [RecordBookUploadController::class, 'bulkAction'])->name('users.extraction.bulk-action');
    Route::post('users-extraction/{upload}/extract', [RecordBookUploadController::class, 'extract'])->name('users.extraction.extract');
    Route::post('users-extraction/{upload}/approve', [RecordBookUploadController::class, 'approve'])->name('users.extraction.approve');
    Route::post('users-extraction/process-approved', [RecordBookUploadController::class, 'processApproved'])->name('users.extraction.process-approved');
    Route::delete('users-extraction/{upload}', [RecordBookUploadController::class, 'destroy'])->name('users.extraction.destroy');
    Route::get('users-extraction/{upload}/records', [RecordBookExtractedRecordController::class, 'index'])->name('users.extraction.records.index');
    Route::post('users-extraction/{upload}/records', [RecordBookExtractedRecordController::class, 'store'])->name('users.extraction.records.store');
    Route::post('users-extraction/{upload}/records/bulk', [RecordBookExtractedRecordController::class, 'bulk'])->name('users.extraction.records.bulk');
    Route::post('users-extraction/{upload}/records/bulk-update', [RecordBookExtractedRecordController::class, 'bulkUpdate'])->name('users.extraction.records.bulk-update');
    Route::put('users-extraction/{upload}/records/{record}', [RecordBookExtractedRecordController::class, 'update'])->name('users.extraction.records.update');
    Route::post('users-extraction/{upload}/records/{record}/approve', [RecordBookExtractedRecordController::class, 'approve'])->name('users.extraction.records.approve');
    Route::delete('users-extraction/{upload}/records/{record}', [RecordBookExtractedRecordController::class, 'destroy'])->name('users.extraction.records.destroy');

    Route::get('export-users', [UserController::class, 'exportUsers'])->name('users.export');

    Route::get('donations-all', [DonationController::class, 'allDonations'])->name('donations.all');
    Route::get('listing-pending', [UserController::class, 'pendingListing'])->name('listing-pending');
    // Route::get('trashedusers', 'trashedUsers')->name('users.trashed');
    // Route::get('deleteusers/{id}', 'delete')->name('users.delete');

    Route::controller(UserController::class)->group(function () {
        Route::post('allusers', 'allUsers')->name('users.all');
        Route::post('allpending', 'allPendingUsers')->name('users.pending');
        Route::post('listing-pending/bulk-action', 'bulkPendingAction')->name('users.pending.bulk-action');
        Route::get('approve-pending/{user}', 'approvePendingUser')->name('user.single.approve');
        Route::get('approve-pending/{user}', 'approvePendingUser')->name('user.single.approve');
        Route::get('reject-pending/{user}', 'rejectPendingUser')->name('user.single.reject');
        Route::get('delete-pending/{user}', 'deletePendingUser')->name('user.single.delete');
        Route::get('trashedusers', 'trashedUsers')->name('users.trashed');
        Route::post('trashedusers/bulk-action', 'bulkTrashedAction')->name('users.trashed.bulk-action');
        Route::get('deleteusers/{id}', 'delete')->name('users.delete');
        Route::get('restoreuser/{id}', 'restore')->name('users.restore');
        Route::patch('users/profile/{user}', 'saveProfile')->name('users.profile.save');
        Route::get('users/import/index', 'usersImportIndex')->name('users.import.index');
        Route::post('users/import/index', 'import')->name('users.import');

        Route::get('/official/import/index', 'officialsImportIndex')->name('officials.import.index');
        Route::get('/official/export', 'officialsExport')->name('officials.export');
        Route::post('/official/import', 'import')->name('officials.import');
    });
    Route::resource('events', EventController::class);
    Route::resource('useremails', UserEmailsController::class);

    Route::controller(ConferenceEditionController::class)->group(function () {
        Route::get('conferenceeditions/{id}/edit', 'edit')->name('edit.conference.edition');
        Route::get('showedition/{id}', 'show')->name('show.conference.edition');
        Route::post('clone-edition/{id}', 'clone')->name('clone.conference.edition');
        Route::get('chart-data/{id}', 'chart')->name('conference.edition.chart');
    });

    Route::controller(ConferenceUtilityToolsController::class)->group(function () {
        Route::get('conferenceutilitytools', 'utilityIndex')->name('conference.utility.tools');
        Route::get('fix-attempted-registration', 'fixAttemptedRegistration')->name('edition.fix.attempted');
    });

    Route::resource('conferenceeditions', ConferenceEditionController::class);

    // Conference management
    Route::resource('conferencemanagement', ConferenceManagementController::class);
    // Route::get('tempusers', [TransactionController::class, 'attemptedTransactions'])->name('tempusers.index');

    Route::post('fetch-transaction', [PaymentController::class, 'paystackGetCustomerIdByEmail'])->name('admin.transactions.fetch');

    Route::controller(TransactionController::class)->group(function () {
        Route::get('conference-transactions/{edition}/{transaction}', 'showSingleTransaction')->name('conference.transactions.show');
        Route::get('conference-transactions/{edition}/{transaction}/receipt', 'downloadReceipt')->name('conference.transactions.receipt');
        Route::post('conference-transactions/{edition}/{transaction}/requery-provider', 'requeryProvider')->name('conference.transactions.requery-provider');
        Route::post('conference-transactions/{edition}/{transaction}/resolve', 'resolveSingleTransaction')->name('conference.transactions.resolve');
        Route::get('conference-transactions/{edition?}', 'transactions')->name('conference.transactions');
        // Route::get('conference-transaction-delete/{id}/{edition}', 'destroyTransaction')->name('conference.transaction.delete');
        Route::any('transaction-bulk-action/{edition}', 'bulkAction')->name('conference.transactions.bulkAction');

        Route::get('tempusers-transfer-confirm/{id}', 'confirmTransfer')->name('tempusers.transfer.confirm');
        Route::get('tempusers-onsite-confirm/{id}', 'confirmOnSiteTransfer')->name('tempusers.onsite.confirm');

        Route::get('requery/{id}', 'requery')->name('tempusers.requery');
        Route::post('verify-multiple-payments', 'requeryMultiple')->name('tempusers.requery-multiple');
        Route::get('set-and-verify-reference/{reference}/{temp_id}', 'setAndVerifyReference')->name('set-and-verify-reference');

        Route::post('update-transaction/{id}', 'updateTransaction')->name('conference.transactions.update');
    });

    // Participant management
    Route::resource('participants', ConferenceManagementController::class);
    Route::resource('criticalEmail', CriticalEmailController::class);

    Route::controller(CriticalEmailController::class)->group(function () {
        Route::get('CriticalEmail-delete/{id}', 'destroy')->name('CriticalEmail.delete');
    });

    Route::post('/critical-email/bulk', [CriticalEmailController::class, 'bulkAction'])
        ->name('criticalEmail.bulkAction');

    Route::controller(ConferenceManagementController::class)->group(function () {
        // Import conference users
        Route::get('participants/import/index', 'usersImportIndex')->name('conferenceusers.import.index');
        Route::get('conference-users-import/{type}', 'getAdminParticipantSample')->name('conference.usersexport.sample');
        Route::post('participants-import', 'import')->name('conferenceusers.import');
        Route::post('conference-users-export/{type}', 'import')->name('conferenceuser.import');
        Route::post('admin-conference-users-import/{type}', 'adminImport')->name('admin.conferenceuser.import');
        Route::get('conferenceparticipants/{type?}/{edition?}/{slug?}', 'participants')->name('conference.participants');
        Route::get('create-conferenceparticipants/{edition?}', 'create')->name('conference.participants.create');
        Route::post('store-conferenceparticipants/{edition?}', 'store')->name('conference.participants.store');
        Route::get('edit-conferenceparticipants/{id}/edit/{edition?}', 'edit')->name('conference.participants.edit');
        Route::PATCH('update-conferenceparticipants/{id}/update', 'update')->name('conference.participants.update');
        Route::PATCH('admin-update-conferenceparticipants/{id}/update', 'update')->name('conference.participants.admin.update');
        Route::get('resendwelcomemail/{id}/show', 'resendEmail')->name('participants.resendmail');
        Route::get('participant/delete/{id}', 'destroy')->name('conferenceparticipants.delete');
        Route::get('trashed/participants', 'trashed')->name('conferenceparticipants.trashed');

        Route::get('conferencestaff/{edition?}', 'staffIndex')->name('conference.staff');
        Route::get('conferencestaff-create/{edition?}', 'staffCreate')->name('conference.staff.create');
        Route::post('conferencestaff-store/{edition?}', 'staffStore')->name('conference.staff.store');
        Route::get('conferencestaff-edit/{id}/{edition?}', 'staffEdit')->name('conference.staff.edit');
        Route::PATCH('conferencestaff-update/{id}', 'staffUpdate')->name('conference.staff.update');
        Route::get('conferencestaff.delete/{id}', 'destroyStaff')->name('conferencestaff.delete');

        Route::get('conferencecards/{id}', 'getCard')->name('participants.card');
        Route::get('user/meal/{id}', 'getMealTicket')->name('meal.ticket');
    });

    Route::post('conference-query-payment', [PaymentController::class, 'requery'])->name('conference.queryPayment');

    Route::controller(DynamicImageGeneratorController::class)->group(function () {
        Route::post('generate-template-preview/{edition_id}', 'generateTemplatePreview')->name('template.preview');
    });

    Route::controller(ConferenceManagementController::class)->group(function () {
        Route::get('conferenceusers/export', 'exportParticipants')->name('conferenceusers.export');
    });

    Route::resource('hostels', HostelController::class);
    Route::controller(HostelController::class)->group(function () {
        Route::get('hostels/delete/{id}', 'destroy')->name('hostels.delete');
        Route::get('hostel-export/{id}', 'participantExport')->name('hostelusers.export');
        Route::get('hostels-repair-allocation', 'repairHostelAllocation')->name('hostel.repair.allocation');
        Route::get('hostels-auto-allocate/{edition}', 'autoAllocateHostel')->name('hostels.auto.allocate');

        Route::post('hostels-merger', 'hostelMerger')->name('hostels.merge');
        Route::post('get-available-hostels', 'getAvailableHostels')->name('get.available.hostels');
    });

    Route::controller(ServicePointController::class)->group(function () {
        Route::get('service-point-repair-allocation', 'repairServicePointAllocation')->name('servicepoint.repair.allocation');
        Route::post('service-point-merger', 'servicePointMerger')->name('servicepoint.merge');
        Route::post('get-available-service-points', 'getAvailableServicePoints')->name('get.available.service_point');
        Route::get('sp-auto-allocate/{edition}', 'autoAllocateServicePoint')->name('sp.auto.allocate');
    });

    Route::get('food-export/{id}', [ServicePointController::class, 'participantExport'])->name('foodusers.export');
    Route::resource('conferencesettings', ConferenceSettingController::class);
    Route::resource('generalsettings/ministry', MinistryController::class);
    Route::get('ministry/{ministry}/assignment-types', [MinistryController::class, 'assignmentTypes'])
        ->name('ministries.assignment.types');

    Route::get('generalsettings/ministryfield/{ministry}', [MinistryFieldController::class, 'index'])->name('ministryfield.index');
    Route::prefix('generalsettings/{ministry}')->group(function () {
        Route::get('fields', [MinistryFieldController::class, 'index'])->name('ministries.fields.index');
        Route::get('fields/create', [MinistryFieldController::class, 'create'])->name('ministries.fields.create');
        Route::post('fields', [MinistryFieldController::class, 'store'])->name('ministries.fields.store');
        Route::get('fields/{field}/edit', [MinistryFieldController::class, 'edit'])->name('ministries.fields.edit');
        Route::put('fields/{field}', [MinistryFieldController::class, 'update'])->name('ministries.fields.update');
        Route::delete('fields/{field}', [MinistryFieldController::class, 'destroy'])->name('ministries.fields.destroy');
    });

    Route::get('/reset', [ConferenceSettingController::class, 'resetData'])->name('database.clear');

    Route::resource('foods', ServicePointController::class);
    Route::get('foods/delete/{id}', [ServicePointController::class, 'destroy'])->name('foods.delete');

    Route::controller(UserController::class)->group(function () {
        Route::get('/nec/import/index', 'necsImportIndex')->name('necs.import.index');
        Route::get('/nec/export', 'necsExport')->name('necs.export');
        Route::post('/nec/import', 'import')->name('necs.import');

        Route::get('/alumnis/import/index', 'alumnisImportIndex')->name('alumnis.import.index');
        Route::get('/alumnis/export', 'alumnisExport')->name('alumnis.export');
        Route::post('/alumnis/import', 'import')->name('alumnis.import');

        Route::get('/moderators/import/index', 'moderatorsImportIndex')->name('moderators.import.index');
        Route::get('/moderators/export', 'moderatorsExport')->name('moderators.export');
        Route::post('/moderators/import', 'import')->name('moderators.import');
        Route::get('/medical/import/index', 'medicalImportIndex')->name('medical.import.index');
        Route::get('/medical/export', 'medicalExport')->name('medical.export');
        Route::post('/medical/import', 'import')->name('medical.import');

        Route::get('/choir/import/index', 'choirImportIndex')->name('choir.import.index');
        Route::get('/choir/export', 'choirExport')->name('choir.export');
        Route::post('/choir/import', 'import')->name('choir.import');

        Route::get('medical', 'getMedical')->name('user.medical');
        Route::get('choir', 'getChoir')->name('user.choir');
        Route::get('choir/{id}/edit', 'editChoir')->name('choir.edit');
        Route::get('medic/{id}/edit', 'editMedic')->name('medic.edit');

        // Route::get('nec', 'getNec')->name('user.nec');
        Route::get('nec/{id}/edit', 'editNec')->name('nec.edit');
        Route::get('nec/{id}/edit', 'editOfficial')->name('official.edit');

        Route::get('users-export/{type}', 'getAdminParticipantSample')->name('usersexport.sample');
    });

    Route::resource('officials', OfficialController::class);

    Route::resource('chapters', ChapterController::class);
    Route::post('chapters/{chapter}/meetings', [ChapterMeetingController::class, 'store'])->name('chapters.meetings.store');
    Route::put('chapters/{chapter}/meetings/{meeting}', [ChapterMeetingController::class, 'update'])->name('chapters.meetings.update');
    Route::delete('chapters/{chapter}/meetings/{meeting}', [ChapterMeetingController::class, 'destroy'])->name('chapters.meetings.destroy');
    Route::post('/chapters/{chapter}/move-members', [ChapterController::class, 'moveMembers'])
        ->name('chapters.move-members');
    Route::controller(ChapterController::class)->group(function () {
        Route::get('newtoken/{id}', 'generateNewToken')->name('chapter.newtoken');
        Route::get('chapters/delete/{chapter}', 'destroy')->name('chapters.delete');
        Route::get('/chapter/exporting', 'chaptersExport')->name('chapters.export');
        Route::get('/token', 'generate')->name('token');
        // Route::get('/campus', 'campusUpdate')->name('campus.update');
        // Route::post('/campus', 'campusView')->name('campus.view');
        // Route::post('/campus/{id}', 'campussave')->name('campus.save');
    });

    Route::resource('fields', FieldController::class);
    Route::controller(FieldController::class)->group(function () {
        Route::get('fields/delete/{id}', 'destroy')->name('fields.delete');
    });

    Route::resource('zones', ZoneController::class);
    Route::get('ajax/field/{fieldId}/zones', [ZoneController::class, 'getZonesByField'])->name('zones.getbyfield');

    Route::post('ajax/designations-by-role', [StakeholderDesignationController::class, 'getDesignationsByRole'])->name('designations.getbyrole');
    Route::get('/ajax/offices/{role}', [StakeholderDesignationController::class, 'getOfficesByRole'])->name('designations.getofficesbyrole');

    Route::get('zones/delete/{id}', [ZoneController::class, 'destroy'])->name('zones.delete');

    Route::get('officials/delete/{official}', [OfficialController::class, 'delete'])->name('officials.delete');

    Route::controller(SystemLogController::class)->group(function () {
        Route::get('errors', 'index')->name('errors.index');
        Route::post('errors/clear', 'clearDatabaseLogs')->name('errors.clear');
        Route::get('errors/recent', 'recentLogs')->name('errors.recent');
        Route::get('errors/recurring', 'recurringErrors')->name('errors.recurring');
        Route::get('delete-error/{id}', 'delete')->name('error.delete');
    });

    Route::controller(ErrorLogFileController::class)->group(function () {
        Route::get('error-log-files', 'index')->name('error-files.index');
        Route::get('error-log-files/download/{file}', 'download')->name('error-files.download');
        Route::delete('error-log-files/delete/{file}', 'delete')->name('error-files.delete');
        Route::post('error-log-files/delete-all', 'deleteAll')->name('error-files.deleteAll');
    });

    Route::resource('moderators', ModeratorController::class);
    Route::get('moderators/delete/{id}', [ModeratorController::class, 'destroy'])->name('moderators.delete');

    Route::controller(SwitchUserController::class)->group(function () {
        Route::get('/switch/{id}/{type?}', 'index')->name('switchuser');
        Route::get('/stopswitching', 'stopSwitching')->name('stop.switchuser');
    });

    Route::resource('alumni', AlumniController::class);
    Route::get('alumnis/delete/{id}', [AlumniController::class, 'destroy'])->name('alumni.delete');
    Route::resource('participants', AccountController::class)->except([
        'create', 'store', 'destroy', 'index', 'show',
    ]);

    Route::resource('posts', PostController::class);
    Route::controller(PostController::class)->group(function () {
        Route::get('trashedposts', 'trashed')->name('posts.trashed');
        Route::get('restorepost/{id}', 'restore')->name('posts.restore');
        Route::get('posts/approve/{id}', 'approve')->name('posts.approve');
        Route::get('posts/unapprove/{id}', 'unapprove')->name('posts.unapprove');
        Route::get('posts/delete/{id}', 'destroy')->name('posts.delete');
        Route::get('posts/userdelete/{id}', 'userdelete')->name('posts.userdelete');
        Route::get('postfile/{filename}', 'getfile')->name('get.file');
        Route::post('postfilereplace', 'replaceFile')->name('file.replace');
    });

    Route::patch('profile', [SettingController::class, 'saveProfile'])->name('profile.save');

    Route::resource('materials', MaterialController::class);
    Route::get('material/delete/{id}', [MaterialController::class, 'destroy'])->name('materials.delete');

    Route::resource('payouts', PayoutController::class);
    Route::resource('donations', DonationController::class);

    Route::prefix('conference-plans/{edition}')->name('conference_plans.')->group(function () {
        Route::get('/', [ConferencePlanController::class, 'index'])->name('index');
        Route::get('/create', [ConferencePlanController::class, 'create'])->name('create');
        Route::get('/registration-field-options', [ConferencePlanController::class, 'registrationFieldOptions'])->name('registration-fields');
        Route::post('/', [ConferencePlanController::class, 'store'])->name('store');
        Route::get('/{conferencePlan}/edit', [ConferencePlanController::class, 'edit'])->name('edit');
        Route::put('/{conferencePlan}', [ConferencePlanController::class, 'update'])->name('update');
        Route::delete('/{conferencePlan}', [ConferencePlanController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('conference-schedule/{edition}')->name('conference_schedule.')->group(function () {
        Route::get('/', [ConferenceScheduleController::class, 'index'])->name('index');
        Route::get('/create', [ConferenceScheduleController::class, 'create'])->name('create');
        Route::post('/', [ConferenceScheduleController::class, 'store'])->name('store');
        Route::get('/{conferenceSchedule}/edit', [ConferenceScheduleController::class, 'edit'])->name('edit');
        Route::put('/{conferenceSchedule}', [ConferenceScheduleController::class, 'update'])->name('update');
        Route::delete('/{conferenceSchedule}', [ConferenceScheduleController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('conference-speakers')->name('conference_speakers.')->group(function () {
        Route::get('/', [ConferenceSpeakerController::class, 'index'])->name('index');
        Route::get('/create', [ConferenceSpeakerController::class, 'create'])->name('create');
        Route::post('/', [ConferenceSpeakerController::class, 'store'])->name('store');
        Route::get('/{conferenceSpeaker}/edit', [ConferenceSpeakerController::class, 'edit'])->name('edit');
        Route::put('/{conferenceSpeaker}', [ConferenceSpeakerController::class, 'update'])->name('update');
        Route::delete('/{conferenceSpeaker}', [ConferenceSpeakerController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('conference-faqs')->name('conference_faqs.')->group(function () {
        Route::get('/', [ConferenceFaqController::class, 'index'])->name('index');
        Route::get('/create', [ConferenceFaqController::class, 'create'])->name('create');
        Route::post('/', [ConferenceFaqController::class, 'store'])->name('store');
        Route::get('/{conferenceFaq}/edit', [ConferenceFaqController::class, 'edit'])->name('edit');
        Route::put('/{conferenceFaq}', [ConferenceFaqController::class, 'update'])->name('update');
        Route::delete('/{conferenceFaq}', [ConferenceFaqController::class, 'destroy'])->name('destroy');
    });

});

// Route::get('verify-otp/{otp_id}/{type}', [StakeholderLoginController::class,'verifyOtp'])->name('stakverify.otp');

Route::prefix('stakeholders')->as('stakeholders.')->group(function () {
    // Stakeholder Login Routes
    Route::controller(StakeholderLoginController::class)->group(function () {
        Route::get('/login', 'showStakeholderLoginForm')->name('loginpage');
        Route::post('/login', 'stakeHolderLogin')->name('login');
        Route::get('/logout', 'logout')->name('logout');

        Route::get('/forgot-password', 'showForgotPasswordForm')->name('forgot-password');
        Route::post('/send-forgot-password-link', 'sendForgotPasswordLink')->name('forgot-password.send');

        Route::post('/verify-otp', 'verifyOtp')->name('verify.otp');
        Route::post('/resend-otp', 'resendOtp')->name('resend.otp');

        Route::post('reset-password', 'resetPassword')->name('reset-password.submit');
        Route::get('reset-password/{user}/{type}', 'showResetPasswordForm')->middleware('otp')->name('reset-password');
    });

    // Routes requiring stakeholder authentication
    Route::middleware(['stakeholder'])->group(function () {
        // Reports
        // Stakeholder Account Routes
        Route::controller(StakeholderAccountController::class)->group(function () {
            Route::get('/dashboard', 'dashboard')->name('dashboard');
            Route::get('/profile', 'profile')->name('profile');
            Route::post('/profile', 'saveProfile')->name('saveprofile');
        });

        Route::controller(StakeholderAppraisalController::class)->prefix('appraisal')->name('appraisal.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/self-appraisal', 'my')->name('my');
            Route::post('/self-appraisal', 'saveMyAppraisal')->name('my.store');
            Route::get('/evaluations', 'evaluations')->name('evaluations');
            Route::get('/evaluations/{stakeholder}', 'evaluate')->name('evaluations.show');
            Route::get('/evaluations/{stakeholder}/pdf', 'pdf')->name('evaluations.pdf');
            Route::post('/evaluations/{stakeholder}', 'saveEvaluation')->name('evaluations.store');

            Route::get('/appraisee', 'appraisee')->name('appraisee');
            Route::get('/appraiser', 'appraiser')->name('appraiser');
        });

        Route::resource('reports', StakeholderReportsController::class);

        Route::controller(ChapterGalleryController::class)->prefix('campus-gallery')->name('gallery.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{photo}', 'update')->name('update');
            Route::delete('/{photo}', 'destroy')->name('destroy');
        });

        Route::get('campus-enquiries', [EmailContactController::class, 'campusIndex'])->name('enquiries.index');

        Route::controller(ChapterNeedController::class)->prefix('campus-needs')->name('needs.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{need}', 'update')->name('update');
            Route::delete('/{need}', 'destroy')->name('destroy');
        });

        Route::controller(AwardController::class)->group(function () {
            Route::get('go-award-enties', 'goAwardEntries')->name('award.go');
            Route::get('etf-award-enties', 'etfAwardEntries')->name('award.etf');
        });

        Route::get('financial-reports', [StakeholderReportsController::class, 'financialReports'])->name('financial.report');
        Route::get('download-financial-reports/{report}', [StakeholderReportsController::class, 'financialReportsDownload'])->name('financial.reports.download');

        Route::controller(StakeholderReportsController::class)->group(function () {
            Route::get('/reports/delete/{report}', 'delete')->name('reports.delete');
            Route::get('/reports/print/{report}', 'download')->name('reports.print');
            Route::get('reports/download/{report}', 'download')->name('reports.download');
            Route::get('reports/nudge/{report}', 'nudge')->name('reports.nudge');
            Route::post('reports/reject/{report}', 'rejectReport')->name('reports.reject');
            Route::get('reports/approve/{report}', 'approveReport')->name('reports.approve');
            // Route::get('reports/analysis', 'reportAnalysis')->name('reports.analysis');

            Route::get('report-analytics', [StakeholderReportsController::class, 'reportAnalyticsIndex'])->name('reports.analytics');
            Route::get('report-analytics/growth', [GrowthAnalysisController::class, 'stakeholder'])->name('reports.analytics.growth');
            Route::any('report-analytics/{type}', [StakeholderReportsController::class, 'reportAnalyticsType'])->name('reports.analytics.type');
            Route::get('stakeholderreports/export', [StakeholderReportsController::class, 'export'])->name('report.export');
        });

        // Payments
        Route::resource('payments', StakeholderPaymentController::class);
        Route::controller(StakeholderPaymentController::class)->group(function () {
            Route::get('/payments/delete/{id}', 'delete')->name('payments.delete');
            Route::get('/payments/download-pop/{id}', 'downloadPop')->name('pop.download');
            Route::post('/payments/export-pop', 'exportPop')->name('pop.export');
        });

        // Member Management
        Route::controller(StakeholderAccountController::class)->group(function () {

            // Member management
            Route::get('users', 'memberIndex')->name('users.index');
            Route::post('all', 'allMemberUsers')->name('all');
            Route::post('users', 'memberStore')->name('users.store');
            Route::get('users/create', 'memberCreate')->name('users.create');
            Route::get('users/record-book', 'recordBookUpload')->name('users.record-book');
            Route::post('users/record-book', 'storeRecordBookImages')->name('users.record-book.store');
            Route::delete('users/record-book/{upload}', 'deleteRecordBookImage')->name('users.record-book.destroy');
            Route::get('users/record-book/{upload}/records', [RecordBookExtractedRecordController::class, 'index'])->name('users.record-book.records.index');
            Route::post('users/record-book/{upload}/records', [RecordBookExtractedRecordController::class, 'store'])->name('users.record-book.records.store');
            Route::post('users/record-book/{upload}/records/bulk', [RecordBookExtractedRecordController::class, 'bulk'])->name('users.record-book.records.bulk');
            Route::post('users/record-book/{upload}/records/bulk-update', [RecordBookExtractedRecordController::class, 'bulkUpdate'])->name('users.record-book.records.bulk-update');
            Route::put('users/record-book/{upload}/records/{record}', [RecordBookExtractedRecordController::class, 'update'])->name('users.record-book.records.update');
            Route::post('users/record-book/{upload}/records/{record}/approve', [RecordBookExtractedRecordController::class, 'approve'])->name('users.record-book.records.approve');
            Route::delete('users/record-book/{upload}/records/{record}', [RecordBookExtractedRecordController::class, 'destroy'])->name('users.record-book.records.destroy');
            Route::get('alumni/record-book', 'recordBookUpload')->name('alumni.record-book');
            Route::get('users/{user}/edit', 'memberEdit')->name('users.edit');
            Route::patch('users/{user}', 'memberUpdate')->name('users.update');

            // Export / Import
            Route::get('export-users', 'exportUsers')->name('export');

            Route::get('users/import/index', 'usersImportIndex')
                ->name('import.index');

            Route::post('users/import/index', 'import')
                ->name('users.import');

            // Legacy delete (if still needed)
            // Route::get('deleteusers/{id}', 'delete')
            // ->name('users.delete');

            // Alumni Management
            Route::get('alumni', 'alumniIndex')->name('alumni.index');
            Route::post('allalumni', 'allMemberalumni')->name('alumni.all');
            Route::post('alumni', 'memberStore')->name('alumni.store');
            Route::get('alumni/create', 'memberCreate')->name('alumni.create');
            Route::get('alumni/{user}/edit', 'memberEdit')->name('alumni.edit');
            Route::patch('alumni/{user}', 'memberUpdate')->name('alumni.update');

            Route::get('chapters', 'chapterIndex')->name('chapters.index');
            Route::get('chapters/{chapter}/edit', 'chapterEdit')->name('chapters.edit');
            Route::put('chapters/{chapter}', 'chapterUpdate')->name('chapters.update');
            Route::post('chapters/{chapter}/meetings', [ChapterMeetingController::class, 'store'])->name('chapters.meetings.store');
            Route::put('chapters/{chapter}/meetings/{meeting}', [ChapterMeetingController::class, 'update'])->name('chapters.meetings.update');
            Route::delete('chapters/{chapter}/meetings/{meeting}', [ChapterMeetingController::class, 'destroy'])->name('chapters.meetings.destroy');
        });

        // Award Management
        Route::controller(AwardController::class)->group(function () {
            Route::get('award-enties/go', 'goAwardEntries')->name('award.go');
            Route::get('award-enties/etf', 'etfAwardEntries')->name('award.etf');
            Route::get('award-enties/{award}', 'edit')->name('awards.edit');
            Route::get('award-enties-single/{award}', 'show')->name('awards.show');
            Route::get('award-enties-download/{award}', 'download')->name('awards.download');

            Route::get('award-approve/{award}', 'approveEntry')->name('award.approve');
            Route::post('award-reject/{award}', 'rejectEntry')->name('award.reject');

            Route::post('award-update', 'updateAward')->name('awards.update');
        });

    });
});

// Reusable blog module routes.
require base_path('app/Modules/Blog/routes.php');

// Get signature Image
Route::get('/protected-files/{file}', fn ($file) => app(FileUploadService::class)->serveProtectedFile($file)
)->middleware('stakeholder')->name('protected.download');

Route::get('/admin-protected-files/{file}', fn ($file) => app(FileUploadService::class)->serveProtectedFile($file)
)->middleware('auth')->name('admin.protected.download');

// Keep old blog links working after the public newsroom moved to /news.
Route::redirect('/blog', '/news', 301)->name('blog.legacy.index');
Route::get('/blog/{slug}', fn (string $slug) => redirect()->route('blog.show', $slug, 301))
    ->where('slug', '[^/]+')->name('blog.legacy.show');

// Nomination management is for authenticated web admins / authorized web users;
// the public nomination form remains available to participants.
Route::controller(\App\Http\Controllers\NominationController::class)->group(function () {
    Route::get('/nominations', 'index')->name('nominations.index');
    Route::get('/nominations/create', 'create')->name('nominations.create');
    Route::post('/nominations', 'store')->name('nominations.store');
    Route::post('/nominations/{nomination}/duplicate', 'duplicate')->name('nominations.duplicate');
    Route::get('/nominations/{nomination}/edit', 'edit')->name('nominations.edit');
    Route::put('/nominations/{nomination}', 'update')->name('nominations.update');
    Route::get('/nominations/{nomination}/results', 'results')->name('nominations.results');
    Route::get('/nominations/{nomination}/results/export', 'exportSummary')->name('nominations.summary.export');
    Route::get('/nominations/{nomination}/participants/{credential}', 'participant')->whereNumber('credential')->name('nominations.participant');
    Route::delete('/nominations/{nomination}/participants/{credential}/submission', 'deleteSubmission')->whereNumber('credential')->name('nominations.submission.destroy');
    Route::get('/nominate/{slug}', 'show')->middleware('throttle:30,1')->name('nominations.public');
    Route::post('/nominate/{slug}', 'submit')->middleware('throttle:10,1')->name('nominations.submit');
});

// Preserve original WordPress article URLs after import.
Route::get('/{legacyPath}', function (string $legacyPath) {
    $fromPath = '/'.trim($legacyPath, '/');
    $redirect = \Illuminate\Support\Facades\DB::table('blog_redirects')
        ->where('from_path', $fromPath)
        ->first();

    abort_unless($redirect, 404);

    return redirect($redirect->to_path, (int) $redirect->status_code);
})->where('legacyPath', '.*')->name('legacy.blog.redirect');
