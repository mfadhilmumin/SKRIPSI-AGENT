<?php

use Illuminate\Support\Facades\Route;
use PtDillunkAi\AiOfficeController;

// ============================================================
// PT DILLUNK AI — Isolated & Portable Dev Module
// Hanya aktif di environment local.
// Routes: /ai-office  &  /ai-office/status
// ============================================================

require_once __DIR__ . '/AiOfficeController.php';

Route::prefix('ai-office')
    ->withoutMiddleware('web')
    ->group(function () {
        Route::get('/', function () {
            $projectInfo = (new AiOfficeController())->detectProjectInfo();

            return view()->file(base_path('PT Dillunk AI/office-3d.blade.php'), [
                'initialProjectName' => $projectInfo['project_name'],
                'specialistsMeta'    => AiOfficeController::SPECIALISTS,
            ]);
        })->name('ai-office.index');

        Route::get('/status', [AiOfficeController::class, 'status'])
            ->name('ai-office.status');
    });
