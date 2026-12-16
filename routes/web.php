<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Middleware\LoadDataThroughMcp;
use App\Http\Controllers\{
    AcademicYearController,EnglishAuthController,EnglishChildController,EnglishKindergartensController,
    EnglishEnrollmentRequestController,EnglishAttendanceController,EnglishVisitController,EnglishApiSessionController,
    EnglishVisitDeletionRequestController,EnglishPaymentController,EnglishUserController,EnglishFeeController
};

Route::get('/health',\App\Http\Controllers\HealthController::class)->withoutMiddleware([\Illuminate\Session\Middleware\StartSession::class,\Illuminate\View\Middleware\ShareErrorsFromSession::class,\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])->name('health');
Route::get('/',fn()=>redirect()->route(auth()->check()?'english.home':'english.login'))->name('home');
Route::post('/system1/stripe/webhook',[EnglishPaymentController::class,'callback'])->name('stripe.legacy-webhook');
Route::get('/login',fn()=>redirect()->route('english.login'))->name('login');
Route::prefix('english')->name('english.')->group(function () {
    Route::middleware('guest:english')->group(function() {
        Route::get('auth/google',[\App\Http\Controllers\EnglishGoogleController::class,'start'])->middleware('throttle:10,1')->name('google.start');
        Route::get('auth/google/callback',[\App\Http\Controllers\EnglishGoogleController::class,'callback'])->middleware('throttle:10,1')->name('google.callback');
        Route::get('login',[EnglishAuthController::class,'showLogin'])->name('login');
        Route::post('login',[EnglishAuthController::class,'login'])->middleware('throttle:10,1')->name('login.submit');
        Route::get('register',[EnglishAuthController::class,'showRegister'])->name('register');
        Route::post('register',[EnglishAuthController::class,'register'])->middleware('throttle:8,1')->name('register.submit');
        Route::get('forgot-password',[EnglishAuthController::class,'showForgotPassword'])->name('password.request');
        Route::post('forgot-password',[EnglishAuthController::class,'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
        Route::get('reset-password/{token}',[EnglishAuthController::class,'showResetForm'])->name('password.reset');
        Route::post('reset-password',[EnglishAuthController::class,'resetPassword'])->middleware('throttle:5,1')->name('password.update');
    });
    Route::view('terms','english.legal.terms')->name('terms');
    Route::view('privacy','english.legal.privacy')->name('privacy');
    Route::view('cookies','english.legal.cookies')->name('cookies');
    Route::post('cookies/accept',fn(Request $request)=>redirect()->back()->withCookie(cookie('cookies_accepted_english','1',60*24*365,'/',null,$request->isSecure(),true,false,'lax')))->name('cookies.accept');
    // This endpoint handles only cryptographically authenticated real gateway responses.
    Route::post('stripe/webhook',[EnglishPaymentController::class,'callback'])->middleware('throttle:60,1')->name('stripe.webhook');

    Route::middleware(['auth:english', LoadDataThroughMcp::class])->group(function() {
        Route::get('/',[EnglishChildController::class,'index'])->name('home');
        Route::post('logout',[EnglishAuthController::class,'logout'])->name('logout');
        Route::post('academic-year',[AcademicYearController::class,'update'])->name('academic-year.update');
        Route::get('settings',[EnglishUserController::class,'setting'])->name('settings.index');
        Route::put('settings',[EnglishUserController::class,'update'])->name('settings.update');
        Route::post('settings/mcp-session',[EnglishApiSessionController::class,'issue'])->name('mcp.issue');
        Route::delete('settings/mcp-session',[EnglishApiSessionController::class,'revoke'])->name('mcp.revoke');
        Route::middleware('role:user,teacher')->group(function () {
            Route::get('mcp', [EnglishApiSessionController::class, 'demonstration'])->name('mcp.demo');
            Route::post('mcp/demo-session', [EnglishApiSessionController::class, 'issueDemo'])
                ->middleware('throttle:10,1')->name('mcp.demo.issue');
            Route::delete('mcp/demo-session', [EnglishApiSessionController::class, 'revokeDemo'])->name('mcp.demo.revoke');
        });
        Route::get('children/{childId}/visits',[EnglishVisitController::class,'index'])->name('visits.index');
        Route::get('children/{childId}/fees',[EnglishFeeController::class,'index'])->name('fees.index');
        Route::get('payments',[EnglishPaymentController::class,'index'])->name('payments.index');
        Route::get('payments/search',[EnglishPaymentController::class,'index'])->name('payments.search');
        Route::get('payments/{paymentId}/receipt',[EnglishPaymentController::class,'receipt'])->whereNumber('paymentId')->name('payments.receipt');

        Route::middleware('role:user')->group(function() {
            Route::get('children/create',[EnglishChildController::class,'create'])->name('children.create');
            Route::post('children',[EnglishChildController::class,'store'])->name('children.store');
            Route::delete('applications/{id}',[EnglishChildController::class,'cancel'])->name('applications.cancel');
            Route::post('fees/{feeId}/explain',[EnglishFeeController::class,'explain'])->middleware('throttle:8,1')->name('fees.explain');
            Route::get('children/{childId}/pay',[EnglishPaymentController::class,'checkout'])->name('payments.checkout');
            Route::post('children/{childId}/pay',[EnglishPaymentController::class,'start'])->middleware('throttle:10,1')->name('payments.start');
            Route::get('payments/orders/{orderId}',[EnglishPaymentController::class,'result'])->name('payments.result');
            Route::post('payments/orders/{orderId}/demo',[EnglishPaymentController::class,'demoResult'])->name('payments.demoResult');
        });

        Route::middleware('role:admin,user')->group(function() {
            Route::get('children/{id}/edit',[EnglishChildController::class,'edit'])->name('children.edit');
            Route::put('children/{id}',[EnglishChildController::class,'update'])->name('children.update');
        });

        Route::middleware('role:admin,teacher')->group(function() {
            Route::get('search-children',[EnglishChildController::class,'index'])->name('children.search');
            Route::get('children/reference-pdf',[EnglishChildController::class,'exportPdf'])->name('children.reference');
            Route::get('visits-report',[EnglishVisitController::class,'report'])->name('visits.report');
            Route::get('visits-report/pdf',[EnglishVisitController::class,'exportReportPdf'])->name('visits.report.pdf');
            Route::get('payments-report',[EnglishPaymentController::class,'report'])->name('payments.report');
            Route::get('payments-report/pdf',[EnglishPaymentController::class,'exportReportPdf'])->name('payments.report.pdf');
            Route::get('children/{childId}/visits/create',[EnglishVisitController::class,'create'])->name('visits.create');
            Route::post('children/{childId}/visits',[EnglishVisitController::class,'store'])->name('visits.store');
            Route::get('children/{childId}/visits/{visitId}/edit',[EnglishVisitController::class,'edit'])->name('visits.edit');
            Route::put('children/{childId}/visits/{visitId}',[EnglishVisitController::class,'update'])->name('visits.update');
        });

        Route::middleware('role:teacher')->group(function() {
            Route::get('attendance',[EnglishAttendanceController::class,'index'])->name('attendance.index');
            Route::post('attendance',[EnglishAttendanceController::class,'store'])->name('attendance.store');
            Route::get('children/{childId}/visits/{visitId}/delete-request',[EnglishVisitDeletionRequestController::class,'create'])->name('visits.delete_request.create');
            Route::post('children/{childId}/visits/{visitId}/delete-request',[EnglishVisitDeletionRequestController::class,'store'])->name('visits.delete_request.store');
        });
        Route::middleware('role:admin')->group(function() {
            Route::resource('kindergartens',EnglishKindergartensController::class)->except(['show']);
            Route::get('enrollment-requests',[EnglishEnrollmentRequestController::class,'index'])->name('enrollment_requests.index');
            Route::put('enrollment-requests/{id}/approve',[EnglishEnrollmentRequestController::class,'approve'])->name('enrollment_requests.approve');
            Route::put('enrollment-requests/{id}/reject',[EnglishEnrollmentRequestController::class,'reject'])->name('enrollment_requests.reject');
            Route::get('visit-deletion-requests',[EnglishVisitDeletionRequestController::class,'index'])->name('visit_deletion_requests.index');
            Route::put('visit-deletion-requests/{id}/approve',[EnglishVisitDeletionRequestController::class,'approve'])->name('visit_deletion_requests.approve');
            Route::put('visit-deletion-requests/{id}/reject',[EnglishVisitDeletionRequestController::class,'reject'])->name('visit_deletion_requests.reject');
            Route::post('children/calcMoneyForAll',[EnglishChildController::class,'calcMoneyForAll'])->name('children.calcMoneyForAll');
            Route::post('children/{childId}/calcMoneyForChild',[EnglishChildController::class,'calcMoneyForChild'])->name('children.calcMoneyForChild');
            Route::get('children/{childId}/discount',[EnglishChildController::class,'discount'])->name('children.discount');
            Route::put('children/{childId}/discount',[EnglishChildController::class,'updateDiscount'])->name('children.updateDiscount');
            Route::put('children/{childId}/sign-out',[EnglishChildController::class,'signOut'])->name('children.signOut');
            Route::put('children/{childId}/sign-up',[EnglishChildController::class,'signUp'])->name('children.signUp');
            Route::delete('children/{childId}',[EnglishChildController::class,'destroy'])->name('children.destroy');
            Route::delete('children/{childId}/visits/{visitId}',[EnglishVisitController::class,'destroy'])->name('visits.destroy');
            Route::post('children/{childId}/manual-payment/{method}',[EnglishPaymentController::class,'manualPayment'])->whereIn('method',['pos','cash'])->name('payments.manual');
            Route::get('payments/kindergarten-history',[EnglishPaymentController::class,'kindergartenHistory'])->name('payments.kindergartenHistory');
            Route::get('payments/pending',[EnglishPaymentController::class,'pending'])->name('payments.pending');
            Route::post('payments/orders/{orderId}/check',[EnglishPaymentController::class,'check'])->middleware('throttle:10,1')->name('payments.check');
            Route::get('users',[EnglishUserController::class,'index'])->name('users.index');
            Route::get('search-users',[EnglishUserController::class,'index'])->name('users.search');
            Route::get('users/create',[EnglishUserController::class,'create'])->name('users.create');
            Route::post('users',[EnglishUserController::class,'store'])->name('users.store');
            Route::get('users/{userId}/role',[EnglishUserController::class,'role'])->name('users.role');
            Route::put('users/{userId}/role',[EnglishUserController::class,'roleUpdate'])->name('users.roleUpdate');
            Route::delete('users/{userId}',[EnglishUserController::class,'destroy'])->name('users.destroy');
        });
    });
});

require __DIR__ . "/course_api.php";
