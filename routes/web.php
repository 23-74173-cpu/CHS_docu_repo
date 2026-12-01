<?php

use App\Http\Controllers\Admin\AccountRecoveryController;
use App\Http\Controllers\Admin\AdministratorController;
use App\Http\Controllers\Admin\AnalyticsController as AdminAnalyticsController;
use App\Http\Controllers\Admin\CommitteeController;
use App\Http\Controllers\Admin\CommitteeRequestController as AdminCommitteeRequestController;
use App\Http\Controllers\Admin\CommitteeWorkflowAuthorityController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DocumentController as AdminDocumentController;
use App\Http\Controllers\Admin\ImageController;
use App\Http\Controllers\Admin\MemberAccountController;
use App\Http\Controllers\Admin\PublishController;
use App\Http\Controllers\Admin\RequestController as AdminRequestController;
use App\Http\Controllers\Auth\DemoLoginController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordRecoveryController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CouncilRosterController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\GuestAcknowledgementController;
use App\Http\Controllers\GuestDownloadController;
use App\Http\Controllers\GuestFormRedirectController;
use App\Http\Controllers\GuestRequestController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Member\CommitteeContextController;
use App\Http\Controllers\Member\CommitteeRequestController as MemberCommitteeRequestController;
use App\Http\Controllers\Member\DashboardController as MemberDashboardController;
use App\Http\Controllers\Member\DocumentController as MemberDocumentController;
use App\Http\Controllers\Member\EmailVerificationController;
use App\Http\Controllers\Member\MyRequestsController;
use App\Http\Controllers\Member\ProfileController;
use App\Http\Controllers\Member\RequestController as MemberRequestController;
use App\Http\Controllers\Member\SearchController as MemberSearchController;
use App\Http\Controllers\Member\TaskController as MemberTaskController;
use App\Http\Controllers\NotificationController;
use App\Support\BrowserCheckRoutes;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('home');
Route::get('/guest-delivery/{grant}', [GuestDownloadController::class, '__invoke'])->middleware('throttle:60,1')->name('guest-delivery.download');
Route::get('/guest-receipt/{guestRequest}', [GuestAcknowledgementController::class, 'show'])->middleware('throttle:20,1')->name('guest-receipt.show');
Route::post('/guest-receipt/{guestRequest}', [GuestAcknowledgementController::class, 'store'])->middleware('throttle:10,1')->name('guest-receipt.store');

Route::middleware(['auth', 'active.session'])->group(function () {
    Route::get('/member/guest-requests', [GuestRequestController::class, 'index'])->name('guest-requests.index');
    Route::get('/member/guest-requests/{guestRequest}', [GuestRequestController::class, 'show'])->whereNumber('guestRequest')->name('guest-requests.show');
    Route::post('/member/guest-requests/{guestRequest}/transition', [GuestRequestController::class, 'transition'])->middleware('throttle:20,1')->name('guest-requests.transition');
    Route::get('/member/guest-requests/{guestRequest}/attachments/{attachment}', [GuestRequestController::class, 'attachment'])->name('guest-requests.attachment');
    Route::post('/member/guest-requests/{guestRequest}/confirm-email', [GuestRequestController::class, 'confirmEmail'])->name('guest-requests.confirm-email');
    Route::post('/member/guest-requests/{guestRequest}/deliver', [GuestRequestController::class, 'deliver'])->middleware('throttle:10,1')->name('guest-requests.deliver');
    Route::post('/member/guest-requests/{guestRequest}/grants/{grant}/revoke', [GuestRequestController::class, 'revoke'])->middleware('throttle:10,1')->name('guest-requests.revoke');
    Route::post('/member/guest-requests/{guestRequest}/receipt-invitation', [GuestRequestController::class, 'inviteReceipt'])->middleware('throttle:5,1')->name('guest-requests.invite-receipt');
    Route::post('/member/guest-requests/{guestRequest}/recover', [GuestRequestController::class, 'recover'])->middleware('throttle:10,1')->name('guest-requests.recover');
});
Route::middleware(['auth', 'role:admin', 'active.session'])->group(function () {
    Route::get('/admin/council-roster', [CouncilRosterController::class, 'index'])->name('council-roster.index');
    Route::post('/admin/council-roster', [CouncilRosterController::class, 'store'])->name('council-roster.store');
});
Route::get('/request/{committee}', GuestFormRedirectController::class)
    ->whereIn('committee', ['cfim', 'chear', 'cads'])->name('guest-forms.redirect');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,10')->name('contact.store');

// Single sign-in: members and administrators use one page and are routed
// by account role. The retired portal login URLs below redirect here so old
// bookmarks keep working.
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/forgot-password', [PasswordRecoveryController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordRecoveryController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordRecoveryController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password/{token}', [PasswordRecoveryController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
    // Fictional demo accounts only: the controller 404s unless the app runs
    // locally with the explicit flag, and only demo.* addresses are accepted.
    Route::post('/demo-login', [DemoLoginController::class, 'store'])->middleware('throttle:10,1')->name('demo.login');
});
Route::match(['get', 'post'], '/member/login', fn () => redirect()->route('login', [], 302));
Route::match(['get', 'post'], '/admin/login', fn () => redirect()->route('login', [], 302));

// Google sign-in lives outside the guest group on purpose: already
// logged-in users are sent to their dashboard inside the controller
// instead of tripping the guest middleware.
Route::get('/auth/google/redirect', [GoogleController::class, 'redirect'])->middleware('throttle:20,1')->name('google.redirect');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->middleware('throttle:20,1')->name('google.callback');

// Committee member portal.
Route::post('/member/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('member.logout');

// Bell dropdown actions for any signed-in user (members and admins).
Route::middleware(['auth', 'active.session'])->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::post('/{id}/read', [NotificationController::class, 'read'])->name('read');
    Route::post('/read-all', [NotificationController::class, 'readAll'])->name('read-all');
});

Route::middleware(['auth', 'role:member', 'active.session'])->group(function () {
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed', 'throttle:10,1')->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:3,60')->name('member.email.verification-notification');
});

Route::middleware(['auth', 'role:member', 'active.session'])->prefix('member')->name('member.')->group(function () {
    Route::get('/dashboard', [MemberDashboardController::class, 'index'])->name('dashboard');
    Route::post('/committee-context', [CommitteeContextController::class, 'update'])->name('committee-context.update');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
    Route::delete('/profile/photo', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::get('/search', [MemberSearchController::class, 'index'])->name('search');
    Route::get('/tasks', [MemberTaskController::class, 'index'])->name('tasks');

    Route::get('/documents', [MemberDocumentController::class, 'index'])->name('documents');
    Route::get('/folders/{folder}/download', [FolderController::class, 'download'])->name('folders.download');
    Route::get('/folders/{folder}/info', [MemberDocumentController::class, 'info'])->name('folders.info');
    Route::post('/documents', [MemberDocumentController::class, 'store'])->middleware('throttle:20,1')->name('documents.store');
    Route::get('/documents/{document}/download', [MemberDocumentController::class, 'download'])->middleware('throttle:60,1')->name('documents.download');
    Route::get('/documents/{document}/versions/{version}/download', [MemberDocumentController::class, 'downloadVersion'])->middleware('throttle:60,1')->name('documents.versions.download');
    Route::post('/documents/{document}/revisions', [MemberDocumentController::class, 'revision'])->middleware('throttle:10,1')->name('documents.revisions.store');
    Route::put('/documents/{document}', [MemberDocumentController::class, 'update'])->name('documents.update');
    Route::delete('/documents/{document}', [MemberDocumentController::class, 'destroy'])->name('documents.destroy');
    Route::post('/documents/{document}/transitions', [MemberDocumentController::class, 'transition'])->middleware('throttle:20,1')->name('documents.transitions');
    Route::post('/documents/{document}/move', [FolderController::class, 'moveDocument'])->middleware('throttle:20,1')->name('documents.move');
    Route::post('/documents/{document}/placements', [FolderController::class, 'placeDocument'])->middleware('throttle:20,1')->name('documents.placements.store');
    Route::put('/documents/{document}/placements', [FolderController::class, 'movePlacement'])->middleware('throttle:20,1')->name('documents.placements.update');
    Route::delete('/documents/{document}/placements', [FolderController::class, 'removePlacement'])->middleware('throttle:20,1')->name('documents.placements.destroy');

    Route::post('/folders', [FolderController::class, 'store'])->middleware('throttle:20,1')->name('folders.store');
    Route::post('/folders/{folder}/pin', [FolderController::class, 'pin'])->middleware('throttle:30,1')->name('folders.pin');
    Route::delete('/folders/{folder}/pin', [FolderController::class, 'unpin'])->middleware('throttle:30,1')->name('folders.unpin');
    Route::put('/folders/{folder}', [FolderController::class, 'update'])->middleware('throttle:20,1')->name('folders.update');
    Route::post('/folders/{folder}/move', [FolderController::class, 'move'])->middleware('throttle:20,1')->name('folders.move');
    Route::post('/folders/{folder}/archive', [FolderController::class, 'archive'])->middleware('throttle:20,1')->name('folders.archive');
    Route::post('/folders/{folder}/restore', [FolderController::class, 'restore'])->middleware('throttle:20,1')->name('folders.restore');
    Route::delete('/folders/{folder}', [FolderController::class, 'destroy'])->middleware('throttle:20,1')->name('folders.destroy');

    Route::get('/requests', [MemberRequestController::class, 'index'])->name('requests');
    Route::get('/requests/{docRequest}', [MemberRequestController::class, 'show'])->whereNumber('docRequest')->name('requests.show');
    Route::get('/my-requests', MyRequestsController::class)->name('my-requests');
    Route::post('/requests', [MemberRequestController::class, 'store'])->middleware('throttle:10,1')->name('requests.store');
    Route::post('/documents/{document}/offers', [MemberRequestController::class, 'storeOffer'])->middleware('throttle:10,1')->name('offers.store');
    Route::post('/requests/{docRequest}/decide', [MemberRequestController::class, 'decide'])->name('requests.decide');
    Route::post('/requests/{docRequest}/cancel', [MemberRequestController::class, 'cancel'])->name('requests.cancel');
    Route::post('/requests/{docRequest}/acknowledge', [MemberRequestController::class, 'acknowledge'])->middleware('throttle:10,1')->name('requests.acknowledge');
    Route::post('/requests/{docRequest}/grants/{share}', [MemberRequestController::class, 'manageGrant'])->middleware('throttle:20,1')->name('requests.grants');
    Route::post('/requests/{docRequest}/comments', [MemberRequestController::class, 'comment'])->middleware('throttle:20,1')->name('requests.comments');
});

// Committee requests are available to signed-in members and administrators;
// the policy remains the source of truth for assignment-level permissions.
Route::middleware(['auth', 'active.session'])->prefix('member')->name('member.')->group(function () {
    Route::get('/committee-requests', [MemberCommitteeRequestController::class, 'index'])->name('committee-requests');
    Route::get('/committee-requests/{committeeRequest}', [MemberCommitteeRequestController::class, 'show'])->name('committee-requests.show');
    Route::get('/committee-requests/{committeeRequest}/edit', [MemberCommitteeRequestController::class, 'edit'])->whereNumber('committeeRequest')->name('committee-requests.edit');
    Route::put('/committee-requests/{committeeRequest}/draft', [MemberCommitteeRequestController::class, 'updateDraft'])->whereNumber('committeeRequest')->middleware('throttle:20,1')->name('committee-requests.draft.update');
    Route::get('/committee-requests/{committee}/create', [MemberCommitteeRequestController::class, 'create'])->name('committee-requests.create');
    Route::post('/committee-requests/{committee}', [MemberCommitteeRequestController::class, 'store'])->middleware('throttle:10,1')->name('committee-requests.store');
    Route::post('/committee-requests/{committeeRequest}/submit', [MemberCommitteeRequestController::class, 'submitForReview'])->name('committee-requests.submit');
    Route::post('/committee-requests/{committeeRequest}/claim', [MemberCommitteeRequestController::class, 'claim'])->name('committee-requests.claim');
    Route::post('/committee-requests/{committeeRequest}/review/complete', [MemberCommitteeRequestController::class, 'completeReview'])->name('committee-requests.review.complete');
    Route::post('/committee-requests/{committeeRequest}/decide', [MemberCommitteeRequestController::class, 'decide'])->name('committee-requests.decide');
    Route::put('/committee-requests/{committeeRequest}/assignment', [MemberCommitteeRequestController::class, 'updateAssignment'])->name('committee-requests.assignment.update');
    Route::put('/committee-requests/{committeeRequest}/deadline', [MemberCommitteeRequestController::class, 'updateDeadline'])->name('committee-requests.deadline.update');
    Route::post('/committee-requests/{committeeRequest}/comments', [MemberCommitteeRequestController::class, 'storeComment'])->name('committee-requests.comments.store');
    Route::post('/committee-requests/{committeeRequest}/complete', [MemberCommitteeRequestController::class, 'complete'])->name('committee-requests.complete');
    Route::post('/committee-requests/{committeeRequest}/fulfillment', [MemberCommitteeRequestController::class, 'linkFulfillment'])->middleware('throttle:10,1')->name('committee-requests.fulfillment');
    Route::get('/committee-requests/{committeeRequest}/attachment', [MemberCommitteeRequestController::class, 'download'])->name('committee-requests.attachment');
    Route::get('/committee-requests/{committeeRequest}/attachments/{attachment}', [MemberCommitteeRequestController::class, 'attachment'])->whereNumber('attachment')->name('committee-requests.attachments.show');
    Route::put('/committee-requests/{committeeRequest}/remarks', [MemberCommitteeRequestController::class, 'updateRemarks'])->name('committee-requests.remarks.update');
});

// Administrator portal.
Route::post('/admin/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('admin.logout');

Route::middleware(['auth', 'role:admin', 'active.session'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/analytics', [AdminAnalyticsController::class, 'index'])->name('analytics');
    Route::get('/content', [ContentController::class, 'edit'])->name('content');
    Route::put('/content', [ContentController::class, 'update'])->name('content.update');
    Route::get('/committees', [CommitteeController::class, 'index'])->name('committees');
    Route::get('/committees/{id}', [CommitteeController::class, 'edit'])->name('committees.edit');
    Route::put('/committees/{id}', [CommitteeController::class, 'update'])->name('committees.update');
    Route::post('/images', [ImageController::class, 'store'])->name('images.store');
    Route::delete('/images', [ImageController::class, 'destroy'])->name('images.destroy');
    Route::get('/preview', [PublishController::class, 'preview'])->name('preview');
    Route::post('/publish', [PublishController::class, 'publish'])->name('publish');
    Route::get('/members', [MemberAccountController::class, 'index'])->name('members');
    Route::get('/members/create', [MemberAccountController::class, 'create'])->name('members.create');
    Route::post('/members', [MemberAccountController::class, 'store'])->name('members.store');
    Route::get('/members/{member}/edit', [MemberAccountController::class, 'edit'])->name('members.edit');
    Route::put('/members/{member}/edit', [MemberAccountController::class, 'update'])->name('members.update');
    Route::delete('/members/{member}', [MemberAccountController::class, 'destroy'])->name('members.destroy');
    Route::put('/accounts/{account}/password', [AccountRecoveryController::class, 'reset'])->middleware('throttle:5,1')->name('accounts.password.reset');
    Route::get('/administrators', [AdministratorController::class, 'index'])->name('administrators');
    Route::put('/administrators/{administrator}/scope', [AdministratorController::class, 'updateScope'])->name('administrators.scope.update');
    Route::get('/committee-workflow-authorities', [CommitteeWorkflowAuthorityController::class, 'index'])->name('committee-workflow-authorities');
    Route::put('/committee-workflow-authorities', [CommitteeWorkflowAuthorityController::class, 'update'])->name('committee-workflow-authorities.update');
    Route::get('/documents', [AdminDocumentController::class, 'index'])->name('documents');
    Route::get('/folders/{folder}/download', [FolderController::class, 'download'])->name('folders.download');
    Route::get('/folders/{folder}/info', [AdminDocumentController::class, 'info'])->name('folders.info');
    Route::get('/documents/export', [AdminDocumentController::class, 'export'])->middleware('throttle:10,1')->name('documents.export');
    Route::post('/documents', [AdminDocumentController::class, 'store'])->middleware('throttle:20,1')->name('documents.store');
    Route::get('/documents/{document}/download', [AdminDocumentController::class, 'download'])->middleware('throttle:60,1')->name('documents.download');
    Route::get('/documents/{document}/versions/{version}/download', [AdminDocumentController::class, 'downloadVersion'])->middleware('throttle:60,1')->name('documents.versions.download');
    Route::post('/documents/{document}/revisions', [AdminDocumentController::class, 'revision'])->middleware('throttle:10,1')->name('documents.revisions.store');
    Route::post('/documents/{document}/restore', [AdminDocumentController::class, 'restore'])->middleware('throttle:10,1')->name('documents.restore');
    Route::put('/documents/{document}', [AdminDocumentController::class, 'update'])->name('documents.update');
    Route::delete('/documents/{document}', [AdminDocumentController::class, 'destroy'])->name('documents.destroy');
    Route::post('/documents/{document}/transitions', [AdminDocumentController::class, 'transition'])->middleware('throttle:20,1')->name('documents.transitions');
    Route::post('/documents/{document}/shares', [AdminDocumentController::class, 'share'])->name('documents.shares.store');
    Route::delete('/documents/{document}/shares/{committee}', [AdminDocumentController::class, 'revoke'])->name('documents.shares.destroy');
    Route::delete('/documents/{document}/shares/user/{user}', [AdminDocumentController::class, 'revokeUser'])->name('documents.shares.user.destroy');
    Route::post('/documents/{document}/shares/{committee}/extend', [AdminDocumentController::class, 'extend'])->name('documents.shares.extend');
    Route::post('/documents/{document}/move', [FolderController::class, 'moveDocument'])->middleware('throttle:20,1')->name('documents.move');
    Route::post('/documents/{document}/placements', [FolderController::class, 'placeDocument'])->middleware('throttle:20,1')->name('documents.placements.store');
    Route::put('/documents/{document}/placements', [FolderController::class, 'movePlacement'])->middleware('throttle:20,1')->name('documents.placements.update');
    Route::delete('/documents/{document}/placements', [FolderController::class, 'removePlacement'])->middleware('throttle:20,1')->name('documents.placements.destroy');

    Route::post('/folders', [FolderController::class, 'store'])->middleware('throttle:20,1')->name('folders.store');
    Route::post('/folders/{folder}/pin', [FolderController::class, 'pin'])->middleware('throttle:30,1')->name('folders.pin');
    Route::delete('/folders/{folder}/pin', [FolderController::class, 'unpin'])->middleware('throttle:30,1')->name('folders.unpin');
    Route::put('/folders/{folder}', [FolderController::class, 'update'])->middleware('throttle:20,1')->name('folders.update');
    Route::post('/folders/{folder}/move', [FolderController::class, 'move'])->middleware('throttle:20,1')->name('folders.move');
    Route::post('/folders/{folder}/archive', [FolderController::class, 'archive'])->middleware('throttle:20,1')->name('folders.archive');
    Route::post('/folders/{folder}/restore', [FolderController::class, 'restore'])->middleware('throttle:20,1')->name('folders.restore');
    Route::delete('/folders/{folder}', [FolderController::class, 'destroy'])->middleware('throttle:20,1')->name('folders.destroy');
    Route::post('/folders/{folder}/grants', [FolderController::class, 'grant'])->middleware('throttle:10,1')->name('folders.grants.store');
    Route::delete('/folders/{folder}/grants/{grant}', [FolderController::class, 'revokeGrant'])->middleware('throttle:10,1')->name('folders.grants.destroy');

    Route::get('/requests', [AdminRequestController::class, 'index'])->name('requests');
    Route::get('/requests/{docRequest}', [AdminRequestController::class, 'show'])->whereNumber('docRequest')->name('requests.show');
    Route::post('/requests/{docRequest}/decide', [AdminRequestController::class, 'decide'])->name('requests.decide');
    Route::post('/requests/{docRequest}/cancel', [AdminRequestController::class, 'cancel'])->name('requests.cancel');
    Route::post('/requests/{docRequest}/recover', [AdminRequestController::class, 'recover'])->middleware('throttle:10,1')->name('requests.recover');
    Route::get('/committee-requests', [AdminCommitteeRequestController::class, 'index'])->name('committee-requests');
    Route::get('/committee-requests/{committeeRequest}', [AdminCommitteeRequestController::class, 'show'])->name('committee-requests.show');
    Route::get('/committee-requests/{committeeRequest}/edit', [AdminCommitteeRequestController::class, 'edit'])->whereNumber('committeeRequest')->name('committee-requests.edit');
    Route::put('/committee-requests/{committeeRequest}/draft', [AdminCommitteeRequestController::class, 'updateDraft'])->whereNumber('committeeRequest')->middleware('throttle:20,1')->name('committee-requests.draft.update');
    Route::post('/committee-requests/{committeeRequest}/claim', [AdminCommitteeRequestController::class, 'claim'])->name('committee-requests.claim');
    Route::post('/committee-requests/{committeeRequest}/review/complete', [AdminCommitteeRequestController::class, 'completeReview'])->name('committee-requests.review.complete');
    Route::post('/committee-requests/{committeeRequest}/decide', [AdminCommitteeRequestController::class, 'decide'])->name('committee-requests.decide');
    Route::post('/committee-requests/{committeeRequest}/override', [AdminCommitteeRequestController::class, 'override'])->name('committee-requests.override');
    Route::put('/committee-requests/{committeeRequest}/approval-assignee', [AdminCommitteeRequestController::class, 'reassignApproval'])->name('committee-requests.approval-assignee.update');
    Route::put('/committee-requests/{committeeRequest}/assignment', [AdminCommitteeRequestController::class, 'updateAssignment'])->name('committee-requests.assignment.update');
    Route::put('/committee-requests/{committeeRequest}/deadline', [AdminCommitteeRequestController::class, 'updateDeadline'])->name('committee-requests.deadline.update');
    Route::post('/committee-requests/{committeeRequest}/comments', [AdminCommitteeRequestController::class, 'storeComment'])->name('committee-requests.comments.store');
    Route::post('/committee-requests/{committeeRequest}/complete', [AdminCommitteeRequestController::class, 'complete'])->name('committee-requests.complete');
    Route::post('/committee-requests/{committeeRequest}/fulfillment', [AdminCommitteeRequestController::class, 'linkFulfillment'])->middleware('throttle:10,1')->name('committee-requests.fulfillment');
    Route::get('/committee-requests/{committeeRequest}/attachment', [AdminCommitteeRequestController::class, 'download'])->name('committee-requests.attachment');
    Route::get('/committee-requests/{committeeRequest}/attachments/{attachment}', [AdminCommitteeRequestController::class, 'attachment'])->whereNumber('attachment')->name('committee-requests.attachments.show');
    Route::put('/committee-requests/{committeeRequest}/remarks', [AdminCommitteeRequestController::class, 'updateRemarks'])->name('committee-requests.remarks.update');
});

// Browser-check hook (harness only): deterministic 500 for the error-page
// Playwright checks. Gated on App\Support\BrowserCheckRoutes, which requires
// the testing environment AND an explicit UIM_BROWSER_CHECK_ROUTES opt-in, so
// it is never registered in production even if APP_ENV is mis-set. Throws
// unconditionally and carries no data.
if (BrowserCheckRoutes::enabled()) {
    Route::get('/_test/boom', function () {
        throw new RuntimeException('browser-check-boom');
    });
}
