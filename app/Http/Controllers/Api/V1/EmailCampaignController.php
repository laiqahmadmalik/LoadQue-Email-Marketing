<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\EmailCampaignResource;
use App\Models\EmailCampaign;
use App\Services\ApplicationResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Rules\ValidationRules;

class EmailCampaignController extends Controller
{
    /**
     * Get campaigns belonging to the authenticated company.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $accountId = $this->accountId($request);

        $campaigns = EmailCampaign::query()
            ->where('customer_account_id', $accountId)
            ->orderByDesc('id')
            ->paginate(25);

        return EmailCampaignResource::collection($campaigns);
    }

    /**
     * Display one campaign belonging to the authenticated company.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $campaign = EmailCampaign::query()
            ->where('customer_account_id', $this->accountId($request))
            ->findOrFail($id);

        return response()->json([
            'data' => new EmailCampaignResource($campaign),
        ]);
    }

    /**
     * Create a new email campaign as a draft.
     */
    /**
 * Create a new email campaign as a draft.
 */
    public function store(
        Request $request,
        ApplicationResponseService $responseService
    ): JsonResponse {

        $accountId = $this->accountId($request);

        $validation = ValidationRules::validate(
            $request->all(),
            [
                'name' => ['required', 'string', 'max:255'],
                'subject' => ['nullable', 'string', 'max:255'],
                'preview_text' => ['nullable', 'string', 'max:255'],
                'content_html' => ['nullable', 'string'],
                'content_text' => ['nullable', 'string'],
            ]
        );

        if (!$validation['valid']) {
            return $responseService->validationError(
                $validation['errors']
            );
        }

        $validated = $request->only([
            'name',
            'subject',
            'preview_text',
            'content_html',
            'content_text',
        ]);

        $campaign = EmailCampaign::create([
            ...$validated,
            'customer_account_id' => $accountId,
            'created_by' => $request->user()->id,
            'status' => 'draft',
        ]);

        return $responseService->success(
            1101,
            new EmailCampaignResource($campaign),
            201
        );
    }

    /**
     * Update a draft campaign belonging to the authenticated company.
     */
    public function update(
        Request $request,
        int $id,
        ApplicationResponseService $responseService
    ): JsonResponse {

        $campaign = EmailCampaign::query()
            ->where('customer_account_id', $this->accountId($request))
            ->where('status', 'draft')
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'subject' => ['sometimes', 'nullable', 'string', 'max:255'],
            'preview_text' => ['sometimes', 'nullable', 'string', 'max:255'],
            'content_html' => ['sometimes', 'nullable', 'string'],
            'content_text' => ['sometimes', 'nullable', 'string'],
        ]);

        $campaign->update($validated);

        return $responseService->success(
            1102,
            new EmailCampaignResource($campaign)
        );
    }

    /**
     * Delete a draft campaign belonging to the authenticated company.
     */
    public function destroy(
        Request $request,
        int $id,
        ApplicationResponseService $responseService
    ): JsonResponse {

        $campaign = EmailCampaign::query()
            ->where('customer_account_id', $this->accountId($request))
            ->where('status', 'draft')
            ->findOrFail($id);

        $campaign->delete();

        return $responseService->success(
            1103,
            [
                'id' => $campaign->id,
                'name' => $campaign->name,
            ]
        );
    }

    /**
     * Get the authenticated user's customer account ID.
     */
    private function accountId(Request $request): int
    {
        $accountId = $request->user()?->customer_account_id;

        abort_unless(
            $accountId,
            403,
            'Customer account access is required.'
        );

        return (int) $accountId;
    }
}
