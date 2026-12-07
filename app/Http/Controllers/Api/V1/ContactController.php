<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\ContactCategory;
use App\Models\ContactTag;
use App\Http\Resources\Api\V1\ContactResource;
use App\Rules\ValidationRules;
use App\Services\ApplicationResponseService;
use App\Services\ContactDuplicateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactController extends Controller
{
    /**
     * Display contacts belonging only to the authenticated user's account.
     */


    public function index(Request $request): AnonymousResourceCollection
    {
        $accountId = $this->accountId($request);

        $sortableFields = [
            'id',
            'brokerage_name',
            'contact',
            'cell_phone',
            'email',
            'authorizing_authority',
            'address',
            'city',
            'province_state',
            'zip_code',
            'duplicate_status',
            'broker_status',
            'email_status',
            'subscription_status',
            'unsubscribed_at',
            'email_invalid_at',
            'last_delivered_at',
            'status_notes',
            'phone_duplicate_status',
            'possible_duplicate',
            'duplicate_notes',
            'created_at',
            'updated_at',
        ];

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_code' => ['nullable', 'string', 'max:32'],
            'tag_code' => ['nullable', 'string', 'max:32'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort_by' => [
                'nullable',
                'string',
                Rule::in($sortableFields),
            ],
            'sort_direction' => [
                'nullable',
                'string',
                Rule::in(['asc', 'desc']),
            ],
        ]);

        $query = Contact::query()
            ->with(['categories', 'tags'])
            ->where('customer_account_id', $accountId);

        // Category filter
        if (!empty($validated['category_code'])) {
            if ($validated['category_code'] === 'none') {
                $query->whereDoesntHave('categories');
            } else {
                $category = ContactCategory::query()
                    ->where('customer_account_id', $accountId)
                    ->where('category_code', $validated['category_code'])
                    ->firstOrFail();

                $query->whereHas('categories', function ($q) use ($category) {
                    $q->where('contact_categories.id', $category->id);
                });
            }
        }

        // Tag filter
        if (!empty($validated['tag_code'])) {
            if ($validated['tag_code'] === 'none') {
                $query->whereDoesntHave('tags');
            } else {
                $tag = ContactTag::query()
                    ->where('customer_account_id', $accountId)
                    ->where('tag_code', $validated['tag_code'])
                    ->firstOrFail();

                $query->whereHas('tags', function ($q) use ($tag) {
                    $q->where('contact_tags.id', $tag->id);
                });
            }
        }

        // Search
        if (!empty($validated['search'])) {
            $search = trim($validated['search']);

            $query->where(function ($q) use ($search) {
                $q->where('brokerage_name', 'LIKE', "%{$search}%")
                    ->orWhere('contact', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('cell_phone', 'LIKE', "%{$search}%");
            });
        }

        $sortBy = $validated['sort_by'] ?? 'id';
        $sortDirection = $validated['sort_direction'] ?? 'desc';

        $query->orderBy($sortBy, $sortDirection);

        if ($sortBy !== 'id') {
            $query->orderBy('id', 'desc');
        }

        return ContactResource::collection(
            $query->paginate($validated['per_page'] ?? 25)
        );
    }



    /**
     * Display one contact belonging to the authenticated user's account.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $contact = Contact::query()
            ->with(['categories', 'tags'])
            ->where('customer_account_id', $this->accountId($request))
            ->findOrFail($id);

        return response()->json([
            'data' => new ContactResource($contact),
        ]);
    }

    /**
     * Store a new contact in the authenticated user's account.
     */

/**
 * Store a new contact in the authenticated user's account.
 */
    public function store(
        Request $request,
        ContactDuplicateService $duplicateService,
        ApplicationResponseService $responseService
    ): JsonResponse {

        $accountId = $this->accountId($request);

        $validation = ValidationRules::validate(
            $request->all(),
            array_merge(
                $this->contactValidationRules(),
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
                ]
            )
        );

        if (!$validation['valid']) {
            return $responseService->validationError(
                $validation['errors']
            );
        }

        $validated = $request->only($this->contactFields());

        $categoryCodes = $request->input('category_codes', []);
        $tagCodes = $request->input('tag_codes', []);

        $categoryIds = ContactCategory::query()
            ->where('customer_account_id', $accountId)
            ->whereIn('category_code', $categoryCodes)
            ->pluck('id')
            ->all();

        if (count($categoryIds) !== count($categoryCodes)) {
            return $responseService->error(1209, 404);
        }

        $tagIds = ContactTag::query()
            ->where('customer_account_id', $accountId)
            ->whereIn('tag_code', $tagCodes)
            ->pluck('id')
            ->all();

        if (count($tagIds) !== count($tagCodes)) {
            return $responseService->error(1229, 404);
        }

        $contact = $duplicateService->createContact(
            $validated,
            $accountId,
            $categoryIds,
            $tagIds
        );

        $contact->load(['categories', 'tags']);

        return $responseService->success(
            1001,
            new ContactResource($contact),
            201
        );
    }

    /**
     * Update a contact only if it belongs to the authenticated account.
     */
    public function update(
        Request $request,
        int $id,
        ContactDuplicateService $duplicateService,
        ApplicationResponseService $responseService
    ): JsonResponse {

        $accountId = $this->accountId($request);

        $contact = Contact::query()
            ->where('customer_account_id', $accountId)
            ->findOrFail($id);

        $validation = ValidationRules::validate(
            $request->all(),
            array_merge(
                $this->contactValidationRules(),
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
                ]
            )
        );

        if (!$validation['valid']) {
            return $responseService->validationError(
                $validation['errors']
            );
        }

        $validated = $request->only($this->contactFields());

        // Preserve existing assignments if the fields are omitted.
        $categoryIds = null;
        $tagIds = null;

        if ($request->exists('category_codes')) {
            $categoryCodes = $request->input('category_codes', []);

            $categoryIds = ContactCategory::query()
                ->where('customer_account_id', $accountId)
                ->whereIn('category_code', $categoryCodes)
                ->pluck('id')
                ->all();

            if (count($categoryIds) !== count($categoryCodes)) {
                return $responseService->error(1209, 404);
            }
        }

        if ($request->exists('tag_codes')) {
            $tagCodes = $request->input('tag_codes', []);

            $tagIds = ContactTag::query()
                ->where('customer_account_id', $accountId)
                ->whereIn('tag_code', $tagCodes)
                ->pluck('id')
                ->all();

            if (count($tagIds) !== count($tagCodes)) {
                return $responseService->error(1229, 404);
            }
        }

        // Preserve assignments when their fields were not submitted.
        $categoryIds ??= $contact->categories()
            ->pluck('contact_categories.id')
            ->all();

        $tagIds ??= $contact->tags()
            ->pluck('contact_tags.id')
            ->all();

        $contact = $duplicateService->updateContact(
            $contact,
            $validated,
            $categoryIds,
            $tagIds
        );

        $contact->load(['categories', 'tags']);

        return $responseService->success(
            1002,
            new ContactResource($contact)
        );
    }



    /**
     * Soft delete a contact belonging to the authenticated account.
     */
    public function destroy(
        Request $request,
        int $id,
        ApplicationResponseService $responseService
    ): JsonResponse {

        $contact = Contact::query()
            ->where('customer_account_id', $this->accountId($request))
            ->findOrFail($id);

        $contact->delete();

        return $responseService->success(
            1003,
            [
                'id' => $contact->id,
                'contact_id' => $contact->contact_id,
                'deleted_at' => $contact->deleted_at,
            ]
        );
    }

    /**
     * Display deleted contacts (account owner/admin only).
     */
    public function deleted(Request $request): AnonymousResourceCollection
    {
        $this->authorizeContactAdministration($request);

        $accountId = $this->accountId($request);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Contact::onlyTrashed()
            ->where('contacts.customer_account_id', $accountId)
            ->leftJoin('users', 'contacts.deleted_by', '=', 'users.id')
            ->select('contacts.*', 'users.name as deleted_by_name');

        if (!empty($validated['search'])) {
            $search = trim($validated['search']);

            $query->where(function ($q) use ($search) {
                $q->where('contacts.brokerage_name', 'LIKE', "%{$search}%")
                    ->orWhere('contacts.contact', 'LIKE', "%{$search}%")
                    ->orWhere('contacts.email', 'LIKE', "%{$search}%")
                    ->orWhere('contacts.cell_phone', 'LIKE', "%{$search}%")
                    ->orWhere('contacts.contact_id', 'LIKE', "%{$search}%");
            });
        }

        $contacts = $query
            ->orderByDesc('contacts.deleted_at')
            ->paginate($validated['per_page'] ?? 25);

        return ContactResource::collection($contacts);
    }

    /**
     * Restore a deleted contact (account owner/admin only).
     */
    public function restore(
        Request $request,
        int $id,
        ApplicationResponseService $responseService
    ): JsonResponse {

        $this->authorizeContactAdministration($request);

        $contact = Contact::onlyTrashed()
            ->where('customer_account_id', $this->accountId($request))
            ->findOrFail($id);

        $contact->restore();

        return $responseService->success(
            1005,
            [
                'id' => $contact->id,
                'contact_id' => $contact->contact_id,
                'brokerage_name' => $contact->brokerage_name,
            ]
        );
    }

    /**
     * Permanently delete a deleted contact (account owner/admin only).
     */
    public function forceDestroy(
        Request $request,
        int $id,
        ApplicationResponseService $responseService
    ): JsonResponse {

        $this->authorizeContactAdministration($request);

        $contact = Contact::onlyTrashed()
            ->where('customer_account_id', $this->accountId($request))
            ->findOrFail($id);

        $contactDetails = [
            'id' => $contact->id,
            'contact_id' => $contact->contact_id,
            'brokerage_name' => $contact->brokerage_name,
        ];

        $contact->forceDelete();

        return $responseService->success(
            1006,
            $contactDetails
        );
    }

    /**
     * Get the authenticated user's customer account ID.
     *
     * Never accept this ID from a request parameter or form field.
     */
    private function accountId(Request $request): int
    {
        $accountId = $request->user()?->customer_account_id;

        abort_unless($accountId, 403, 'Customer account access is required.');

        return (int) $accountId;
    }

    /**
     * Restrict deleted-contact administration to account owners/admins.
     */
    private function authorizeContactAdministration(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user && (
                $user->isCompanyOwner() ||
                $user->isCompanyAdmin()
            ),
            403
        );
    }

    /**
     * Shared contact validation rules.
     */
    private function contactValidationRules(): array
    {
        return [
            'brokerage_name' => [
                'required',
                'string',
                'max:255',
            ],

            'contact' => [
                'nullable',
                'string',
                'max:255',
            ],

            'cell_phone' => ValidationRules::phone(false),

            'email' => ValidationRules::email(false),

            'authorizing_authority' => [
                'nullable',
                'string',
                'max:255',
            ],

            'address' => [
                'nullable',
                'string',
                'max:255',
            ],

            'city' => [
                'nullable',
                'string',
                'max:255',
            ],

            'province_state' => [
                'nullable',
                'string',
                'max:255',
            ],

            'zip_code' => [
                'nullable',
                'string',
                'max:50',
            ],
        ];
    }

    /**
     * Fields allowed when creating or updating contacts.
     *
     * customer_account_id is deliberately excluded.
     */
    private function contactFields(): array
    {
        return [
            'brokerage_name',
            'contact',
            'authorizing_authority',
            'email',
            'cell_phone',
            'address',
            'city',
            'province_state',
            'zip_code',
        ];
    }
}
