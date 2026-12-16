<?php
use App\Http\Controllers\CourseApiController as Api;
use App\Http\Middleware\ApiSessionMiddleware;
use App\Http\Middleware\LoadDataThroughMcp;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->name('course.api.')->middleware([ApiSessionMiddleware::class,'throttle:60,1,course-api-',LoadDataThroughMcp::class])->group(function(){
    Route::get('lectures',[Api::class,'lectures'])->name('lectures');
    Route::get('lectures/{number}',[Api::class,'lecture'])->whereNumber('number')->name('lecture');
    Route::get('me',[Api::class,'me'])->name('me');
    Route::get('children',[Api::class,'children'])->name('children');
    Route::get('children/{id}/visits',[Api::class,'visits'])->whereNumber('id')->name('visits');
    Route::get('children/{id}/fees',[Api::class,'fees'])->whereNumber('id')->name('fees');
    Route::get('payments',[Api::class,'payments'])->name('payments');
    Route::get('applications',[Api::class,'applications'])->name('applications');
    Route::get('fees/{id}/explanation',[Api::class,'explanation'])->whereNumber('id')->middleware('throttle:8,1,fee-explanation-')->name('explain');
    Route::post('applications',[Api::class,'createApplication'])->name('applications.create');
    Route::delete('applications/{id}',[Api::class,'cancelApplication'])->whereNumber('id')->name('applications.delete');
    Route::put('children/{id}',[Api::class,'updateChild'])->whereNumber('id')->name('children.update');
});
