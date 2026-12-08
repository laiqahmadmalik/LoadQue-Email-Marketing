<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\ContactTag;
use App\Rules\ValidationRules;
use App\Services\ApplicationResponseService;
use App\Http\Resources\Api\V1\ContactTagResource;
use App\Http\Resources\Api\V1\ContactResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContactTagController extends Controller
{
    /**
     * List active tags belonging to the authenticated account.
     */
    public function index(Request $request)
    {
        $accountId = $this->accountId($request);

        $validation = ValidationRules::validate(
            $request->all(),
            [
                'search' => ['nullable', 'string', 'max:255'],
                'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            ]
        );

        if (!$validation['valid']) {
            return app(ApplicationResponseService::class)
                ->validationError($validation['errors']);
        }

        $query = ContactTag::query()
            ->where('customer_account_id', $accountId)
            ->withCount('contacts');

        $search = trim($request->input('search', ''));

        if ($search !== '') {
            $query->where('name', 'LIKE', "%{$search}%");
        }

        $tags = $query
            ->orderBy('name')
            ->paginate($request->input('per_page', 25));

        return ContactTagResource::collection($tags);
    }

    /**
     * Display one active tag.
     */
    public function show(
        Request $request,
        string $code,
        ApplicationResponseService $responseService
    ): JsonResponse {
        $tag = ContactTag::query()
            ->where('customer_account_id', $this->accountId($request))
            ->where('tag_code', $code)
            ->first();

        if (!$tag) {
            return $responseService->error(1229, 404);
        }

        return response()->json([
            'data' => (new ContactTagResource($tag))->resolve($request),
        ]);
    }

    /**
     * Create a tag.
     * Only Company Owner and Company Admin may create tags.
     */
    public function store(
        Request $request,
        ApplicationResponseService $responseService
    ): JsonResponse {
        $accountId = $this->accountId($request);

        if (!$this->canManageCustomerTags($request)) {
            return $responseService->error(702, 403);
        }

        $validation = ValidationRules::validate(
            $request->all(),
            [
                'name' => ['required', 'string', 'max:255'],
            ]
        );

        if (!$validation['valid']) {
            return $responseService->validationError(
                $validation['errors']
            );
        }

        $name = trim($request->input('name'));

        if ($this->activeTagNameExists($accountId, $name)) {
            return $responseService->error(1228, 422);
        }

        $tag = DB::transaction(function () use ($accountId, $name) {
            $tag = new ContactTag();
            $tag->customer_account_id = $accountId;
            $tag->name = $name;
            $tag->save();

            return $tag;
        });

        return $responseService->success(
            1221,
            (new ContactTagResource($tag))->resolve($request),
            201
        );
    }

    /**
     * Update a tag.
     * Only Company Owner and Company Admin may update tags.
     */
    public function update(
        Request $request,
        string $code,
        ApplicationResponseService $responseService
    ): JsonResponse {
        if (!$this->canManageCustomerTags($request)) {
            return $responseService->error(702, 403);
        }

        $tag = ContactTag::query()
            ->where('customer_account_id', $this->accountId($request))
            ->where('tag_code', $code)
            ->first();

        if (!$tag) {
            return $responseService->error(1229, 404);
        }

        $validation = ValidationRules::validate(
            $request->all(),
            [
                'name' => ['sometimes', 'required', 'string', 'max:255'],
            ]
        );

        if (!$validation['valid']) {
            return $responseService->validationError(
                $validation['errors']
            );
        }

        if (!$request->exists('name')) {
            return $responseService->error(1230, 422);
        }

        $name = trim($request->input('name'));

        if ($this->activeTagNameExists(
            $tag->customer_account_id,
            $name,
            $tag->id
        )) {
            return $responseService->error(1228, 422);
        }

        DB::transaction(function () use ($tag, $name) {
            $tag->name = $name;
            $tag->save();
        });

        return $responseService->success(
            1222,
            (new ContactTagResource($tag->fresh()))->resolve($request)
        );
    }

    /**
     * Soft-delete a tag.
     * Assignments are deliberately preserved.
     */
    public function destroy(
        Request $request,
        string $code,
        ApplicationResponseService $responseService
    ): JsonResponse {
        if (!$this->canManageCustomerTags($request)) {
            return $responseService->error(702, 403);
        }

        $tag = ContactTag::query()
            ->where('customer_account_id', $this->accountId($request))
            ->where('tag_code', $code)
            ->first();

        if (!$tag) {
            return $responseService->error(1229, 404);
        }
        /*
        DB::transaction(function () use ($tag) {
            $tag->delete();
        });
        */



        $accountId = $this->accountId($request);

        DB::transaction(function () use ($tag, $accountId) {

            // First retrieve affected run IDs in a separate query.
            $runIds = DB::table('email_campaign_audience_sources')
                ->join(
                    'email_campaign_runs',
                    'email_campaign_runs.id',
                    '=',
                    'email_campaign_audience_sources.campaign_run_id'
                )
                ->join(
                    'email_campaigns',
                    'email_campaigns.id',
                    '=',
                    'email_campaign_runs.email_campaign_id'
                )
                ->where('email_campaigns.customer_account_id', $accountId)
                ->where(
                    'email_campaign_audience_sources.contact_tag_id',
                    $tag->id
                )
                ->pluck('email_campaign_runs.id')
                ->all();

            if (!empty($runIds)) {
                DB::table('email_campaign_runs')
                    ->whereIn('id', $runIds)
                    ->whereNull('started_at')
                    ->whereNull('recipients_frozen_at')
                    ->update([
                        'audience_review_required_at' => now(),
                        'updated_at' => now(),
                    ]);
            }

            $tag->delete();
        });


        return $responseService->success(
            1223,
            ['tag_code' => $tag->tag_code]
        );
    }


    /**
     * Retrieve deleted tags.
     *
     * Company Owner/Admin: deleted tags belonging to their own account.
     * Platform Admin/Super Admin: deleted tags across all customer accounts.
     */
    public function deleted(
        Request $request,
        ApplicationResponseService $responseService
    ): JsonResponse {
        $user = $request->user();

        if (!$user) {
            return $responseService->error(702, 403);
        }

        $query = ContactTag::onlyTrashed();

        if ($user->hasPlatformAccess()) {
            // Platform Admin and Super Admin can view all deleted tags.
            $query->with('customerAccount:id,account_name,customer_code');
        } elseif ($this->canManageCustomerTags($request)) {
            // Company Owner/Admin can only view their own account's tags.
            $query->where(
                'customer_account_id',
                $this->accountId($request)
            );
        } else {
            return $responseService->error(702, 403);
        }

        $tags = $query
            ->orderByDesc('deleted_at')
            ->paginate(25);

        $tags->getCollection()->transform(
            function (ContactTag $tag) use ($user) {
                $data = $this->tagData($tag);

                $data['deleted_at'] = $tag->deleted_at;

                if ($user->hasPlatformAccess()) {
                    $data['customer_account'] = [
                        'customer_code' => $tag->customerAccount?->customer_code,
                        'account_name' => $tag->customerAccount?->account_name,
                    ];
                }

                return $data;
            }
        );

        return response()->json(['data' => $tags]);
    }



    /**
     * Restore a deleted tag.
     * Platform Admin and Super Admin only.
     */
    public function restore(
        Request $request,
        string $code,
        ApplicationResponseService $responseService
    ): JsonResponse {
        if (!$request->user()?->hasPlatformAccess()) {
            return $responseService->error(702, 403);
        }

        $tag = ContactTag::onlyTrashed()
            ->where('tag_code', $code)
            ->first();

        if (!$tag) {
            return $responseService->error(1229, 404);
        }

        if ($this->activeTagNameExists(
            $tag->customer_account_id,
            $tag->name
        )) {
            return $responseService->error(1228, 422);
        }

        DB::transaction(function () use ($tag) {
            $tag->restore();
        });

        return $responseService->success(
            1224,
            $this->tagData($tag->fresh())
        );
    }



    /**
     * Permanently delete a soft-deleted tag.
     * Platform Super Admin only.
     */
    public function forceDestroy(
        Request $request,
        string $code,
        ApplicationResponseService $responseService
    ): JsonResponse {
        if (!$request->user()?->isSuperAdmin()) {
            return $responseService->error(702, 403);
        }

        $tag = ContactTag::onlyTrashed()
            ->where('tag_code', $code)
            ->first();

        if (!$tag) {
            return $responseService->error(1229, 404);
        }

        DB::transaction(function () use ($tag) {

            // Explicitly remove all contact assignments first.
            DB::table('contact_tag_assignments')
                ->where('contact_tag_id', $tag->id)
                ->delete();

            // Permanently delete the tag.
            $tag->forceDelete();
        });

        return $responseService->success(
            1225,
            ['tag_code' => $code]
        );
    }

    /**
     * List contacts assigned to a specific tag.
     */
    public function contacts(
        Request $request,
        string $code,
        ApplicationResponseService $responseService
    ) {
        if ($request->user()?->hasPlatformAccess()) {
            return $responseService->error(702, 403);
        }

        $accountId = $this->accountId($request);

        $tag = ContactTag::query()
            ->where('customer_account_id', $accountId)
            ->where('tag_code', $code)
            ->first();

        if (!$tag) {
            return $responseService->error(1229, 404);
        }

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = $tag->contacts()
            ->with(['categories', 'tags'])
            ->where('contacts.customer_account_id', $accountId);

        if (!empty($validated['search'])) {
            $search = trim($validated['search']);

            $query->where(function ($q) use ($search) {
                $q->where('brokerage_name', 'LIKE', "%{$search}%")
                    ->orWhere('contact', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('cell_phone', 'LIKE', "%{$search}%");
            });
        }

        $contacts = $query
            ->orderBy('contacts.id', 'desc')
            ->paginate($validated['per_page'] ?? 25);

        return ContactResource::collection($contacts);
    }

    /**
     * List contacts not yet assigned to a specific tag.
     */
    public function availableContacts(
        Request $request,
        string $code,
        ApplicationResponseService $responseService
    ) {
        if ($request->user()?->hasPlatformAccess()) {
            return $responseService->error(702, 403);
        }

        $accountId = $this->accountId($request);

        $tag = ContactTag::query()
            ->where('customer_account_id', $accountId)
            ->where('tag_code', $code)
            ->first();

        if (!$tag) {
            return $responseService->error(1229, 404);
        }

        $validation = ValidationRules::validate(
            $request->all(),
            [
                'search' => ['nullable', 'string', 'max:255'],
                'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            ]
        );

        if (!$validation['valid']) {
            return $responseService->validationError(
                $validation['errors']
            );
        }

        $query = Contact::query()
            ->where('customer_account_id', $accountId)
            ->whereDoesntHave('tags', function ($q) use ($tag) {
                $q->where('contact_tags.id', $tag->id);
            })
            ->with(['categories', 'tags']);

        $search = trim($request->input('search', ''));

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('brokerage_name', 'LIKE', "%{$search}%")
                    ->orWhere('contact', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('cell_phone', 'LIKE', "%{$search}%");
            });
        }

        $contacts = $query
            ->orderByDesc('id')
            ->paginate($request->input('per_page', 25));

        return ContactResource::collection($contacts);
    }


    /**
     * Assign multiple contacts to a specific tag.
     * Uses public contact IDs in the API.
     */
    public function assignContacts(
        Request $request,
        string $code,
        ApplicationResponseService $responseService
    ): JsonResponse {

        if ($request->user()?->hasPlatformAccess()) {
            return $responseService->error(702, 403);
        }

        $accountId = $this->accountId($request);

        $tag = ContactTag::query()
            ->where('customer_account_id', $accountId)
            ->where('tag_code', $code)
            ->first();

        if (!$tag) {
            return $responseService->error(1229, 404);
        }

        $validation = ValidationRules::validate(
            $request->all(),
            [
                'contact_ids' => ['required', 'array', 'min:1', 'max:1000'],
                'contact_ids.*' => [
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

        // These are public contact IDs, not internal database IDs.
        $contactCodes = $request->input('contact_ids');

        $contacts = Contact::query()
            ->where('customer_account_id', $accountId)
            ->whereIn('contact_id', $contactCodes)
            ->get();

        if ($contacts->count() !== count($contactCodes)) {
            return $responseService->error(403, 404);
        }

        DB::transaction(function () use ($tag, $contacts) {

            $assignments = [];

            foreach ($contacts as $contact) {
                // Internal ID is used only for the database relationship.
                $assignments[$contact->id] = [
                    'created_at' => now(),
                ];
            }

            $tag->contacts()->syncWithoutDetaching($assignments);
        });

        return $responseService->success(
            1231,
            [
                'tag_code' => $tag->tag_code,
                'contact_ids' => $contacts
                    ->pluck('contact_id')
                    ->values(),
                'assigned_count' => $contacts->count(),
            ]
        );
    }


    /**
     * Assign one or more tags to a contact.
     * All authenticated customer employees may assign tags.
     */

    public function assign(
        Request $request,
        string $id,
        ApplicationResponseService $responseService
    ): JsonResponse {
        if ($request->user()?->hasPlatformAccess()) {
            return $responseService->error(702, 403);
        }

        $accountId = $this->accountId($request);

        $validation = ValidationRules::validate(
            $request->all(),
            [
                'tag_codes' => ['required', 'array', 'min:1'],
                'tag_codes.*' => [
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

        $contact = Contact::query()
            ->where('customer_account_id', $accountId)
            ->where('contact_id', $id)
            ->first();

        if (!$contact) {
            return $responseService->error(403, 404);
        }

        $codes = $request->input('tag_codes');

        $tags = ContactTag::query()
            ->where('customer_account_id', $accountId)
            ->whereIn('tag_code', $codes)
            ->get();

        if ($tags->count() !== count($codes)) {
            return $responseService->error(1229, 404);
        }

        DB::transaction(function () use ($contact, $tags) {
            $assignments = [];

            foreach ($tags as $tag) {
                $assignments[$tag->id] = [
                    'created_at' => now(),
                ];
            }

            $contact->tags()->syncWithoutDetaching($assignments);
        });

        return $responseService->success(
            1226,
            [
                'contact_id' => $contact->contact_id,
                'tag_codes' => $tags->pluck('tag_code')->values(),
            ]
        );
    }

    /**
     * Remove one tag assignment from a contact.
     */
    public function remove(
        Request $request,
        string $id,
        string $code,
        ApplicationResponseService $responseService
    ): JsonResponse {
        if ($request->user()?->hasPlatformAccess()) {
            return $responseService->error(702, 403);
        }

        $accountId = $this->accountId($request);

        $contact = Contact::query()
            ->where('customer_account_id', $accountId)
            ->where('contact_id', $id)
            ->first();

        if (!$contact) {
            return $responseService->error(403, 404);
        }

        $tag = ContactTag::query()
            ->where('customer_account_id', $accountId)
            ->where('tag_code', $code)
            ->first();

        if (!$tag) {
            return $responseService->error(1229, 404);
        }

        $assigned = $contact->tags()
            ->where('contact_tags.id', $tag->id)
            ->exists();

        if (!$assigned) {
            return $responseService->error(1229, 404);
        }

        DB::transaction(function () use ($contact, $tag) {
            $contact->tags()->detach($tag->id);
        });

        return $responseService->success(
            1227,
            [
                'contact_id' => $contact->contact_id,
                'tag_code' => $tag->tag_code,
            ]
        );
    }


    /**
     * Get the authenticated customer's account ID.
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

    /**
     * Company Owner/Admin tag management permission.
     */
    private function canManageCustomerTags(Request $request): bool
    {
        $user = $request->user();

        return $user && (
            $user->isCompanyOwner() ||
            $user->isCompanyAdmin()
        );
    }

    /**
     * Check whether an active tag name already exists in an account.
     */
    private function activeTagNameExists(
        int $accountId,
        string $name,
        ?int $ignoreId = null
    ): bool {
        $query = ContactTag::query()
            ->where('customer_account_id', $accountId)
            ->where('name', $name);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }

    /**
     * Customer-facing tag data.
     * Never expose internal database IDs.
     */
    private function tagData(ContactTag $tag): array
    {
        return [
            'tag_code' => $tag->tag_code,
            'name' => $tag->name,
            'created_at' => $tag->created_at,
            'updated_at' => $tag->updated_at,
        ];
    }
}
