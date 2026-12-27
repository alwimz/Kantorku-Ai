<?php

use App\Http\Controllers\AiAccountController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoStudioController;
use App\Http\Controllers\EdypatchHubController;
use App\Http\Middleware\EnsureLocalhostOnly;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ProjectChatController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');

// Standalone local-only EDY Patch Auto-Hub (no Kantorku AI admin login required on localhost)
Route::middleware([EnsureLocalhostOnly::class])->group(function (): void {
    Route::get('/edypatch', [EdypatchHubController::class, 'index'])->name('edypatch.index');
    Route::post('/edypatch/scrape', [EdypatchHubController::class, 'scrape'])->name('edypatch.scrape');
    Route::post('/edypatch/fb-post', [EdypatchHubController::class, 'fbPost'])->name('edypatch.fb-post');
    Route::post('/edypatch/fb-preview', [EdypatchHubController::class, 'fbPreview'])->name('edypatch.fb-preview');
    Route::get('/edypatch/files/{filename}', [EdypatchHubController::class, 'download'])->name('edypatch.download');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'admin'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/office/live-state', [DashboardController::class, 'liveState'])->name('office.live-state');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::post('/projects/stop-all', [ProjectController::class, 'stopAll'])->name('projects.stop-all');
    Route::get('/projects/{project}/workspace', [ProjectController::class, 'workspace'])->name('projects.workspace');
    Route::get('/projects/{project}/apk-status', [ProjectController::class, 'apkStatus'])->name('projects.apk-status');
    Route::get('/projects/{project}/workspace/file', [ProjectController::class, 'workspaceFile'])->name('projects.workspace.file');
    Route::get('/projects/{project}/download-zip', [ProjectController::class, 'downloadZip'])->name('projects.workspace.zip');
    Route::post('/projects/{project}/preview/start', [ProjectController::class, 'startPreview'])->name('projects.preview.start');
    Route::post('/projects/{project}/preview/stop', [ProjectController::class, 'stopPreview'])->name('projects.preview.stop');
    Route::post('/projects/{project}/github-deploy', [ProjectController::class, 'deployGithub'])->name('projects.github.deploy');
    Route::post('/projects/{project}/build-apk', [ProjectController::class, 'buildApk'])->name('projects.apk.build');
    Route::get('/projects/{project}/download-apk', [ProjectController::class, 'downloadApk'])->name('projects.apk.download');
    Route::post('/projects/{project}/stop', [ProjectController::class, 'stop'])->name('projects.stop');
    Route::post('/projects/{project}/resume', [ProjectController::class, 'resume'])->name('projects.resume');
    Route::post('/projects/{project}/complete', [ProjectController::class, 'complete'])->name('projects.complete');
    Route::post('/projects/{project}/tasks/{task}/skip', [ProjectController::class, 'skipTask'])->name('projects.tasks.skip');
    Route::post('/projects/{project}/tasks/{task}/retry', [ProjectController::class, 'retryTask'])->name('projects.tasks.retry');
    Route::post('/projects/{project}/revisions', [ProjectController::class, 'storeRevision'])->name('projects.revisions.store');
    Route::post('/projects/{project}/repliz-post', [ProjectController::class, 'postToRepliz'])->name('projects.repliz.post');
    Route::get('/projects/{project}/chat', [ProjectChatController::class, 'index'])->name('projects.chat.index');
    Route::post('/projects/{project}/chat', [ProjectChatController::class, 'store'])->name('projects.chat.store');
    Route::post('/projects/{project}/chat/stop', [ProjectChatController::class, 'stop'])->name('projects.chat.stop');
    Route::delete('/projects/{project}/chat', [ProjectChatController::class, 'destroy'])->name('projects.chat.clear');
    Route::get('/projects/{project}/chat/attachments/{filename}', [ProjectChatController::class, 'attachment'])->name('projects.chat.attachment');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
    Route::get('/projects/{project}/artifacts/{artifact}', [ProjectController::class, 'downloadArtifact'])->name('projects.artifacts.download');
    Route::post('/ai-settings', [AiAccountController::class, 'updateAiSettings'])->name('ai-settings.update');
    Route::post('/ai-settings/refresh', [AiAccountController::class, 'refreshAiModels'])->name('ai-settings.refresh');
    Route::post('/ai-settings/verify-provider', [AiAccountController::class, 'verifyProviderKey'])->name('ai-settings.verify-provider');
    Route::post('/ai-settings/brand-profile', [AiAccountController::class, 'saveBrandAndProfile'])->name('ai-settings.brand-profile');
    Route::post('/ai-settings/restart-workers', [AiAccountController::class, 'restartSystemWorkers'])->name('ai-settings.restart-workers');
    Route::post('/ai-settings/elevenlabs', [AiAccountController::class, 'saveElevenLabsSettings'])->name('ai-settings.elevenlabs.save');
    Route::post('/ai-settings/elevenlabs/activate', [AiAccountController::class, 'activateElevenLabsAccount'])->name('ai-settings.elevenlabs.activate');
    Route::post('/ai-settings/elevenlabs/check', [AiAccountController::class, 'checkElevenLabsQuota'])->name('ai-settings.elevenlabs.check');
    Route::delete('/ai-settings/elevenlabs/{accountId}', [AiAccountController::class, 'deleteElevenLabsAccount'])->name('ai-settings.elevenlabs.destroy');
    Route::post('/ai-settings/gemini-tts', [AiAccountController::class, 'saveGeminiTtsSettings'])->name('ai-settings.gemini-tts.save');
    Route::post('/ai-settings/gemini-tts/activate', [AiAccountController::class, 'activateGeminiTtsAccount'])->name('ai-settings.gemini-tts.activate');
    Route::post('/ai-settings/gemini-tts/check', [AiAccountController::class, 'checkGeminiTtsQuota'])->name('ai-settings.gemini-tts.check');
    Route::post('/ai-settings/gemini-tts/reset-usage', [AiAccountController::class, 'resetGeminiTtsUsage'])->name('ai-settings.gemini-tts.reset-usage');
    Route::delete('/ai-settings/gemini-tts/{accountId}', [AiAccountController::class, 'deleteGeminiTtsAccount'])->name('ai-settings.gemini-tts.destroy');
    Route::post('/ai-settings/mcp', [AiAccountController::class, 'saveMcpServer'])->name('ai-settings.mcp.save');
    Route::post('/ai-settings/mcp/toggle', [AiAccountController::class, 'toggleMcpServer'])->name('ai-settings.mcp.toggle');
    Route::delete('/ai-settings/mcp/{name}', [AiAccountController::class, 'deleteMcpServer'])->name('ai-settings.mcp.destroy');
    Route::get('/system/health', [AiAccountController::class, 'systemHealth'])->name('system.health');
    Route::patch('/team/boss', [AiAccountController::class, 'updateBossName'])->name('team.boss.update');
    Route::patch('/team/employees/{employee}', [AiAccountController::class, 'updateEmployeeName'])->name('team.employees.update');
    Route::post('/accounts', [AiAccountController::class, 'store'])->name('accounts.store');
    Route::post('/accounts/reset-all', [AiAccountController::class, 'resetAllAccounts'])->name('accounts.reset-all');
    Route::patch('/accounts/{account}', [AiAccountController::class, 'update'])->name('accounts.update');
    Route::post('/accounts/{account}/reset', [AiAccountController::class, 'reset'])->name('accounts.reset');
    Route::post('/accounts/{account}/quota/refresh', [AiAccountController::class, 'refreshQuota'])->name('accounts.quota.refresh');
    Route::post('/accounts/quotas/refresh', [AiAccountController::class, 'refreshAllQuotas'])->name('accounts.quotas.refresh');
    Route::post('/accounts/{account}/oauth/start', [AiAccountController::class, 'startOAuth'])->name('accounts.oauth.start');
    Route::get('/accounts/{account}/oauth/status', [AiAccountController::class, 'oauthStatus'])->name('accounts.oauth.status');
    Route::post('/accounts/{account}/oauth/code', [AiAccountController::class, 'submitOAuthCode'])->name('accounts.oauth.code');
    Route::post('/accounts/{account}/oauth/cancel', [AiAccountController::class, 'cancelOAuth'])->name('accounts.oauth.cancel');
    Route::delete('/accounts/{account}', [AiAccountController::class, 'destroy'])->name('accounts.destroy');
    Route::get('/floor2/settings', fn() => redirect()->route('dashboard', ['floor' => 2]));
    Route::post('/floor2/settings', [AiAccountController::class, 'updateFloor2Settings'])->name('floor2.settings');
    Route::post('/floor2/repliz/accounts', [AiAccountController::class, 'fetchReplizAccounts'])->name('floor2.repliz.accounts');
    Route::get('/floor2/autopilot/run', fn() => redirect()->route('dashboard', ['floor' => 2]));
    Route::post('/floor2/autopilot/run', [ProjectController::class, 'runFloor2Autopilot'])->name('floor2.autopilot.run');
    Route::get('/demo-studio', [DemoStudioController::class, 'index'])->name('demo-studio.index');
    Route::post('/demo-studio/record', [DemoStudioController::class, 'store'])->name('demo-studio.store');
    Route::get('/demo-studio/videos/{demoId}/stream', [DemoStudioController::class, 'stream'])->name('demo-studio.stream');
    Route::get('/demo-studio/videos/{demoId}/poster', [DemoStudioController::class, 'poster'])->name('demo-studio.poster');
    Route::delete('/demo-studio/videos/{demoId}', [DemoStudioController::class, 'destroy'])->name('demo-studio.destroy');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
