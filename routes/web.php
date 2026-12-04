<?php

use App\Http\Controllers\AssistantController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\SiteAdminController;
use App\Http\Controllers\WorkspaceActivityController;
use App\Http\Controllers\WorkspaceRecordsController;
use App\Http\Controllers\WorkspaceSettingsController;
use App\Http\Controllers\WorkspaceTeamController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

Route::controller(MarketingController::class)->group(function (): void {
    Route::get('/', 'home')->name('home');
    Route::get('/product', 'product')->name('product');
    Route::get('/pricing', 'pricing')->name('pricing');
    Route::get('/use-cases', 'useCases')->name('use-cases');
    Route::get('/blog', 'blog')->name('blog.index');
    Route::get('/blog/{slug}', 'article')->name('blog.show');
    Route::get('/privacy', 'privacy')->name('privacy');
    Route::get('/terms', 'terms')->name('terms');
    Route::get('/cookie-preferences', 'cookiePreferences')->name('cookie-preferences');
});

Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:10,1')->name('contact.store');
Route::post('/assistant/chat', AssistantController::class)->middleware('throttle:10,1')->name('assistant.chat');
Route::get('/_health/php84', static function (): Response {
    abort_unless(PHP_VERSION_ID >= 80400 && PHP_VERSION_ID < 80500, 503);

    return response('ok');
})->name('health.php84');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1')->name('register.store');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
    Route::post('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->middleware('throttle:6,1')->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/email/verify', fn () => view('auth.verify-email'))->middleware('throttle:6,1')->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('dashboard');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'A new verification link has been sent.');
    })->middleware('throttle:6,1')->name('verification.send');
    Route::middleware('verified')->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/workspace/activity', WorkspaceActivityController::class)->name('workspace.activity');
        Route::prefix('workspace')->name('workspace.')->controller(WorkspaceRecordsController::class)->group(function (): void {
            Route::get('/agents', 'agents')->name('agents');
            Route::post('/agents', 'storeAgent')->middleware('throttle:30,1')->name('agents.store');
            Route::patch('/agents/{agent}', 'updateAgent')->name('agents.update');
            Route::get('/workflows', 'workflows')->name('workflows');
            Route::post('/workflows', 'storeWorkflow')->middleware('throttle:30,1')->name('workflows.store');
            Route::patch('/workflows/{workflow}', 'updateWorkflow')->name('workflows.update');
            Route::get('/executions', 'executions')->name('executions');
            Route::post('/executions', 'storeExecution')->middleware('throttle:30,1')->name('executions.store');
            Route::get('/evaluations', 'evaluations')->name('evaluations');
            Route::post('/evaluations', 'storeEvaluation')->middleware('throttle:30,1')->name('evaluations.store');
            Route::post('/evaluation-cases', 'storeEvaluationCase')->middleware('throttle:30,1')->name('evaluation-cases.store');
            Route::post('/evaluation-results', 'storeEvaluationResult')->middleware('throttle:30,1')->name('evaluation-results.store');
            Route::get('/issues', 'issues')->name('issues');
            Route::post('/issues', 'storeIssue')->middleware('throttle:30,1')->name('issues.store');
            Route::patch('/issues/{issue}', 'updateIssue')->name('issues.update');
        });
        Route::get('/workspace/team', [WorkspaceTeamController::class, 'index'])->name('workspace.team');
        Route::get('/workspace/settings', [WorkspaceSettingsController::class, 'index'])->name('workspace.settings');
        Route::patch('/workspace/settings', [WorkspaceSettingsController::class, 'update'])->name('workspace.settings.update');
        Route::post('/workspace/invitations', [WorkspaceTeamController::class, 'invite'])->middleware('throttle:10,1')->name('workspace.invite');
        Route::patch('/workspace/members/{member}/role', [WorkspaceTeamController::class, 'updateRole'])->name('workspace.members.role');
        Route::get('/workspace/invitations/{token}/accept', [WorkspaceTeamController::class, 'confirm'])->middleware('signed')->name('workspace.invites.accept');
        Route::post('/workspace/invitations/{token}/accept', [WorkspaceTeamController::class, 'accept'])->middleware(['signed', 'throttle:6,1'])->name('workspace.invites.accept.store');
        Route::post('/workspace/switch', [WorkspaceTeamController::class, 'switch'])->name('workspace.switch');
    });
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'verified'])->prefix('admin/content')->name('admin.content.')->controller(SiteAdminController::class)->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/posts', 'storePost')->name('posts.store');
    Route::patch('/posts/{post}/status', 'updatePost')->name('posts.status');
    Route::post('/testimonials', 'storeTestimonial')->name('testimonials.store');
    Route::patch('/testimonials/{testimonial}', 'updateTestimonial')->name('testimonials.update');
    Route::patch('/contacts/{submission}', 'updateContact')->name('contacts.update');
});
