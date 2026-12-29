<?php

use App\Http\Controllers\AcademicController;
use App\Http\Controllers\AppReleaseController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CommunicationController as Comm;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceTokenController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamSmsController;
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\IdCardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\ResultLinkController;
use App\Http\Controllers\SiteContentController as Site;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudyResourceAdminController as ResourceAdmin;
use App\Http\Controllers\StudyResourceController as Resource;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/* ---------------------------------------------------------------- public */
Route::controller(PublicController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/teachers', 'teachers')->name('teachers');
    Route::get('/gallery', 'gallery')->name('gallery');
    Route::get('/notices', 'notices')->name('public.notices');
    Route::get('/notices/{notice}', 'notice')->name('public.notice');
    Route::get('/faq', 'faq')->name('faq');
    Route::get('/contact', 'contact')->name('contact');
    Route::get('/manifest.webmanifest', 'manifest')->name('manifest');
    Route::get('/admission', 'admission')->name('admission');
    Route::post('/inquiry', 'inquiry')->name('inquiry')->middleware('throttle:10,1');
    Route::get('/page/{page}', 'page')->name('page');
    Route::get('/lang/{locale}', 'switchLanguage')->name('locale');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Android app: which build should be running, and where to download the newest one
Route::get('/mobile/version.json', [AppReleaseController::class, 'version'])->name('mobile.version')->middleware('throttle:60,1');
Route::get('/mobile/download', [AppReleaseController::class, 'download'])->name('mobile.download');

/* ---------------------------------------------------------------- portal */
Route::get('/r/{exam}/{student}', ResultLinkController::class)->middleware('auth')->name('result.link');

// short-lived signed link so the phone app can hand a study file to the system browser (which has no login session)
Route::get('/files/{resource}/{file}/{mode}', [Resource::class, 'signed'])->whereNumber(['resource', 'file'])->whereIn('mode', ['view', 'download'])->middleware('signed')->name('resources.file.signed');

Route::middleware('auth')->prefix('app')->name('app.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    // push notification token of the phone
    Route::post('/device-token', [DeviceTokenController::class, 'store'])->name('device-token.store');
    Route::delete('/device-token', [DeviceTokenController::class, 'destroy'])->name('device-token.destroy');

    // profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    // notices (everyone reads, staff manage)
    Route::get('/notices', [Comm::class, 'notices'])->name('notices');
    Route::middleware('role:admin,teacher,accounts')->group(function () {
        Route::get('/notices/create', [Comm::class, 'noticeForm'])->name('notices.create');
        Route::post('/notices', [Comm::class, 'noticeSave'])->name('notices.store');
        Route::get('/notices/{notice}/edit', [Comm::class, 'noticeForm'])->name('notices.edit');
        Route::put('/notices/{notice}', [Comm::class, 'noticeSave'])->name('notices.update');
        Route::delete('/notices/{notice}', [Comm::class, 'noticeDelete'])->name('notices.destroy');
    });
    Route::get('/notices/{notice}', [Comm::class, 'noticeShow'])->name('notices.show');

    // messages
    Route::get('/messages', [Comm::class, 'inbox'])->name('messages');
    Route::get('/messages/new', [Comm::class, 'compose'])->name('messages.new');
    Route::post('/messages', [Comm::class, 'send'])->name('messages.send');
    Route::get('/messages/with/{user}', [Comm::class, 'thread'])->name('messages.thread');
    Route::get('/messages/with/{user}/poll', [Comm::class, 'poll'])->name('messages.poll');

    // study resources: the admin manages and shares, everyone else opens what was shared with them
    Route::middleware('role:admin')->prefix('resources')->name('resources.')->group(function () {
        Route::get('/manage', [ResourceAdmin::class, 'index'])->name('manage');
        Route::get('/manage/create', [ResourceAdmin::class, 'create'])->name('create');
        Route::post('/manage', [ResourceAdmin::class, 'store'])->name('store');
        Route::get('/manage/{resource}/edit', [ResourceAdmin::class, 'edit'])->name('edit');
        Route::put('/manage/{resource}', [ResourceAdmin::class, 'update'])->name('update');
        Route::delete('/manage/{resource}', [ResourceAdmin::class, 'destroy'])->name('destroy');
        Route::get('/manage/{resource}/share', [ResourceAdmin::class, 'share'])->name('share');
        Route::post('/manage/{resource}/share', [ResourceAdmin::class, 'shareStore'])->name('share.store');
        Route::delete('/manage/{resource}/share/{share}', [ResourceAdmin::class, 'shareDestroy'])->name('share.destroy');
        Route::get('/categories', [ResourceAdmin::class, 'categories'])->name('categories');
        Route::post('/categories', [ResourceAdmin::class, 'categoryStore'])->name('categories.store');
        Route::put('/categories/{category}', [ResourceAdmin::class, 'categoryUpdate'])->name('categories.update');
        Route::delete('/categories/{category}', [ResourceAdmin::class, 'categoryDestroy'])->name('categories.destroy');
    });
    Route::prefix('resources')->name('resources.')->whereNumber(['resource', 'file'])->group(function () {
        Route::get('/', [Resource::class, 'index'])->name('index');
        Route::get('/{resource}', [Resource::class, 'show'])->name('show');
        Route::get('/{resource}/files/{file}/view', [Resource::class, 'view'])->name('file.view');
        Route::get('/{resource}/files/{file}/download', [Resource::class, 'download'])->name('file.download');
        Route::get('/{resource}/files/{file}/link', [Resource::class, 'link'])->name('file.link');
    });
    // opinions (guardians & teachers share feedback)
    Route::middleware('role:guardian,teacher')->group(function () {
        Route::get('/opinion', [Site::class, 'opinionForm'])->name('opinion');
        Route::post('/opinion', [Site::class, 'opinionStore'])->name('opinion.store');
        Route::delete('/opinion/{opinion}', [Site::class, 'opinionDestroy'])->name('opinion.destroy');
    });

    // guardian / student
    Route::middleware('role:guardian,student')->group(function () {
        Route::get('/my/attendance', [FamilyController::class, 'attendance'])->name('my.attendance');
        Route::get('/my/results', [FamilyController::class, 'results'])->name('my.results');
        Route::get('/my/performance', [FamilyController::class, 'performance'])->name('my.performance');
        Route::get('/my/fees', [FamilyController::class, 'fees'])->name('my.fees');
        Route::get('/my/id-card', [IdCardController::class, 'mine'])->name('my.idcard');
        Route::get('/my/report-card/{exam}/{student}', [ExamController::class, 'reportCard'])->name('my.reportcard');
    });

    // staff: students (read), attendance
    Route::middleware('role:admin,accounts,teacher')->group(function () {
        Route::get('/students', [StudentController::class, 'index'])->name('students.index');
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::get('/attendance/report', [AttendanceController::class, 'report'])->name('attendance.report');
        Route::get('/id-cards', [IdCardController::class, 'index'])->name('idcards.index');
        Route::match(['get', 'post'], '/id-cards/print', [IdCardController::class, 'print'])->name('idcards.print');
    });

    // admin + teacher: academics
    Route::middleware('role:admin,teacher')->group(function () {
        Route::post('/students/{student}/remarks', [Comm::class, 'remarkStore'])->name('remarks.store');
        Route::delete('/remarks/{remark}', [Comm::class, 'remarkDelete'])->name('remarks.destroy');

        Route::get('/exams', [ExamController::class, 'index'])->name('exams.index');
        Route::get('/exams/create', [ExamController::class, 'create'])->name('exams.create');
        Route::post('/exams', [ExamController::class, 'store'])->name('exams.store');
        Route::get('/exams/{exam}', [ExamController::class, 'show'])->name('exams.show');
        Route::get('/exams/{exam}/edit', [ExamController::class, 'edit'])->name('exams.edit');
        Route::put('/exams/{exam}', [ExamController::class, 'update'])->name('exams.update');
        Route::post('/exams/{exam}/subjects', [ExamController::class, 'addSubject'])->name('exams.subjects.add');
        Route::delete('/exams/{exam}/subjects/{examSubject}', [ExamController::class, 'removeSubject'])->name('exams.subjects.remove');
        Route::get('/exams/{exam}/routine', [ExamController::class, 'routine'])->name('exams.routine');
        Route::get('/exams/{exam}/marks', [ExamController::class, 'marks'])->name('exams.marks');
        Route::post('/exams/{exam}/marks', [ExamController::class, 'saveMarks'])->name('exams.marks.save');
        Route::get('/exams/{exam}/results', [ExamController::class, 'results'])->name('exams.results');
        Route::get('/exams/{exam}/report', [ExamController::class, 'report'])->name('exams.report');
        Route::get('/exams/{exam}/report-cards', [ExamController::class, 'reportCards'])->name('exams.reportcards');
        Route::get('/exams/{exam}/report-card/{student}', [ExamController::class, 'reportCard'])->name('exams.reportcard');

        Route::get('/questions', [QuestionController::class, 'index'])->name('questions.index');
        Route::get('/questions/create', [QuestionController::class, 'create'])->name('questions.create');
        Route::post('/questions', [QuestionController::class, 'store'])->name('questions.store');
        Route::get('/questions/{question}/edit', [QuestionController::class, 'edit'])->name('questions.edit');
        Route::put('/questions/{question}', [QuestionController::class, 'update'])->name('questions.update');
        Route::delete('/questions/{question}', [QuestionController::class, 'destroy'])->name('questions.destroy');

        Route::get('/papers', [QuestionController::class, 'papers'])->name('papers.index');
        Route::get('/papers/generate', [QuestionController::class, 'generateForm'])->name('papers.generate');
        Route::post('/papers/generate', [QuestionController::class, 'generate'])->name('papers.store');
        Route::get('/papers/{paper}', [QuestionController::class, 'showPaper'])->name('papers.show');
        Route::delete('/papers/{paper}', [QuestionController::class, 'destroyPaper'])->name('papers.destroy');
    });

    // admin + accounts: money
    Route::middleware('role:admin,accounts')->group(function () {
        Route::get('/fees', [FinanceController::class, 'fees'])->name('fees.index');
        Route::get('/fees/create', [FinanceController::class, 'feeForm'])->name('fees.create');
        Route::post('/fees', [FinanceController::class, 'feeStore'])->name('fees.store');
        Route::get('/fees/{fee}', [FinanceController::class, 'feeShow'])->name('fees.show');
        Route::delete('/fees/{fee}', [FinanceController::class, 'feeDestroy'])->name('fees.destroy');
        Route::post('/fees/{fee}/pay', [FinanceController::class, 'pay'])->name('fees.pay');
        Route::get('/receipts/{payment}', [FinanceController::class, 'receipt'])->name('receipts.show');
        Route::get('/expenses', [FinanceController::class, 'expenses'])->name('expenses.index');
        Route::post('/expenses', [FinanceController::class, 'expenseStore'])->name('expenses.store');
        Route::delete('/expenses/{expense}', [FinanceController::class, 'expenseDestroy'])->name('expenses.destroy');
    });

    // admin only
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except('show');

        Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
        Route::post('/students', [StudentController::class, 'store'])->name('students.store');
        Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
        Route::put('/students/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::delete('/students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');

        Route::get('/classes', [AcademicController::class, 'index'])->name('classes.index');
        Route::post('/classes', [AcademicController::class, 'storeClass'])->name('classes.store');
        Route::get('/classes/{class}', [AcademicController::class, 'show'])->name('classes.show');
        Route::put('/classes/{class}', [AcademicController::class, 'updateClass'])->name('classes.update');
        Route::delete('/classes/{class}', [AcademicController::class, 'destroyClass'])->name('classes.destroy');
        Route::post('/classes/{class}/sections', [AcademicController::class, 'storeSection'])->name('sections.store');
        Route::put('/sections/{section}', [AcademicController::class, 'updateSection'])->name('sections.update');
        Route::delete('/sections/{section}', [AcademicController::class, 'destroySection'])->name('sections.destroy');
        Route::post('/classes/{class}/subjects', [AcademicController::class, 'storeSubject'])->name('subjects.store');
        Route::put('/subjects/{subject}', [AcademicController::class, 'updateSubject'])->name('subjects.update');
        Route::delete('/subjects/{subject}', [AcademicController::class, 'destroySubject'])->name('subjects.destroy');

        Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');
        Route::post('/promotions', [PromotionController::class, 'store'])->name('promotions.store');

        Route::delete('/exams/{exam}', [ExamController::class, 'destroy'])->name('exams.destroy');
        Route::post('/exams/{exam}/publish', [ExamController::class, 'publish'])->name('exams.publish');
        Route::post('/exams/{exam}/subjects/{examSubject}/publish', [ExamController::class, 'publishSubject'])->name('exams.subjects.publish');
        Route::get('/exams/{exam}/sms', [ExamSmsController::class, 'show'])->name('exams.sms');
        Route::post('/exams/{exam}/sms', [ExamSmsController::class, 'send'])->name('exams.sms.send');

    });

    // super admin only: branches and the public website
    Route::middleware('role:super')->group(function () {
        Route::resource('branches', BranchController::class)->except('show');
        Route::post('/branch/switch', [BranchController::class, 'switch'])->name('branches.switch');
        Route::resource('releases', AppReleaseController::class)->only(['index', 'store', 'destroy']);
        Route::get('/site/settings', [Site::class, 'settings'])->name('site.settings');
        Route::put('/site/settings', [Site::class, 'settingsUpdate'])->name('site.settings.update');
        Route::get('/site/hero', [Site::class, 'hero'])->name('site.hero');
        Route::put('/site/hero', [Site::class, 'heroUpdate'])->name('site.hero.update');
        Route::get('/site/campus', [Site::class, 'campus'])->name('site.campus');
        Route::put('/site/campus', [Site::class, 'campusUpdate'])->name('site.campus.update');
        Route::post('/site/facilities', [Site::class, 'facilityStore'])->name('site.facilities.store');
        Route::delete('/site/facilities/{facility}', [Site::class, 'facilityDestroy'])->name('site.facilities.destroy');
        Route::get('/site/gallery', [Site::class, 'gallery'])->name('site.gallery');
        Route::post('/site/gallery', [Site::class, 'galleryStore'])->name('site.gallery.store');
        Route::delete('/site/gallery/{item}', [Site::class, 'galleryDestroy'])->name('site.gallery.destroy');
        Route::get('/site/faqs', [Site::class, 'faqs'])->name('site.faqs');
        Route::post('/site/faqs', [Site::class, 'faqSave'])->name('site.faqs.store');
        Route::put('/site/faqs/{faq}', [Site::class, 'faqSave'])->name('site.faqs.update');
        Route::delete('/site/faqs/{faq}', [Site::class, 'faqDestroy'])->name('site.faqs.destroy');
        Route::get('/site/opinions', [Site::class, 'opinions'])->name('site.opinions');
        Route::post('/site/opinions/{opinion}/toggle', [Site::class, 'opinionToggle'])->name('site.opinions.toggle');
        Route::delete('/site/opinions/{opinion}', [Site::class, 'opinionDestroy'])->name('site.opinions.destroy');
        Route::get('/site/inquiries', [Site::class, 'inquiries'])->name('site.inquiries');
        Route::post('/site/inquiries/{inquiry}/toggle', [Site::class, 'inquiryToggle'])->name('site.inquiries.toggle');
        Route::delete('/site/inquiries/{inquiry}', [Site::class, 'inquiryDestroy'])->name('site.inquiries.destroy');
    });

    // student profile page (staff) — after /students/create so the wildcard does not shadow it
    Route::get('/students/{student}', [StudentController::class, 'show'])->name('students.show')
        ->middleware('role:admin,accounts,teacher');
});
