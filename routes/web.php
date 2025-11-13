<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\TodoController;
use App\Http\Controllers\InsightController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\CompetitorController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\SettingsController;

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::get('login', [AuthController::class, 'showLogin'])->name('login');
Route::post('login', [AuthController::class, 'login']);
Route::post('logout', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
|
| All routes below require password authentication via CheckPassword middleware
|
*/

Route::middleware('check.password')->group(function () {

    // Dashboard - Business Health Overview
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Portfolio - Portfolio Performance Tracking
    Route::resource('portfolio', PortfolioController::class);

    // Leads - Lead Management with Attribution
    Route::resource('leads', LeadController::class);
    Route::patch('leads/{lead}/status', [LeadController::class, 'updateStatus'])->name('leads.update-status');

    // Projects - Project Management
    Route::resource('projects', ProjectController::class);

    // Clients - Client Relationship Tracking
    Route::resource('clients', ClientController::class);

    // Todos - User & AI Generated Todos
    Route::get('todos', [TodoController::class, 'index'])->name('todos.index');
    Route::post('todos', [TodoController::class, 'store'])->name('todos.store');
    Route::patch('todos/{todo}', [TodoController::class, 'update'])->name('todos.update');
    Route::delete('todos/{todo}', [TodoController::class, 'destroy'])->name('todos.destroy');
    Route::post('todos/{todo}/complete', [TodoController::class, 'complete'])->name('todos.complete');
    Route::post('todos/{todo}/dismiss', [TodoController::class, 'dismiss'])->name('todos.dismiss');

    // AI Insights - AI-Generated Business Insights
    Route::get('insights', [InsightController::class, 'index'])->name('insights.index');
    Route::get('insights/{insight}', [InsightController::class, 'show'])->name('insights.show');
    Route::post('insights/{insight}/read', [InsightController::class, 'markRead'])->name('insights.read');
    Route::delete('insights/{insight}', [InsightController::class, 'dismiss'])->name('insights.dismiss');
    Route::post('insights/generate', [InsightController::class, 'generate'])->name('insights.generate');

    // Content - Content Items Across Platforms
    Route::get('content', [ContentController::class, 'index'])->name('content.index');
    Route::get('content/{content}', [ContentController::class, 'show'])->name('content.show');

    // Competitors - Competitor Tracking
    Route::resource('competitors', CompetitorController::class);

    // Analytics - Metrics & Charts Dashboard
    Route::get('analytics', [App\Http\Controllers\AnalyticsController::class, 'index'])->name('analytics.index');

    // Reports - Generated Reports (keep for future PDF generation)
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::post('reports/generate', [ReportController::class, 'generate'])->name('reports.generate');

    // Platforms - Platform Connections
    Route::get('platforms', [PlatformController::class, 'index'])->name('platforms.index');
    Route::get('platforms/create', [PlatformController::class, 'create'])->name('platforms.create');
    Route::post('platforms', [PlatformController::class, 'store'])->name('platforms.store');
    Route::delete('platforms/{platform}', [PlatformController::class, 'destroy'])->name('platforms.destroy');
    Route::post('platforms/{platform}/sync', [PlatformController::class, 'sync'])->name('platforms.sync');
    Route::post('platforms/{platform}/upload-csv', [PlatformController::class, 'uploadCsv'])->name('platforms.upload-csv');

    // Settings - User Settings & Preferences
    Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::patch('settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::patch('settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::patch('settings/preferences', [SettingsController::class, 'updatePreferences'])->name('settings.preferences');
    Route::delete('settings', [SettingsController::class, 'destroy'])->name('settings.delete');

});
