
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ContactController;
use App\Http\Controllers\Api\V1\EmailCampaignController;
use App\Http\Controllers\Api\V1\EmailCampaignAttachmentController;
use App\Http\Controllers\Api\V1\ContactCategoryController;
use App\Http\Controllers\Api\V1\ContactTagController;
use App\Http\Controllers\Api\V1\EmailCampaignAudienceController;
use App\Http\Controllers\Api\V1\EmailCampaignExecutionController;

// Authenticated user information
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Public authentication route
Route::post('/v1/login', [AuthController::class, 'login']);

// Protected API routes
Route::middleware('auth:sanctum')->prefix('v1')->group(function () {

    // Authentication
    Route::post('/logout', [AuthController::class, 'logout']);

    // Contact management
    Route::get('/contacts', [ContactController::class, 'index']);
    Route::get('/contacts/{id}', [ContactController::class, 'show'])->whereNumber('id');
    Route::get('/contacts/deleted', [ContactController::class, 'deleted']);
    Route::post('/contacts', [ContactController::class, 'store']);
    Route::put('/contacts/{id}', [ContactController::class, 'update']);
    Route::post('/contacts/{id}/restore', [ContactController::class, 'restore']);
    Route::delete('/contacts/{id}/permanent', [ContactController::class, 'forceDestroy']);
    Route::delete('/contacts/{id}', [ContactController::class, 'destroy']);

    // Email Campaign management
    Route::get('/email-campaigns', [EmailCampaignController::class, 'index']);
    Route::post('/email-campaigns', [EmailCampaignController::class, 'store']);
    Route::get('/email-campaigns/{id}', [EmailCampaignController::class, 'show'])->whereNumber('id');
    Route::put('/email-campaigns/{id}', [EmailCampaignController::class, 'update'])->whereNumber('id');
    Route::delete('/email-campaigns/{id}', [EmailCampaignController::class, 'destroy'])->whereNumber('id');

        // Email Campaign Attachments
    Route::get('/email-campaigns/{campaignId}/attachments', [EmailCampaignAttachmentController::class, 'index'])
        ->whereNumber('campaignId');

    Route::post('/email-campaigns/{campaignId}/attachments', [EmailCampaignAttachmentController::class, 'store'])
        ->whereNumber('campaignId');

    Route::delete('/email-campaigns/{campaignId}/attachments/{attachmentId}', [EmailCampaignAttachmentController::class, 'destroy'])
        ->whereNumber('campaignId')
        ->whereNumber('attachmentId');

    // Contact Categories
    Route::get(
        '/contact-categories/{code}/contacts',
        [ContactCategoryController::class, 'contacts']
    );
    Route::get('/contact-categories', [ContactCategoryController::class, 'index']);
    Route::post('/contact-categories', [ContactCategoryController::class, 'store']);
    Route::get('/contact-categories/deleted', [ContactCategoryController::class, 'deleted']);
    Route::get('/contact-categories/{code}', [ContactCategoryController::class, 'show']);
    Route::put('/contact-categories/{code}', [ContactCategoryController::class, 'update']);
    Route::delete('/contact-categories/{code}', [ContactCategoryController::class, 'destroy']);

    Route::post('/contact-categories/{code}/restore', [ContactCategoryController::class, 'restore']);
    Route::delete('/contact-categories/{code}/permanent', [ContactCategoryController::class, 'forceDestroy']);
    Route::get(
        '/contact-categories/{code}/tags',
        [ContactCategoryController::class, 'tags']
    );

    // Contact Category Assignments
    Route::post('/contacts/{id}/categories', [ContactCategoryController::class, 'assign']);
    Route::post(
        '/contact-categories/{code}/contacts',
        [ContactCategoryController::class, 'assignContacts']
    );
    Route::get(
        '/contact-categories/{code}/available-contacts',
        [ContactCategoryController::class, 'availableContacts']
    );
    Route::delete('/contacts/{id}/categories/{code}', [ContactCategoryController::class, 'remove']);


    // Contact Tags
    Route::get('/contact-tags', [ContactTagController::class, 'index']);
    Route::post('/contact-tags', [ContactTagController::class, 'store']);
    Route::get('/contact-tags/deleted', [ContactTagController::class, 'deleted']);
    Route::get('/contact-tags/{code}', [ContactTagController::class, 'show']);
    Route::put('/contact-tags/{code}', [ContactTagController::class, 'update']);
    Route::delete('/contact-tags/{code}', [ContactTagController::class, 'destroy']);

    Route::post('/contact-tags/{code}/restore', [ContactTagController::class, 'restore']);
    Route::delete('/contact-tags/{code}/permanent', [ContactTagController::class, 'forceDestroy']);
    Route::get(
        '/contact-tags/{code}/contacts',
        [ContactTagController::class, 'contacts']
    );

    Route::get(
        '/contact-tags/{code}/available-contacts',
        [ContactTagController::class, 'availableContacts']
    );

    Route::post(
        '/contact-tags/{code}/contacts',
        [ContactTagController::class, 'assignContacts']
    );

    // Contact Tag Assignments
    Route::post('/contacts/{id}/tags', [ContactTagController::class, 'assign']);
    Route::delete('/contacts/{id}/tags/{code}', [ContactTagController::class, 'remove']);

    // Email Campaign Audience
    Route::get(
        '/email-campaign-runs/{runId}/audience',
        [EmailCampaignAudienceController::class, 'show']
    )->whereNumber('runId');

    Route::put(
        '/email-campaign-runs/{runId}/audience',
        [EmailCampaignAudienceController::class, 'update']
    )->whereNumber('runId');

    Route::post(
    '/email-campaign-runs/{runId}/execute',
        [EmailCampaignExecutionController::class, 'execute']
    )->whereNumber('runId');

});
