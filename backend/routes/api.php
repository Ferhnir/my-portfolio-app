<?php

use App\Http\Controllers\CaseStudy\AssetController;
use App\Http\Controllers\CaseStudy\CaseStudyBlockController;
use App\Http\Controllers\CaseStudy\CaseStudyController;
use App\Http\Controllers\CaseStudy\CaseStudyPointController;
use App\Http\Controllers\CaseStudy\CaseStudySectionController;
use App\Http\Controllers\CompletedTask\AddressController;
use App\Http\Controllers\CompletedTask\CompletedTaskController;
use App\Http\Controllers\CompletedTask\CustomerController;
use App\Http\Controllers\CompletedTask\CustomerPortalController;
use App\Http\Controllers\CompletedTask\PaymentController;
use App\Http\Controllers\Contact\ContactMessageController;
use App\Http\Controllers\CountryController;
use App\Http\Controllers\CurrencyButtonController;
use App\Http\Controllers\Education\CertificateController;
use App\Http\Controllers\Education\CourseController;
use App\Http\Controllers\Education\EducationHistoryController;
use App\Http\Controllers\EmploymentController;
use App\Http\Controllers\TechStack\TechnologyController;
use App\Http\Controllers\TechStack\TechStackCategoryController;
use App\Http\Controllers\TechStack\TechStackController;
use App\Http\Controllers\TechStack\TechStackGroupCategoryController;
use App\Http\Controllers\TechStack\TechStackGroupController;
use App\Http\Controllers\TechStack\TechStackPlacementController;
use App\Http\Middleware\UseSanctumGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

require 'ApiAuth.php';

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return $request->user();
})->name('user');

Route::get('tech-stack', [TechStackController::class, 'index'])->name('tech-stack.index');

Route::get('employments', [EmploymentController::class, 'index'])->name('employments.index');
Route::get('education-histories', [EducationHistoryController::class, 'index'])->name('education-histories.index');
Route::get('courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('certificates', [CertificateController::class, 'index'])->name('certificates.index');

Route::get('contact-messages/form', [ContactMessageController::class, 'form'])->name('contact-messages.form');
Route::post('contact-messages', [ContactMessageController::class, 'store'])
    ->middleware('throttle:contact-messages')
    ->name('contact-messages.store');

Route::post('customer-access/request', [CustomerPortalController::class, 'requestLink'])
    ->middleware('throttle:customer-access-request')
    ->name('customer-access.request');

Route::post('customer-access/redeem', [CustomerPortalController::class, 'redeem'])
    ->middleware('throttle:customer-access-redeem')
    ->name('customer-access.redeem');

Route::middleware(['auth:sanctum', 'customer.portal', 'customer.refresh', 'throttle:customer-portal'])
    ->prefix('customer')
    ->group(function () {
        Route::get('portal', [CustomerPortalController::class, 'show'])->name('customer.portal.show');
        Route::post('logout', [CustomerPortalController::class, 'logout'])->name('customer.portal.logout');
    });

Route::get('customer-access/{token}', [CustomerController::class, 'access'])
    ->where('token', '[A-Za-z0-9]{40}')
    ->middleware('throttle:60,1')
    ->name('customer-access.show');

Route::middleware(UseSanctumGuard::class)->scopeBindings()->group(function () {
    Route::get('case-studies', [CaseStudyController::class, 'index'])->name('case-studies.index');
    Route::get('case-studies/{caseStudy}', [CaseStudyController::class, 'show'])->name('case-studies.show');
    Route::get('case-studies/{caseStudy}/sections', [CaseStudySectionController::class, 'index'])->name('case-studies.sections.index');
    Route::get('case-studies/{caseStudy}/sections/{section}', [CaseStudySectionController::class, 'show'])->name('case-studies.sections.show');
    Route::get('case-studies/{caseStudy}/sections/{section}/blocks', [CaseStudyBlockController::class, 'index'])->name('case-studies.sections.blocks.index');
    Route::get('case-studies/{caseStudy}/sections/{section}/blocks/{block}', [CaseStudyBlockController::class, 'show'])->name('case-studies.sections.blocks.show');
    Route::get('case-studies/{caseStudy}/sections/{section}/blocks/{block}/points', [CaseStudyPointController::class, 'index'])->name('case-studies.sections.blocks.points.index');
    Route::get('case-studies/{caseStudy}/sections/{section}/blocks/{block}/points/{point}', [CaseStudyPointController::class, 'show'])->name('case-studies.sections.blocks.points.show');
    Route::get('case-studies/{caseStudy}/assets', [AssetController::class, 'index'])->name('case-studies.assets.index');
    Route::get('case-studies/{caseStudy}/sections/{section}/assets', [AssetController::class, 'sectionIndex'])->name('case-studies.sections.assets.index');
});

Route::middleware(['auth:sanctum'])->group(function () {
    /* ========================================= */
    /* TECH STACK - GROUP */
    /* ========================================= */
    Route::apiResource('tech-stack-groups', TechStackGroupController::class)
        ->parameters(['tech-stack-groups' => 'techStackGroup']);

    /* ========================================= */
    /* TECH STACK - CATEGORY */
    /* ========================================= */
    Route::apiResource('tech-stack-categories', TechStackCategoryController::class)
        ->parameters(['tech-stack-categories' => 'techStackCategory']);

    /* ========================================= */
    /* TECH STACK - GROUP CATEGORY */
    /* ========================================= */
    Route::controller(TechStackGroupCategoryController::class)->group(function () {

        Route::post('tech-stack-groups/{techStackGroup}/tech-stack-categories/{techStackCategory}', 'store')
            ->name('tech-stack-group-category.store');

        Route::patch('tech-stack-group-category/{techStackGroupCategory}', 'update')
            ->name('tech-stack-group-category.update');

        Route::delete('tech-stack-group-category/{techStackGroupCategory}', 'destroy')
            ->name('tech-stack-group-category.destroy');

    });

    //    Route::apiResource('tech-stack-groups.tech-stack-categories', TechStackGroupCategoryController::class)
    //        ->only(['store', 'update', 'destroy'])
    //        ->parameters([
    //            'tech-stack-groups' => 'techStackGroup',
    //            'tech-stack-categories' => 'techStackCategory',
    //        ]);

    /* ========================================= */
    /* TECH STACK - TECHNOLOGIES */
    /* ========================================= */
    Route::apiResource('technologies', TechnologyController::class);

    /* ========================================= */
    /* TECH STACK - PLACEMENTS */
    /* ========================================= */
    Route::apiResource('tech-stack-placements', TechStackPlacementController::class)
        ->only(['store', 'update', 'destroy'])
        ->parameters(['tech-stack-placements' => 'techStackPlacement']);

    /* ========================================= */
    /* EMPLOYMENT */
    /* ========================================= */
    Route::apiResource('employments', EmploymentController::class)
        ->except(['index'])
        ->parameters(['employments' => 'employment']);

    /* ========================================= */
    /* EDUCATION HISTORY */
    /* ========================================= */
    Route::apiResource('education-histories', EducationHistoryController::class)
        ->except(['index'])
        ->parameters(['education-histories' => 'educationHistory']);

    /* ========================================= */
    /* COURSES */
    /* ========================================= */
    Route::apiResource('courses', CourseController::class)
        ->except(['index'])
        ->parameters(['courses' => 'course']);

    /* ========================================= */
    /* CERTIFICATES */
    /* ========================================= */
    Route::apiResource('certificates', CertificateController::class)
        ->except(['index'])
        ->parameters(['certificates' => 'certificate']);

    /* ========================================= */
    /* CONTACT */
    /* ========================================= */
    Route::get('contact-messages', [ContactMessageController::class, 'index'])->name('contact-messages.index');
    Route::get('contact-messages/{contactMessage}', [ContactMessageController::class, 'show'])->name('contact-messages.show');

    /* ========================================= */
    /* SETTINGS */
    /* ========================================= */
    Route::get('settings/currency-buttons', [CurrencyButtonController::class, 'show'])->name('settings.currency-buttons.show');
    Route::put('settings/currency-buttons', [CurrencyButtonController::class, 'update'])->name('settings.currency-buttons.update');

    /* ========================================= */
    /* LOOKUPS */
    /* ========================================= */
    Route::get('countries', [CountryController::class, 'index'])->name('countries.index');

    /* ========================================= */
    /* COMPLETED TASKS */
    /* ========================================= */
    Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::patch('customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    Route::post('customers/{customer}/access-token', [CustomerController::class, 'rotate'])->name('customers.access.rotate');
    Route::post('customers/{customer}/access-link', [CustomerController::class, 'send'])->name('customers.access.send');
    Route::post('customers/{customer}/payments', [PaymentController::class, 'store'])->name('customers.payments.store');

    Route::apiResource('customers.addresses', AddressController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->scoped()
        ->parameters([
            'customers' => 'customer',
            'addresses' => 'address',
        ]);

    Route::apiResource('customers.completed-tasks', CompletedTaskController::class)
        ->only(['store', 'update', 'destroy'])
        ->scoped()
        ->parameters([
            'customers' => 'customer',
            'completed-tasks' => 'completedTask',
        ]);

    /* ========================================= */
    /* CASE STUDIES */
    /* ========================================= */
    Route::apiResource('case-studies', CaseStudyController::class)
        ->except(['index', 'show'])
        ->parameters(['case-studies' => 'caseStudy']);

    Route::apiResource('case-studies.sections', CaseStudySectionController::class)
        ->except(['index', 'show'])
        ->scoped()
        ->parameters([
            'case-studies' => 'caseStudy',
            'sections' => 'section',
        ]);

    Route::apiResource('case-studies.sections.blocks', CaseStudyBlockController::class)
        ->except(['index', 'show'])
        ->scoped()
        ->parameters([
            'case-studies' => 'caseStudy',
            'sections' => 'section',
            'blocks' => 'block',
        ]);

    Route::apiResource('case-studies.sections.blocks.points', CaseStudyPointController::class)
        ->except(['index', 'show'])
        ->scoped()
        ->parameters([
            'case-studies' => 'caseStudy',
            'sections' => 'section',
            'blocks' => 'block',
            'points' => 'point',
        ]);

    /* ========================================= */
    /* ASSETS */
    /* ========================================= */
    Route::scopeBindings()->group(function () {
        Route::post('case-studies/{caseStudy}/assets', [AssetController::class, 'store'])
            ->name('case-studies.assets.store');
        Route::patch('case-studies/{caseStudy}/assets/{asset}', [AssetController::class, 'update'])
            ->name('case-studies.assets.update');
        Route::delete('case-studies/{caseStudy}/assets/{asset}', [AssetController::class, 'destroy'])
            ->name('case-studies.assets.destroy');

        Route::post('case-studies/{caseStudy}/sections/{section}/assets', [AssetController::class, 'sectionStore'])
            ->name('case-studies.sections.assets.store');
        Route::patch('case-studies/{caseStudy}/sections/{section}/assets/{asset}', [AssetController::class, 'sectionUpdate'])
            ->name('case-studies.sections.assets.update');
        Route::delete('case-studies/{caseStudy}/sections/{section}/assets/{asset}', [AssetController::class, 'sectionDestroy'])
            ->name('case-studies.sections.assets.destroy');
    });
});
