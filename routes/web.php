<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BannerController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CourseAssessmentController;
use App\Http\Controllers\CourseAssessmentQuestionController;
use App\Http\Controllers\CourseChapterController;
use App\Http\Controllers\CourseChapterDocumentController;
use App\Http\Controllers\CourseChapterVideoController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CurriculumController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnrollmentOrderController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamQuestionController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\InstructorController;
use App\Http\Controllers\MenuCountController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\VideoUploadController;
use App\Http\Controllers\LearningDashboardController;
use App\Http\Controllers\TestimonialController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VideoRatingController;
use App\Http\Controllers\OrderPaymentController;
use App\Http\Controllers\PaymentFeeController;
use App\Http\Controllers\SitePageController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ShippingLabelController;
use App\Http\Controllers\PaymentPageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SystemSettingController;
use Illuminate\Support\Facades\Route;

Route::prefix('pay')->name('payment.')->middleware('throttle:60,1')->group(function () {
    Route::get('return/{payment}', [PaymentPageController::class, 'returnFromGateway'])
        ->middleware('signed')
        ->name('return');
    Route::match(['get', 'post'], 'test-authorize/{payment}', [PaymentPageController::class, 'fakeAuthorize'])
        ->middleware('signed')
        ->name('fake-authorize');
    Route::get('{token}', [PaymentPageController::class, 'show'])->name('page');
    Route::post('{token}/thai-qr', [PaymentPageController::class, 'thaiQr'])->middleware('throttle:10,1,pay-page-qr')->name('thai-qr');
    Route::post('{token}/card', [PaymentPageController::class, 'card'])->middleware('throttle:10,1,pay-page-card')->name('card');
    Route::post('{token}/wallet', [PaymentPageController::class, 'wallet'])->middleware('throttle:10,1,pay-page-wallet')->name('wallet');
    Route::get('{token}/status', [PaymentPageController::class, 'status'])->name('status');
    Route::post('{token}/simulate', [PaymentPageController::class, 'simulate'])->name('simulate');
});

Route::get('receipts/{receipt}/download', [ReceiptController::class, 'signed'])
    ->middleware(['signed', 'throttle:60,1'])
    ->name('receipts.download');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware(['auth', 'backend'])->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('audit-logs.show');
    Route::get('video-ratings', [VideoRatingController::class, 'index'])->name('video-ratings.index');

    Route::resource('users', UserController::class)->except(['show']);
    Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
    Route::resource('students', StudentController::class);
    Route::post('students/{student}/login-password', [StudentController::class, 'loginPassword'])->middleware('throttle:30,1')->name('students.login-password');
    Route::post('students/{student}/login-password/reset', [StudentController::class, 'resetLoginPassword'])->middleware('throttle:10,1')->name('students.login-password.reset');
    Route::get('students/{student}/orders/create', [StudentController::class, 'createOrder'])->name('students.orders.create');
    Route::post('students/{student}/orders', [StudentController::class, 'storeOrder'])->name('students.orders.store');
    Route::get('students/{student}/orders/{order}/payment', [StudentController::class, 'payment'])->name('students.orders.payment');
    Route::post('students/{student}/orders/{order}/payment', [StudentController::class, 'pay'])->name('students.orders.pay');
    Route::resource('instructors', InstructorController::class)->except(['show']);
    Route::put('categories/reorder', [CategoryController::class, 'reorder'])->name('categories.reorder');
    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('subjects', SubjectController::class)->except(['show']);
    Route::put('courses/reorder', [CourseController::class, 'reorder'])->name('courses.reorder');
    Route::resource('courses', CourseController::class);
    Route::put('courses/{course}/featured', [CourseController::class, 'toggleFeatured'])->name('courses.featured');
    Route::put('courses/{course}/status', [CourseController::class, 'updateStatus'])->name('courses.status');
    Route::get('courses/{course}/deletion-summary', [CourseController::class, 'deletionSummary'])->name('courses.deletion-summary');
    Route::post('courses/{course}/delete-step', [CourseController::class, 'deleteStep'])->name('courses.delete-step');

    Route::resource('exams', ExamController::class)->parameters(['exams' => 'assessment']);
    Route::post('exams/{assessment}/questions', [ExamQuestionController::class, 'store'])->name('exams.questions.store');
    Route::put('exams/{assessment}/questions/{question}', [ExamQuestionController::class, 'update'])->name('exams.questions.update');
    Route::delete('exams/{assessment}/questions/{question}', [ExamQuestionController::class, 'destroy'])->name('exams.questions.destroy');

    Route::resource('books', BookController::class)->parameters(['books' => 'product']);
    Route::resource('curriculums', CurriculumController::class);
    Route::get('curriculums/{curriculum}/catalog', [CurriculumController::class, 'catalog'])->name('curriculums.catalog');
    Route::get('curriculums/{curriculum}/attached', [CurriculumController::class, 'attached'])->name('curriculums.attached');
    Route::post('curriculums/{curriculum}/videos', [CurriculumController::class, 'storeVideo'])->name('curriculums.videos.store');
    Route::delete('curriculums/{curriculum}/videos/{video}', [CurriculumController::class, 'destroyVideo'])->name('curriculums.videos.destroy');
    Route::post('curriculums/{curriculum}/items', [CurriculumController::class, 'attachItems'])->name('curriculums.items.store');
    Route::delete('curriculums/{curriculum}/items', [CurriculumController::class, 'detachItem'])->name('curriculums.items.destroy');
    Route::get('enrollments', [EnrollmentOrderController::class, 'index'])->name('enrollments.index');
    Route::get('enrollments/students', [EnrollmentOrderController::class, 'students'])->name('enrollments.students');
    Route::get('enrollments/{order}', [EnrollmentOrderController::class, 'show'])->name('enrollments.show');
    Route::get('enrollments/{order}/edit', [OrderController::class, 'edit'])->name('enrollments.edit');
    Route::get('orders/shipping-labels', [ShippingLabelController::class, 'bulk'])->name('orders.shipping-labels');
    Route::resource('orders', OrderController::class);
    Route::put('orders/{order}/customer', [OrderController::class, 'updateCustomer'])->name('orders.customer');
    Route::get('orders/{order}/shipping-label', [ShippingLabelController::class, 'show'])->name('orders.shipping-label');
    Route::put('orders/{order}/shipping-status', [OrderController::class, 'updateShippingStatus'])->name('orders.shipping-status');
    Route::put('orders/{order}/tracking', [OrderController::class, 'updateTracking'])->name('orders.tracking');
    Route::post('orders/{order}/payment-link', [OrderPaymentController::class, 'link'])->name('orders.payment-link');
    Route::get('orders/{order}/receipt', [ReceiptController::class, 'order'])->name('orders.receipt');
    Route::post('orders/{order}/payments/{payment}/refresh', [OrderPaymentController::class, 'refresh'])->name('orders.payments.refresh');
    Route::post('orders/{order}/payments/{payment}/simulate', [OrderPaymentController::class, 'simulate'])->name('orders.payments.simulate');
    Route::get('finance', [FinanceController::class, 'index'])->name('finance.index');
    Route::put('finance/payments/{payment}', [FinanceController::class, 'updatePayment'])->name('finance.payments.update');
    Route::get('settings/payment-fees', [PaymentFeeController::class, 'edit'])->name('payment-fees.edit');
    Route::put('settings/payment-fees', [PaymentFeeController::class, 'update'])->name('payment-fees.update');
    Route::get('settings/system', [SystemSettingController::class, 'edit'])->name('settings.system.edit');
    Route::put('settings/system', [SystemSettingController::class, 'update'])->name('settings.system.update');
    Route::permanentRedirect('promotions', '/coupons');
    Route::resource('coupons', CouponController::class);
    Route::post('banners/{banner}/move', [BannerController::class, 'move'])->name('banners.move');
    Route::resource('banners', BannerController::class);
    Route::post('articles/images', [ArticleController::class, 'uploadImage'])->name('articles.images.store');
    Route::resource('articles', ArticleController::class);
    Route::get('site-pages/{page}', [SitePageController::class, 'edit'])
        ->whereIn('page', array_keys(SitePageController::PAGES))
        ->name('site-pages.edit');
    Route::put('site-pages/{page}', [SitePageController::class, 'update'])
        ->whereIn('page', array_keys(SitePageController::PAGES))
        ->name('site-pages.update');
    Route::post('reviews/{testimonial}/move', [TestimonialController::class, 'move'])->name('reviews.move');
    Route::resource('reviews', TestimonialController::class)->parameters(['reviews' => 'testimonial']);

    Route::post('courses/{course}/chapters', [CourseChapterController::class, 'store'])->name('courses.chapters.store');
    Route::put('courses/{course}/chapters/reorder', [CourseChapterController::class, 'reorder'])->name('courses.chapters.reorder');
    Route::put('courses/{course}/chapters/{chapter}', [CourseChapterController::class, 'update'])->name('courses.chapters.update');
    Route::delete('courses/{course}/chapters/{chapter}', [CourseChapterController::class, 'destroy'])->name('courses.chapters.destroy');

    Route::post('video-uploads', [VideoUploadController::class, 'start'])->middleware('throttle:30,1,video-upload-start')->name('video-uploads.start');
    Route::post('video-uploads/{token}/sign', [VideoUploadController::class, 'sign'])->where('token', '[A-Za-z0-9]{40}')->name('video-uploads.sign');
    Route::post('video-uploads/{token}/complete', [VideoUploadController::class, 'complete'])->where('token', '[A-Za-z0-9]{40}')->name('video-uploads.complete');
    Route::delete('video-uploads/{token}', [VideoUploadController::class, 'abort'])->where('token', '[A-Za-z0-9]{40}')->name('video-uploads.abort');
    Route::post('courses/{course}/chapters/{chapter}/videos', [CourseChapterVideoController::class, 'store'])->name('courses.chapters.videos.store');
    Route::put('courses/{course}/chapters/{chapter}/videos/{video}', [CourseChapterVideoController::class, 'update'])->name('courses.chapters.videos.update');
    Route::delete('courses/{course}/chapters/{chapter}/videos/{video}', [CourseChapterVideoController::class, 'destroy'])->name('courses.chapters.videos.destroy');

    Route::post('courses/{course}/chapters/{chapter}/documents', [CourseChapterDocumentController::class, 'store'])->name('courses.chapters.documents.store');
    Route::delete('courses/{course}/chapters/{chapter}/documents/{document}', [CourseChapterDocumentController::class, 'destroy'])->name('courses.chapters.documents.destroy');

    Route::post('courses/{course}/assessments', [CourseAssessmentController::class, 'store'])->name('courses.assessments.store');
    Route::put('courses/{course}/assessments/{assessment}', [CourseAssessmentController::class, 'update'])->name('courses.assessments.update');
    Route::delete('courses/{course}/assessments/{assessment}', [CourseAssessmentController::class, 'destroy'])->name('courses.assessments.destroy');

    Route::post('courses/{course}/assessments/{assessment}/questions', [CourseAssessmentQuestionController::class, 'store'])->name('courses.assessments.questions.store');
    Route::put('courses/{course}/assessments/{assessment}/questions/{question}', [CourseAssessmentQuestionController::class, 'update'])->name('courses.assessments.questions.update');
    Route::delete('courses/{course}/assessments/{assessment}/questions/{question}', [CourseAssessmentQuestionController::class, 'destroy'])->name('courses.assessments.questions.destroy');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('dashboard/summary', [DashboardController::class, 'summary'])->name('dashboard.summary');
    Route::get('learning-dashboard', [LearningDashboardController::class, 'index'])->name('learning-dashboard');
    Route::get('learning-dashboard/online', [LearningDashboardController::class, 'online'])->name('learning-dashboard.online');
    Route::get('menu/teaching-counts', [MenuCountController::class, 'teaching'])->name('menu.teaching-counts');

    // calender pages
    Route::get('/calendar', function () {
        return view('pages.calender', ['title' => 'Calendar']);
    })->name('calendar');

    // profile pages
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // form pages
    Route::get('/form-elements', function () {
        return view('pages.form.form-elements', ['title' => 'Form Elements']);
    })->name('form-elements');

    // tables pages
    Route::get('/basic-tables', function () {
        return view('pages.tables.basic-tables', ['title' => 'Basic Tables']);
    })->name('basic-tables');

    // pages
    Route::get('/blank', function () {
        return view('pages.blank', ['title' => 'Blank']);
    })->name('blank');

    // error pages
    Route::get('/error-404', function () {
        return view('pages.errors.error-404', ['title' => 'Error 404']);
    })->name('error-404');

    // chart pages
    Route::get('/line-chart', function () {
        return view('pages.chart.line-chart', ['title' => 'Line Chart']);
    })->name('line-chart');

    Route::get('/bar-chart', function () {
        return view('pages.chart.bar-chart', ['title' => 'Bar Chart']);
    })->name('bar-chart');

    // ui elements pages
    Route::get('/alerts', function () {
        return view('pages.ui-elements.alerts', ['title' => 'Alerts']);
    })->name('alerts');

    Route::get('/avatars', function () {
        return view('pages.ui-elements.avatars', ['title' => 'Avatars']);
    })->name('avatars');

    Route::get('/badge', function () {
        return view('pages.ui-elements.badges', ['title' => 'Badges']);
    })->name('badges');

    Route::get('/buttons', function () {
        return view('pages.ui-elements.buttons', ['title' => 'Buttons']);
    })->name('buttons');

    Route::get('/image', function () {
        return view('pages.ui-elements.images', ['title' => 'Images']);
    })->name('images');

    Route::get('/videos', function () {
        return view('pages.ui-elements.videos', ['title' => 'Videos']);
    })->name('videos');
});
