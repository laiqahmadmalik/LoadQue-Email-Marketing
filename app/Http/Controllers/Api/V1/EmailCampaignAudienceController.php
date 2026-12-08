<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\ContactCategory;
use App\Models\ContactTag;
use App\Models\EmailCampaignAudienceContact;
use App\Models\EmailCampaignAudienceSource;
use App\Models\EmailCampaignRun;
use App\Rules\ValidationRules;
use App\Services\ApplicationResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmailCampaignAudienceController extends Controller
{
    /**
     * Retrieve the audience configuration for a campaign run.
     */
    public function show(
        Request $request,
        int $runId,
        ApplicationResponseService $responseService
    ): JsonResponse {

        $accountId = $this->accountId($request);

        $run = $this->findAccountRun($runId, $accountId);

        if (!$run) {
            return $responseService->error(403, 404);
        }

        $sources = $run->audienceSources()->get();

        $categoryIds = $sources
            ->whereNotNull('contact_category_id')
            ->pluck('contact_category_id');

        $tagIds = $sources
            ->whereNotNull('contact_tag_id')
            ->pluck('contact_tag_id');

        $categories = ContactCategory::withTrashed()
            ->where('customer_account_id', $accountId)
            ->whereIn('id', $categoryIds)
            ->get()
            ->map(fn ($category) => [
                'category_code' => $category->category_code,
                'name' => $category->name,
                'deleted' => $category->trashed(),
            ])
            ->values();

        $tags = ContactTag::withTrashed()
            ->where('customer_account_id', $accountId)
            ->whereIn('id', $tagIds)
            ->get()
            ->map(fn ($tag) => [
                'tag_code' => $tag->tag_code,
                'name' => $tag->name,
                'deleted' => $tag->trashed(),
            ])
            ->values();

        $overrides = $run->audienceContacts()->get();

        $contacts = Contact::withTrashed()
            ->where('customer_account_id', $accountId)
            ->whereIn('id', $overrides->pluck('contact_id'))
            ->get()
            ->keyBy('id');

        $included = [];
        $excluded = [];

        foreach ($overrides as $override) {
            $contact = $contacts->get($override->contact_id);

            if (!$contact) {
                continue;
            }

            $item = [
                'contact_id' => $contact->contact_id,
                'brokerage_name' => $contact->brokerage_name,
                'contact' => $contact->contact,
                'email' => $contact->email,
                'deleted' => $contact->trashed(),
            ];

            if ($override->action === EmailCampaignAudienceContact::ACTION_INCLUDE) {
                $included[] = $item;
            } else {
                $excluded[] = $item;
            }
        }

        return response()->json([
            'data' => [
                'run_id' => $run->id,
                'categories' => $categories,
                'tags' => $tags,
                'included_contacts' => $included,
                'excluded_contacts' => $excluded,
            ],
        ]);
    }


    /**
     * Replace the complete audience configuration for a campaign run.
     */
    public function update(
        Request $request,
        int $runId,
        ApplicationResponseService $responseService
    ): JsonResponse {

        $accountId = $this->accountId($request);

        $validation = ValidationRules::validate(
            $request->all(),
            [
                'category_codes' => ['sometimes', 'array'],
                'category_codes.*' => [
                    'required',
                    'string',
                    'max:32',
                    'distinct',
                ],

                'tag_codes' => ['sometimes', 'array'],
                'tag_codes.*' => [
                    'required',
                    'string',
                    'max:32',
                    'distinct',
                ],

                'include_contact_ids' => ['sometimes', 'array'],
                'include_contact_ids.*' => [
                    'required',
                    'string',
                    'max:32',
                    'distinct',
                ],

                'exclude_contact_ids' => ['sometimes', 'array'],
                'exclude_contact_ids.*' => [
                    'required',
                    'string',
                    'max:32',
                    'distinct',
                ],
            ]
        );

        if (!$validation['valid']) {
            return $responseService->validationError(
                $validation['errors']
            );
        }

        $categoryCodes = $request->input('category_codes', []);
        $tagCodes = $request->input('tag_codes', []);
        $includeContactCodes = $request->input('include_contact_ids', []);
        $excludeContactCodes = $request->input('exclude_contact_ids', []);

        // A contact cannot be both manually included and excluded.
        if (array_intersect($includeContactCodes, $excludeContactCodes)) {
            return $responseService->error(105, 422);
        }

        $contactCodes = array_values(array_unique(array_merge(
            $includeContactCodes,
            $excludeContactCodes
        )));

        return DB::transaction(function () use (
            $runId,
            $accountId,
            $categoryCodes,
            $tagCodes,
            $includeContactCodes,
            $excludeContactCodes,
            $contactCodes,
            $responseService
        ) {

            // Lock the campaign run to prevent concurrent execution changes.
            $run = EmailCampaignRun::query()
                ->whereHas('emailCampaign', function ($query) use ($accountId) {
                    $query->where('customer_account_id', $accountId);
                })
                ->lockForUpdate()
                ->find($runId);

            if (!$run) {
                return $responseService->error(403, 404);
            }

            // Recheck editability while holding the database lock.
            if (
                !in_array($run->status, [
                    EmailCampaignRun::STATUS_QUEUED,
                    EmailCampaignRun::STATUS_SCHEDULED,
                ], true)
                || $run->started_at !== null
                || $run->recipients_frozen_at !== null
            ) {
                return $responseService->error(702, 403);
            }

            // Lock and verify active categories belonging to this account.
            $categoryIds = ContactCategory::query()
                ->where('customer_account_id', $accountId)
                ->whereIn('category_code', $categoryCodes)
                ->lockForUpdate()
                ->pluck('id')
                ->all();

            if (count($categoryIds) !== count($categoryCodes)) {
                return $responseService->error(1209, 404);
            }

            // Lock and verify active tags belonging to this account.
            $tagIds = ContactTag::query()
                ->where('customer_account_id', $accountId)
                ->whereIn('tag_code', $tagCodes)
                ->lockForUpdate()
                ->pluck('id')
                ->all();

            if (count($tagIds) !== count($tagCodes)) {
                return $responseService->error(1229, 404);
            }

            // Lock and verify active contacts belonging to this account.
            $contacts = Contact::query()
                ->where('customer_account_id', $accountId)
                ->whereIn('contact_id', $contactCodes)
                ->lockForUpdate()
                ->get();

            if ($contacts->count() !== count($contactCodes)) {
                return $responseService->error(403, 404);
            }

            // Replace the complete audience configuration.
            $run->audienceSources()->delete();
            $run->audienceContacts()->delete();

            foreach ($categoryIds as $categoryId) {
                $run->audienceSources()->create([
                    'contact_category_id' => $categoryId,
                    'contact_tag_id' => null,
                ]);
            }

            foreach ($tagIds as $tagId) {
                $run->audienceSources()->create([
                    'contact_category_id' => null,
                    'contact_tag_id' => $tagId,
                ]);
            }

            $contactLookup = $contacts->keyBy('contact_id');

            foreach ($includeContactCodes as $contactCode) {
                $contact = $contactLookup->get($contactCode);

                $run->audienceContacts()->create([
                    'contact_id' => $contact->id,
                    'action' => EmailCampaignAudienceContact::ACTION_INCLUDE,
                ]);
            }

            foreach ($excludeContactCodes as $contactCode) {
                $contact = $contactLookup->get($contactCode);

                $run->audienceContacts()->create([
                    'contact_id' => $contact->id,
                    'action' => EmailCampaignAudienceContact::ACTION_EXCLUDE,
                ]);
            }
            // Explicitly saving the audience completes the required review.
            $run->audience_review_required_at = null;
            $run->save();
            return $responseService->success(1004, [
                'run_id' => $run->id,
            ]);

        }, 3);
    }


    /**
     * Find a campaign run belonging to the authenticated company.
     */
    private function findAccountRun(
        int $runId,
        int $accountId
    ): ?EmailCampaignRun {

        return EmailCampaignRun::query()
            ->whereHas('emailCampaign', function ($query) use ($accountId) {
                $query->where('customer_account_id', $accountId);
            })
            ->find($runId);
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
