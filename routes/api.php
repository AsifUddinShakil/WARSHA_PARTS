<?php

use App\Http\Controllers\Admin\AccessOverrideAdminApiController;
use App\Http\Controllers\Admin\CountryAdminApiController;
use App\Http\Controllers\Admin\LogAdminApiController;
use App\Http\Controllers\Admin\OrgAccountAdminApiController;
use App\Http\Controllers\Admin\OrgActivityAdminApiController;
use App\Http\Controllers\Admin\OrganizationAdminApiController;
use App\Http\Controllers\Admin\OrgSubscriptionAdminApiController;
use App\Http\Controllers\Admin\RoleAdminApiController;
use App\Http\Controllers\Admin\ServiceAdminApiController;
use App\Http\Controllers\Admin\SubscriptionAdminApiController;
use App\Http\Controllers\Api\Blog\BlogController;
use App\Http\Controllers\Api\Car\CarMakeController;
use App\Http\Controllers\Api\Car\CarMarketPriceController;
use App\Http\Controllers\Api\Car\CarModelController;
use App\Http\Controllers\Api\Car\CarVariantController;
use App\Http\Controllers\Api\Cms\CmsController;
use App\Http\Controllers\Api\Monitoring\MonitoringController;
use App\Http\Controllers\Api\PartAlternativeController;
use App\Http\Controllers\Api\PartCardController;
use App\Http\Controllers\Api\PartController;
use App\Http\Controllers\Api\PartFitmentController;
use App\Http\Controllers\Api\PartLogController;
use App\Http\Controllers\Api\PartPhotoController;
use App\Http\Controllers\Api\PartPriceController;
use App\Http\Controllers\Api\Qa\QaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
Route::apiResource('users', UserController::class);

Route::get('part-cards/{partCard}/parts', [PartCardController::class, 'parts'])->name('part-cards.parts');
Route::apiResource('part-cards', PartCardController::class)->parameters(['part-cards' => 'partCard']);

Route::get('parts/{part}/prices', [PartPriceController::class, 'index'])->name('parts.prices.index');
Route::post('parts/{part}/prices', [PartPriceController::class, 'store'])->name('parts.prices.store');
Route::put('parts/{part}/prices/{price}', [PartPriceController::class, 'update'])->name('parts.prices.update');
Route::delete('parts/{part}/prices/{price}', [PartPriceController::class, 'destroy'])->name('parts.prices.destroy');

Route::get('parts/{part}/photos', [PartPhotoController::class, 'index'])->name('parts.photos.index');
Route::post('parts/{part}/photos', [PartPhotoController::class, 'store'])->name('parts.photos.store');
Route::get('parts/{part}/photos/{photo}', [PartPhotoController::class, 'show'])->name('parts.photos.show');
Route::patch('parts/{part}/photos/{photo}/approve', [PartPhotoController::class, 'approve'])->name('parts.photos.approve');
Route::delete('parts/{part}/photos/{photo}', [PartPhotoController::class, 'destroy'])->name('parts.photos.destroy');

Route::get('parts/{part}/alternatives', [PartAlternativeController::class, 'index'])->name('parts.alternatives.index');
Route::post('parts/{part}/alternatives', [PartAlternativeController::class, 'store'])->name('parts.alternatives.store');
Route::delete('parts/{part}/alternatives/{alternative}', [PartAlternativeController::class, 'destroy'])->name('parts.alternatives.destroy');

Route::get('parts/{part}/logs', [PartLogController::class, 'index'])->name('parts.logs.index');

Route::get('parts/{part}/fitments', [PartFitmentController::class, 'index'])->name('parts.fitments.index');
Route::post('parts/{part}/fitments', [PartFitmentController::class, 'store'])->name('parts.fitments.store');
Route::delete('parts/{part}/fitments/{fitment}', [PartFitmentController::class, 'destroy'])->name('parts.fitments.destroy');

Route::apiResource('parts', PartController::class)->parameters(['parts' => 'part']);

// Cars (catalog + valuation + fitment support)
Route::get('car-makes', [CarMakeController::class, 'index'])->name('car-makes.index');
Route::post('car-makes', [CarMakeController::class, 'store'])->name('car-makes.store');
Route::get('car-makes/{carMake}', [CarMakeController::class, 'show'])->name('car-makes.show');
Route::put('car-makes/{carMake}', [CarMakeController::class, 'update'])->name('car-makes.update');
Route::delete('car-makes/{carMake}', [CarMakeController::class, 'destroy'])->name('car-makes.destroy');
Route::post('car-makes/{carMake}/alternative-names', [CarMakeController::class, 'storeAlternativeName'])->name('car-makes.alternative-names.store');
Route::delete('car-makes/{carMake}/alternative-names/{alternativeName}', [CarMakeController::class, 'destroyAlternativeName'])->name('car-makes.alternative-names.destroy');
Route::put('car-makes/{carMake}/valuation', [CarMakeController::class, 'updateValuation'])->name('car-makes.valuation.update');

Route::get('car-models', [CarModelController::class, 'index'])->name('car-models.index');
Route::post('car-models', [CarModelController::class, 'store'])->name('car-models.store');
Route::get('car-models/{carModel}', [CarModelController::class, 'show'])->name('car-models.show');
Route::put('car-models/{carModel}', [CarModelController::class, 'update'])->name('car-models.update');
Route::delete('car-models/{carModel}', [CarModelController::class, 'destroy'])->name('car-models.destroy');
Route::post('car-models/{carModel}/alternative-names', [CarModelController::class, 'storeAlternativeName'])->name('car-models.alternative-names.store');
Route::delete('car-models/{carModel}/alternative-names/{alternativeName}', [CarModelController::class, 'destroyAlternativeName'])->name('car-models.alternative-names.destroy');

Route::get('car-variants', [CarVariantController::class, 'index'])->name('car-variants.index');
Route::post('car-variants', [CarVariantController::class, 'store'])->name('car-variants.store');
Route::get('car-variants/{carVariant}', [CarVariantController::class, 'show'])->name('car-variants.show');
Route::put('car-variants/{carVariant}', [CarVariantController::class, 'update'])->name('car-variants.update');
Route::delete('car-variants/{carVariant}', [CarVariantController::class, 'destroy'])->name('car-variants.destroy');

Route::get('car-variants/{carVariant}/market-prices', [CarMarketPriceController::class, 'index'])->name('car-variants.market-prices.index');
Route::post('car-variants/{carVariant}/market-prices', [CarMarketPriceController::class, 'store'])->name('car-variants.market-prices.store');
Route::post('car-prices/quote', [CarMarketPriceController::class, 'quote'])->name('car-prices.quote');

// Content & QA (same access pipeline, auth headers, and response envelope).
Route::get('blog', [BlogController::class, 'index'])->name('blog.index');
Route::post('blog', [BlogController::class, 'store'])->name('blog.store');
Route::get('blog/{blog}/logs', [BlogController::class, 'logs'])->name('blog.logs.index');
Route::get('blog/{blog}', [BlogController::class, 'show'])->name('blog.show');
Route::put('blog/{blog}', [BlogController::class, 'update'])->name('blog.update');
Route::delete('blog/{blog}', [BlogController::class, 'destroy'])->name('blog.destroy');

Route::get('cms/tree', [CmsController::class, 'tree'])->name('cms.tree');
Route::get('cms/audit-logs', [CmsController::class, 'auditLogs'])->name('cms.audit-logs.index');
Route::post('cms/pages/{page}/reorder-sections', [CmsController::class, 'reorderSections'])->name('cms.pages.reorder-sections');
Route::post('cms/templates/{template}/data', [CmsController::class, 'storeData'])->name('cms.templates.data.store');
Route::get('cms/{level}', [CmsController::class, 'index'])->whereIn('level', ['products', 'pages', 'sections', 'templates'])->name('cms.nodes.index');
Route::post('cms/{level}', [CmsController::class, 'store'])->whereIn('level', ['products', 'pages', 'sections', 'templates'])->name('cms.nodes.store');
Route::get('cms/{level}/{node}', [CmsController::class, 'show'])->name('cms.nodes.show');
Route::put('cms/{level}/{node}', [CmsController::class, 'update'])->name('cms.nodes.update');
Route::delete('cms/{level}/{node}', [CmsController::class, 'destroy'])->name('cms.nodes.destroy');

Route::get('qa/dashboard', [QaController::class, 'dashboard'])->name('qa.dashboard');
Route::get('qa/logs', [QaController::class, 'logs'])->name('qa.logs.index');
Route::get('qa/cases', [QaController::class, 'index'])->name('qa.cases.index');
Route::post('qa/cases', [QaController::class, 'store'])->name('qa.cases.store');
Route::post('qa/cases/{case}/runs', [QaController::class, 'storeRun'])->name('qa.cases.runs.store');
Route::post('qa/cases/{case}/tickets', [QaController::class, 'storeTicket'])->name('qa.cases.tickets.store');
Route::post('qa/cases/{case}/resolve-number', [QaController::class, 'resolveNumber'])->name('qa.cases.resolve-number');
Route::get('qa/cases/{case}', [QaController::class, 'show'])->name('qa.cases.show');
Route::put('qa/cases/{case}', [QaController::class, 'update'])->name('qa.cases.update');
Route::delete('qa/cases/{case}', [QaController::class, 'destroy'])->name('qa.cases.destroy');

Route::get('monitoring/overview', [MonitoringController::class, 'overview'])->name('monitoring.overview');
Route::get('monitoring/checks', [MonitoringController::class, 'checks'])->name('monitoring.checks.index');
Route::get('monitoring/checks/{code}/sample', [MonitoringController::class, 'sample'])->name('monitoring.checks.sample');
Route::post('monitoring/checks/{code}/run', [MonitoringController::class, 'run'])->name('monitoring.checks.run');
Route::get('monitoring/risks-issues', [MonitoringController::class, 'risksIssues'])->name('monitoring.risks-issues');
Route::get('monitoring/counters', [MonitoringController::class, 'counters'])->name('monitoring.counters.index');
Route::post('monitoring/alerts', [MonitoringController::class, 'storeAlert'])->name('monitoring.alerts.store');
Route::post('monitoring/alerts/{alert}/resolve', [MonitoringController::class, 'resolveAlert'])->name('monitoring.alerts.resolve');

/*
|--------------------------------------------------------------------------
| Admin JSON API (HTTP Basic auth)
|--------------------------------------------------------------------------
| These routes are under /api/admin. The temporary API-key middleware and the
| access pipeline intentionally skip /api/admin; Basic auth protects them.
*/
Route::middleware('admin.basic')->prefix('admin')->group(function () {
    // Country policies
    Route::get('countries', [CountryAdminApiController::class, 'index']);
    Route::get('countries/{code}', [CountryAdminApiController::class, 'show']);
    Route::patch('countries/{code}', [CountryAdminApiController::class, 'update']);
    Route::patch('countries/{code}/toggle', [CountryAdminApiController::class, 'toggle']);

    // Access overrides
    Route::get('access-overrides', [AccessOverrideAdminApiController::class, 'index']);
    Route::post('access-overrides', [AccessOverrideAdminApiController::class, 'store']);
    Route::get('access-overrides/{id}', [AccessOverrideAdminApiController::class, 'show']);
    Route::match(['put', 'patch'], 'access-overrides/{id}', [AccessOverrideAdminApiController::class, 'update']);
    Route::delete('access-overrides/{id}', [AccessOverrideAdminApiController::class, 'destroy']);

    // Services
    Route::get('services', [ServiceAdminApiController::class, 'index']);
    Route::post('services', [ServiceAdminApiController::class, 'store']);
    Route::get('services/{serviceKey}', [ServiceAdminApiController::class, 'show']);
    Route::patch('services/{serviceKey}', [ServiceAdminApiController::class, 'update']);
    Route::delete('services/{serviceKey}', [ServiceAdminApiController::class, 'destroy']);

    // Parent -> child service dependencies
    Route::get('service-dependencies', [ServiceAdminApiController::class, 'dependencies']);
    Route::post('service-dependencies', [ServiceAdminApiController::class, 'storeDependency']);
    Route::patch('service-dependencies/{id}', [ServiceAdminApiController::class, 'updateDependency']);
    Route::delete('service-dependencies/{id}', [ServiceAdminApiController::class, 'destroyDependency']);

    // Platform (internal user) subscriptions
    Route::get('subscriptions', [SubscriptionAdminApiController::class, 'index']);
    Route::post('subscriptions', [SubscriptionAdminApiController::class, 'store']);
    Route::get('subscriptions/{id}', [SubscriptionAdminApiController::class, 'show']);
    Route::match(['put', 'patch'], 'subscriptions/{id}', [SubscriptionAdminApiController::class, 'update']);
    Route::delete('subscriptions/{id}', [SubscriptionAdminApiController::class, 'destroy']);

    // Roles and account role assignments
    Route::get('roles', [RoleAdminApiController::class, 'index']);
    Route::patch('roles/{id}', [RoleAdminApiController::class, 'update']);
    Route::get('account-roles', [RoleAdminApiController::class, 'accountRoles']);
    Route::post('account-roles', [RoleAdminApiController::class, 'storeAccountRole']);
    Route::patch('account-roles/{id}', [RoleAdminApiController::class, 'updateAccountRole']);
    Route::delete('account-roles/{id}', [RoleAdminApiController::class, 'destroyAccountRole']);

    // Request logs
    Route::get('logs', [LogAdminApiController::class, 'index']);
    Route::get('logs/{id}', [LogAdminApiController::class, 'show']);

    // Organizations
    Route::get('organizations', [OrganizationAdminApiController::class, 'index']);
    Route::post('organizations', [OrganizationAdminApiController::class, 'store']);
    Route::get('organizations/{org}', [OrganizationAdminApiController::class, 'show']);
    Route::patch('organizations/{org}', [OrganizationAdminApiController::class, 'update']);
    Route::delete('organizations/{org}', [OrganizationAdminApiController::class, 'destroy']);
    Route::patch('organizations/{org}/toggle-active', [OrganizationAdminApiController::class, 'toggleActive']);

    // Organization accounts (partner members)
    Route::get('organizations/{org}/accounts', [OrgAccountAdminApiController::class, 'index']);
    Route::post('organizations/{org}/accounts', [OrgAccountAdminApiController::class, 'store']);
    Route::patch('organizations/{org}/accounts/{account}', [OrgAccountAdminApiController::class, 'update']);
    Route::delete('organizations/{org}/accounts/{account}', [OrgAccountAdminApiController::class, 'destroy']);

    // Organization subscriptions and quotas
    Route::get('org-subscriptions', [OrgSubscriptionAdminApiController::class, 'index']);
    Route::post('org-subscriptions', [OrgSubscriptionAdminApiController::class, 'store']);
    Route::get('org-subscriptions/{subscription}', [OrgSubscriptionAdminApiController::class, 'show']);
    Route::patch('org-subscriptions/{subscription}', [OrgSubscriptionAdminApiController::class, 'update']);
    Route::delete('org-subscriptions/{subscription}', [OrgSubscriptionAdminApiController::class, 'destroy']);
    Route::post('org-subscriptions/{subscription}/renew', [OrgSubscriptionAdminApiController::class, 'renew']);
    Route::post('org-subscriptions/{subscription}/revoke', [OrgSubscriptionAdminApiController::class, 'revoke']);
    Route::post('org-subscriptions/{subscription}/rotate-token', [OrgSubscriptionAdminApiController::class, 'rotateToken']);
    Route::get('org-subscriptions/{subscription}/services', [OrgSubscriptionAdminApiController::class, 'services']);
    Route::patch('org-subscriptions/{subscription}/services/{serviceKey}', [OrgSubscriptionAdminApiController::class, 'updateService']);
    Route::post('org-subscriptions/{subscription}/services/{serviceKey}/reset', [OrgSubscriptionAdminApiController::class, 'resetService']);
    Route::post('org-subscriptions/{subscription}/quotas/reset', [OrgSubscriptionAdminApiController::class, 'resetAll']);
    Route::get('org-subscriptions/{subscription}/activity', [OrgSubscriptionAdminApiController::class, 'activity']);

    // Organization activity log
    Route::get('org-activity', [OrgActivityAdminApiController::class, 'index']);
    Route::get('org-activity/{id}', [OrgActivityAdminApiController::class, 'show']);
});
