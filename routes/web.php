<?php

use App\Http\Controllers\Panel\AccessOverrideController;
use App\Http\Controllers\Panel\AccountRoleController;
use App\Http\Controllers\Panel\AuthController;
use App\Http\Controllers\Panel\Blog\BlogController as BlogPanelController;
use App\Http\Controllers\Panel\CarMakeController;
use App\Http\Controllers\Panel\CarModelController;
use App\Http\Controllers\Panel\CarVariantController;
use App\Http\Controllers\Panel\Cms\CmsController as CmsPanelController;
use App\Http\Controllers\Panel\CountryController;
use App\Http\Controllers\Panel\DashboardController;
use App\Http\Controllers\Panel\DependencyController;
use App\Http\Controllers\Panel\LanguageController;
use App\Http\Controllers\Panel\LogController;
use App\Http\Controllers\Panel\Monitoring\MonitoringController as MonitoringPanelController;
use App\Http\Controllers\Panel\OrganizationController;
use App\Http\Controllers\Panel\OrgSubscriptionController;
use App\Http\Controllers\Panel\PackageController;
use App\Http\Controllers\Panel\PartAlternativeController;
use App\Http\Controllers\Panel\PartCardController;
use App\Http\Controllers\Panel\PartController;
use App\Http\Controllers\Panel\PartFitmentController;
use App\Http\Controllers\Panel\PartLogController;
use App\Http\Controllers\Panel\PartLogListController;
use App\Http\Controllers\Panel\PartPhotoController;
use App\Http\Controllers\Panel\PartPhotoListController;
use App\Http\Controllers\Panel\PartPriceController;
use App\Http\Controllers\Panel\PartPriceListController;
use App\Http\Controllers\Panel\ProfileController;
use App\Http\Controllers\Panel\Qa\QaController as QaPanelController;
use App\Http\Controllers\Panel\ResponseFieldController;
use App\Http\Controllers\Panel\RoleController;
use App\Http\Controllers\Panel\ServiceController;
use App\Http\Controllers\Panel\SubscriptionController;
use App\Http\Controllers\Panel\TaxonomyController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'service' => 'Warsha Parts API',
        'status' => 'ok',
        'docs' => 'docs/API.md',
        'health' => url('/up'),
    ]);
});

/*
|--------------------------------------------------------------------------
| Admin panel (Blade + session auth)
|--------------------------------------------------------------------------
| Access-control and admin panel features for the refactor.
| screens stay in the Angular app; the JSON admin API stays at /api/admin.
*/
Route::prefix('admin')->name('panel.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.attempt');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('language', [LanguageController::class, 'update'])->name('language');

    Route::middleware('panel.admin')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('countries', [CountryController::class, 'index'])->name('countries.index');
        Route::patch('countries/{code}', [CountryController::class, 'update'])->name('countries.update');
        Route::patch('countries/{code}/toggle', [CountryController::class, 'toggle'])->name('countries.toggle');

        Route::get('access-overrides', [AccessOverrideController::class, 'index'])->name('access-overrides.index');
        Route::get('access-overrides/create', [AccessOverrideController::class, 'create'])->name('access-overrides.create');
        Route::post('access-overrides', [AccessOverrideController::class, 'store'])->name('access-overrides.store');
        Route::get('access-overrides/{id}/edit', [AccessOverrideController::class, 'edit'])->name('access-overrides.edit');
        Route::patch('access-overrides/{id}', [AccessOverrideController::class, 'update'])->name('access-overrides.update');
        Route::delete('access-overrides/{id}', [AccessOverrideController::class, 'destroy'])->name('access-overrides.destroy');

        Route::get('services', [ServiceController::class, 'index'])->name('services.index');
        Route::get('services/create', [ServiceController::class, 'create'])->name('services.create');
        Route::post('services', [ServiceController::class, 'store'])->name('services.store');
        Route::get('services/{serviceKey}/edit', [ServiceController::class, 'edit'])->name('services.edit');
        Route::patch('services/{serviceKey}', [ServiceController::class, 'update'])->name('services.update');
        Route::delete('services/{serviceKey}', [ServiceController::class, 'destroy'])->name('services.destroy');

        Route::get('service-dependencies', [DependencyController::class, 'index'])->name('dependencies.index');
        Route::post('service-dependencies', [DependencyController::class, 'store'])->name('dependencies.store');
        Route::patch('service-dependencies/{id}', [DependencyController::class, 'update'])->name('dependencies.update');
        Route::delete('service-dependencies/{id}', [DependencyController::class, 'destroy'])->name('dependencies.destroy');
        // Per-role response field visibility
        Route::get('response-fields', [ResponseFieldController::class, 'index'])->name('response-fields.index');
        Route::get('response-fields/{serviceKey}', [ResponseFieldController::class, 'show'])->name('response-fields.show');
        Route::post('response-fields/{serviceKey}/fields', [ResponseFieldController::class, 'storeField'])->name('response-fields.fields.store');
        Route::patch('response-fields/fields/{id}', [ResponseFieldController::class, 'updateField'])->name('response-fields.fields.update');
        Route::delete('response-fields/fields/{id}', [ResponseFieldController::class, 'destroyField'])->name('response-fields.fields.destroy');
        Route::put('response-fields/{serviceKey}/matrix', [ResponseFieldController::class, 'saveMatrix'])->name('response-fields.matrix');

        Route::get('subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::get('subscriptions/create', [SubscriptionController::class, 'create'])->name('subscriptions.create');
        Route::post('subscriptions', [SubscriptionController::class, 'store'])->name('subscriptions.store');
        Route::get('subscriptions/{id}/edit', [SubscriptionController::class, 'edit'])->name('subscriptions.edit');
        Route::patch('subscriptions/{id}', [SubscriptionController::class, 'update'])->name('subscriptions.update');
        Route::delete('subscriptions/{id}', [SubscriptionController::class, 'destroy'])->name('subscriptions.destroy');

        // Organizations (external partner realm)
        Route::get('organizations', [OrganizationController::class, 'index'])->name('organizations.index');
        Route::get('organizations/create', [OrganizationController::class, 'create'])->name('organizations.create');
        Route::post('organizations', [OrganizationController::class, 'store'])->name('organizations.store');
        Route::get('organizations/{org}', [OrganizationController::class, 'show'])->name('organizations.show');
        Route::get('organizations/{org}/edit', [OrganizationController::class, 'edit'])->name('organizations.edit');
        Route::patch('organizations/{org}', [OrganizationController::class, 'update'])->name('organizations.update');
        Route::delete('organizations/{org}', [OrganizationController::class, 'destroy'])->name('organizations.destroy');
        Route::patch('organizations/{org}/toggle-active', [OrganizationController::class, 'toggleActive'])->name('organizations.toggle-active');

        Route::post('organizations/{org}/accounts', [OrganizationController::class, 'storeAccount'])->name('organizations.accounts.store');
        Route::patch('organizations/{org}/accounts/{account}', [OrganizationController::class, 'updateAccount'])->name('organizations.accounts.update');
        Route::delete('organizations/{org}/accounts/{account}', [OrganizationController::class, 'destroyAccount'])->name('organizations.accounts.destroy');

        Route::post('organizations/{org}/subscriptions', [OrganizationController::class, 'storeSubscription'])->name('organizations.subscriptions.store');
        Route::patch('organizations/{org}/subscriptions/{subscription}', [OrganizationController::class, 'updateSubscription'])->name('organizations.subscriptions.update');
        Route::post('organizations/{org}/subscriptions/{subscription}/renew', [OrganizationController::class, 'renewSubscription'])->name('organizations.subscriptions.renew');
        Route::post('organizations/{org}/subscriptions/{subscription}/revoke', [OrganizationController::class, 'revokeSubscription'])->name('organizations.subscriptions.revoke');
        Route::post('organizations/{org}/subscriptions/{subscription}/rotate-token', [OrganizationController::class, 'rotateToken'])->name('organizations.subscriptions.rotate-token');
        Route::patch('organizations/{org}/subscriptions/{subscription}/services/{serviceKey}', [OrganizationController::class, 'updateQuota'])->name('organizations.subscriptions.services.update');
        Route::post('organizations/{org}/subscriptions/{subscription}/services/{serviceKey}/reset', [OrganizationController::class, 'resetQuota'])->name('organizations.subscriptions.services.reset');
        Route::post('organizations/{org}/subscriptions/{subscription}/quotas/reset', [OrganizationController::class, 'resetAllQuotas'])->name('organizations.subscriptions.quotas.reset');

        // Organization subscriptions across all orgs
        Route::get('org-subscriptions', [OrgSubscriptionController::class, 'index'])->name('org-subscriptions.index');

        // Packages and per-package service quotas / response fields
        Route::get('packages', [PackageController::class, 'index'])->name('packages.index');
        Route::get('packages/create', [PackageController::class, 'create'])->name('packages.create');
        Route::post('packages', [PackageController::class, 'store'])->name('packages.store');
        Route::get('packages/{package}/edit', [PackageController::class, 'edit'])->name('packages.edit');
        Route::patch('packages/{package}', [PackageController::class, 'update'])->name('packages.update');
        Route::delete('packages/{package}', [PackageController::class, 'destroy'])->name('packages.destroy');
        Route::put('packages/{package}/services', [PackageController::class, 'syncServices'])->name('packages.services.update');
        Route::get('packages/{package}/services/{serviceKey}/fields', [PackageController::class, 'fields'])->name('packages.fields');
        Route::put('packages/{package}/services/{serviceKey}/fields', [PackageController::class, 'saveFields'])->name('packages.fields.update');

        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::patch('roles/{id}', [RoleController::class, 'update'])->name('roles.update');

        Route::get('account-roles', [AccountRoleController::class, 'index'])->name('account-roles.index');
        Route::post('account-roles', [AccountRoleController::class, 'store'])->name('account-roles.store');
        Route::patch('account-roles/{id}', [AccountRoleController::class, 'update'])->name('account-roles.update');
        Route::delete('account-roles/{id}', [AccountRoleController::class, 'destroy'])->name('account-roles.destroy');

        // Parts
        Route::get('taxonomies/{type}', [TaxonomyController::class, 'index'])->name('taxonomies.index');
        Route::get('taxonomies/{type}/create', [TaxonomyController::class, 'create'])->name('taxonomies.create');
        Route::post('taxonomies/{type}', [TaxonomyController::class, 'store'])->name('taxonomies.store');
        Route::get('taxonomies/{type}/{key}/edit', [TaxonomyController::class, 'edit'])->name('taxonomies.edit');
        Route::patch('taxonomies/{type}/{key}', [TaxonomyController::class, 'update'])->name('taxonomies.update');
        Route::delete('taxonomies/{type}/{key}', [TaxonomyController::class, 'destroy'])->name('taxonomies.destroy');

        Route::get('part-cards', [PartCardController::class, 'index'])->name('part-cards.index');
        Route::get('part-cards/create', [PartCardController::class, 'create'])->name('part-cards.create');
        Route::post('part-cards', [PartCardController::class, 'store'])->name('part-cards.store');
        Route::get('part-cards/{partCard}/edit', [PartCardController::class, 'edit'])->name('part-cards.edit');
        Route::patch('part-cards/{partCard}', [PartCardController::class, 'update'])->name('part-cards.update');
        Route::delete('part-cards/{partCard}', [PartCardController::class, 'destroy'])->name('part-cards.destroy');

        Route::get('parts', [PartController::class, 'index'])->name('parts.index');
        Route::get('part-prices', [PartPriceListController::class, 'index'])->name('part-prices.index');
        Route::get('part-prices/create', [PartPriceListController::class, 'create'])->name('part-prices.create');
        Route::post('part-prices', [PartPriceListController::class, 'store'])->name('part-prices.store');
        Route::get('part-prices/lookup', [PartPriceListController::class, 'lookup'])->name('part-prices.lookup');
        Route::get('part-photos', [PartPhotoListController::class, 'index'])->name('part-photos.index');
        Route::get('part-logs', [PartLogListController::class, 'index'])->name('part-logs.index');
        Route::get('parts/create', [PartController::class, 'create'])->name('parts.create');
        Route::post('parts', [PartController::class, 'store'])->name('parts.store');
        Route::get('parts/{part}/edit', [PartController::class, 'edit'])->name('parts.edit');
        Route::patch('parts/{part}', [PartController::class, 'update'])->name('parts.update');
        Route::delete('parts/{part}', [PartController::class, 'destroy'])->name('parts.destroy');

        Route::get('parts/{part}/prices', [PartPriceController::class, 'index'])->name('parts.prices.index');
        Route::get('parts/{part}/prices/create', [PartPriceController::class, 'create'])->name('parts.prices.create');
        Route::post('parts/{part}/prices', [PartPriceController::class, 'store'])->name('parts.prices.store');
        Route::get('parts/{part}/prices/{price}/edit', [PartPriceController::class, 'edit'])->name('parts.prices.edit');
        Route::patch('parts/{part}/prices/{price}', [PartPriceController::class, 'update'])->name('parts.prices.update');
        Route::delete('parts/{part}/prices/{price}', [PartPriceController::class, 'destroy'])->name('parts.prices.destroy');

        Route::get('parts/{part}/photos', [PartPhotoController::class, 'index'])->name('parts.photos.index');
        Route::get('parts/{part}/photos/create', [PartPhotoController::class, 'create'])->name('parts.photos.create');
        Route::post('parts/{part}/photos', [PartPhotoController::class, 'store'])->name('parts.photos.store');
        Route::patch('parts/{part}/photos/{photo}/approve', [PartPhotoController::class, 'approve'])->name('parts.photos.approve');
        Route::delete('parts/{part}/photos/{photo}', [PartPhotoController::class, 'destroy'])->name('parts.photos.destroy');

        Route::get('parts/{part}/alternatives', [PartAlternativeController::class, 'index'])->name('parts.alternatives.index');
        Route::post('parts/{part}/alternatives', [PartAlternativeController::class, 'store'])->name('parts.alternatives.store');
        Route::delete('parts/{part}/alternatives/{alternative}', [PartAlternativeController::class, 'destroy'])->name('parts.alternatives.destroy');

        Route::get('parts/{part}/fitments', [PartFitmentController::class, 'index'])->name('parts.fitments.index');
        Route::post('parts/{part}/fitments', [PartFitmentController::class, 'store'])->name('parts.fitments.store');
        Route::delete('parts/{part}/fitments/{fitment}', [PartFitmentController::class, 'destroy'])->name('parts.fitments.destroy');

        Route::get('parts/{part}/logs', [PartLogController::class, 'index'])->name('parts.logs.index');

        // Cars
        Route::get('car-makes', [CarMakeController::class, 'index'])->name('car-makes.index');
        Route::get('car-makes/create', [CarMakeController::class, 'create'])->name('car-makes.create');
        Route::post('car-makes', [CarMakeController::class, 'store'])->name('car-makes.store');
        Route::get('car-makes/{carMake}/edit', [CarMakeController::class, 'edit'])->name('car-makes.edit');
        Route::patch('car-makes/{carMake}', [CarMakeController::class, 'update'])->name('car-makes.update');
        Route::delete('car-makes/{carMake}', [CarMakeController::class, 'destroy'])->name('car-makes.destroy');
        Route::post('car-makes/{carMake}/alternative-names', [CarMakeController::class, 'storeAlternativeName'])->name('car-makes.alternative-names.store');
        Route::delete('car-makes/{carMake}/alternative-names/{alternativeName}', [CarMakeController::class, 'destroyAlternativeName'])->name('car-makes.alternative-names.destroy');
        Route::patch('car-makes/{carMake}/valuation', [CarMakeController::class, 'updateValuation'])->name('car-makes.valuation.update');

        Route::get('car-models', [CarModelController::class, 'index'])->name('car-models.index');
        Route::get('car-models/create', [CarModelController::class, 'create'])->name('car-models.create');
        Route::post('car-models', [CarModelController::class, 'store'])->name('car-models.store');
        Route::get('car-models/{carModel}/edit', [CarModelController::class, 'edit'])->name('car-models.edit');
        Route::patch('car-models/{carModel}', [CarModelController::class, 'update'])->name('car-models.update');
        Route::delete('car-models/{carModel}', [CarModelController::class, 'destroy'])->name('car-models.destroy');
        Route::post('car-models/{carModel}/alternative-names', [CarModelController::class, 'storeAlternativeName'])->name('car-models.alternative-names.store');
        Route::delete('car-models/{carModel}/alternative-names/{alternativeName}', [CarModelController::class, 'destroyAlternativeName'])->name('car-models.alternative-names.destroy');

        Route::get('car-variants', [CarVariantController::class, 'index'])->name('car-variants.index');
        Route::get('car-variants/create', [CarVariantController::class, 'create'])->name('car-variants.create');
        Route::post('car-variants', [CarVariantController::class, 'store'])->name('car-variants.store');
        Route::get('car-variants/{carVariant}/edit', [CarVariantController::class, 'edit'])->name('car-variants.edit');
        Route::patch('car-variants/{carVariant}', [CarVariantController::class, 'update'])->name('car-variants.update');
        Route::delete('car-variants/{carVariant}', [CarVariantController::class, 'destroy'])->name('car-variants.destroy');
        Route::post('car-variants/{carVariant}/market-prices', [CarVariantController::class, 'storeMarketPrice'])->name('car-variants.market-prices.store');
        Route::delete('car-variants/{carVariant}/market-prices/{marketPrice}', [CarVariantController::class, 'destroyMarketPrice'])->name('car-variants.market-prices.destroy');

        // Content & QA
        Route::get('blog', [BlogPanelController::class, 'index'])->name('blog.index');
        Route::get('blog/create', [BlogPanelController::class, 'create'])->name('blog.create');
        Route::post('blog', [BlogPanelController::class, 'store'])->name('blog.store');
        Route::get('blog/{blog}/edit', [BlogPanelController::class, 'edit'])->name('blog.edit');
        Route::patch('blog/{blog}', [BlogPanelController::class, 'update'])->name('blog.update');
        Route::delete('blog/{blog}', [BlogPanelController::class, 'destroy'])->name('blog.destroy');

        Route::get('cms', [CmsPanelController::class, 'index'])->name('cms.index');
        Route::post('cms/{level}', [CmsPanelController::class, 'storeNode'])->whereIn('level', ['products', 'pages', 'sections', 'templates'])->name('cms.nodes.store');
        Route::patch('cms/{level}/{node}', [CmsPanelController::class, 'updateNode'])->name('cms.nodes.update');
        Route::delete('cms/{level}/{node}', [CmsPanelController::class, 'destroyNode'])->name('cms.nodes.destroy');
        Route::post('cms/pages/{page}/reorder-sections', [CmsPanelController::class, 'reorderSections'])->name('cms.pages.reorder-sections');
        Route::post('cms/templates/{template}/data', [CmsPanelController::class, 'storeData'])->name('cms.templates.data.store');

        Route::get('qa', [QaPanelController::class, 'index'])->name('qa.index');
        Route::get('qa/logs', [QaPanelController::class, 'logs'])->name('qa.logs');
        Route::get('qa/create', [QaPanelController::class, 'create'])->name('qa.create');
        Route::post('qa', [QaPanelController::class, 'store'])->name('qa.store');
        Route::get('qa/{case}/edit', [QaPanelController::class, 'edit'])->name('qa.edit');
        Route::patch('qa/{case}', [QaPanelController::class, 'update'])->name('qa.update');
        Route::delete('qa/{case}', [QaPanelController::class, 'destroy'])->name('qa.destroy');
        Route::post('qa/{case}/runs', [QaPanelController::class, 'storeRun'])->name('qa.runs.store');
        Route::post('qa/{case}/tickets', [QaPanelController::class, 'storeTicket'])->name('qa.tickets.store');
        Route::post('qa/{case}/resolve-number', [QaPanelController::class, 'resolveNumber'])->name('qa.resolve-number');

        Route::get('monitoring', [MonitoringPanelController::class, 'index'])->name('monitoring.index');
        Route::post('monitoring/checks/{code}/run', [MonitoringPanelController::class, 'run'])->name('monitoring.checks.run');
        Route::post('monitoring/alerts', [MonitoringPanelController::class, 'storeAlert'])->name('monitoring.alerts.store');
        Route::post('monitoring/alerts/{alert}/resolve', [MonitoringPanelController::class, 'resolveAlert'])->name('monitoring.alerts.resolve');

        Route::get('logs', [LogController::class, 'index'])->name('logs.index');
        Route::get('logs/{id}', [LogController::class, 'show'])->name('logs.show');

        Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::patch('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    });
});
