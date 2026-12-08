<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\ContactCategory;
use App\Rules\ValidationRules;
use App\Services\ApplicationResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\Api\V1\ContactCategoryResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Resources\Api\V1\ContactResource;
use App\Models\ContactTag;
use App\Http\Resources\Api\V1\ContactTagResource;

class ContactCategoryController extends Controller
{
    /**
     * List active categories belonging to the authenticated account.
     */
    public function index(Request $request): \Illuminate\Http\Resources\Json\AnonymousResourceCollection
    {
        $accountId = $this->accountId($request);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = ContactCategory::query()
            ->where('customer_account_id', $accountId)
            ->withCount('contacts');

        if (!empty($validated['search'])) {
            $search = trim($validated['search']);

            $query->where('name', 'LIKE', "%{$search}%");
        }

        $categories = $query
            ->orderBy('name')
            ->paginate($validated['per_page'] ?? 25);

        return ContactCategoryResource::collection($categories);
    }

    /**
     * Display one active category belonging to the authenticated account.
     */
    public function show(
        Request $request,
        string $code,
        ApplicationResponseService $responseService
    ): JsonResponse {

        $category = ContactCategory::query()
            ->where('customer_account_id', $this->accountId($request))
            ->where('category_code', $code)
            ->first();

        if (!$category) {
            return $responseService->error(1209, 404);
        }

        return response()->json([
            'data' => (new ContactCategoryResource($category))->resolve($request),
        ]);
    }

    /**
     * List contacts assigned to a category.
     * Results are restricted to the authenticated customer's account.
     */
    public function contacts(
        Request $request,
        string $code
    ): AnonymousResourceCollection {

        $accountId = $this->accountId($request);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'tag_code' => ['nullable', 'string', 'max:32'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $category = ContactCategory::query()
            ->where('customer_account_id', $accountId)
            ->where('category_code', $code)
            ->firstOrFail();

        $selectedTag = null;

        if (!empty($validated['tag_code'])) {
            $selectedTag = ContactTag::query()
                ->where('customer_account_id', $accountId)
                ->where('tag_code', $validated['tag_code'])
                ->firstOrFail();
        }

        $query = Contact::query()
            ->with(['categories', 'tags'])
            ->where('customer_account_id', $accountId)
            ->whereHas('categories', function ($categoryQuery) use ($category) {
                $categoryQuery->where(
                    'contact_categories.id',
                    $category->id
                );
            });

            if ($selectedTag) {
                $query->whereHas('tags', function ($tagQuery) use ($selectedTag) {
                    $tagQuery->where(
                        'contact_tags.id',
                        $selectedTag->id
                    );
                });
            }

        if (!empty($validated['search'])) {
            $search = trim($validated['search']);

            $query->where(function ($q) use ($search) {
                $q->where('brokerage_name', 'LIKE', "%{$search}%")
                    ->orWhere('contact', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('cell_phone', 'LIKE', "%{$search}%");
            });
        }

        $query->orderBy('brokerage_name')
            ->orderBy('id');

        return ContactResource::collection(
            $query->paginate($validated['per_page'] ?? 25)
        );
    }

    /**
     * List distinct tags used by contacts assigned to a category.
     */
    public function tags(
        Request $request,
        string $code
    ): JsonResponse {

        $accountId = $this->accountId($request);

        $category = ContactCategory::query()
            ->where('customer_account_id', $accountId)
            ->where('category_code', $code)
            ->firstOrFail();

        $tags = ContactTag::query()
            ->where('customer_account_id', $accountId)
            ->whereHas('contacts', function ($contactQuery) use ($category, $accountId) {
                $contactQuery
                    ->where('contacts.customer_account_id', $accountId)
                    ->whereHas('categories', function ($categoryQuery) use ($category) {
                        $categoryQuery->where(
                            'contact_categories.id',
                            $category->id
                        );
                    });
            })
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => ContactTagResource::collection($tags),
        ]);
    }


    /**
     * Create a category.
     * Only Company Owner and Company Admin may create categories.
     */
    public function store(
        Request $request,
        ApplicationResponseService $responseService
    ): JsonResponse {

        $accountId = $this->accountId($request);

        if (!$this->canManageCustomerCategories($request)) {
            return $responseService->error(702, 403);
        }

        $validation = ValidationRules::validate(
            $request->all(),
            [
                'name' => ['required', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:5000'],
            ]
        );

        if (!$validation['valid']) {
            return $responseService->validationError(
                $validation['errors']
            );
        }

        $name = trim($request->input('name'));

        if ($this->activeCategoryNameExists($accountId, $name)) {
            return $responseService->error(1208, 422);
        }

        $category = DB::transaction(function () use (
            $accountId,
            $name,
            $request
        ) {
            $category = new ContactCategory();

            $category->customer_account_id = $accountId;
            $category->name = $name;
            $category->description = $request->input('description');

            $category->save();

            return $category;
        });

        return $responseService->success(
            1201,
            (new ContactCategoryResource($category))->resolve($request),
            201
        );
    }

    /**
     * Update a category.
     * Only Company Owner and Company Admin may update categories.
     */
    public function update(
        Request $request,
        string $code,
        ApplicationResponseService $responseService
    ): JsonResponse {

        if (!$this->canManageCustomerCategories($request)) {
            return $responseService->error(702, 403);
        }

        $category = ContactCategory::query()
            ->where('customer_account_id', $this->accountId($request))
            ->where('category_code', $code)
            ->first();

        if (!$category) {
            return $responseService->error(1209, 404);
        }

        $validation = ValidationRules::validate(
            $request->all(),
            [
                'name' => ['sometimes', 'required', 'string', 'max:255'],
                'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            ]
        );

        if (!$validation['valid']) {
            return $responseService->validationError(
                $validation['errors']
            );
        }

        if (!$request->exists('name') && !$request->exists('description')) {
            return $responseService->error(1210, 422);
        }

        $name = $request->exists('name')
            ? trim($request->input('name'))
            : $category->name;

        if ($this->activeCategoryNameExists(
            $category->customer_account_id,
            $name,
            $category->id
        )) {
            return $responseService->error(1208, 422);
        }

        DB::transaction(function () use ($category, $name, $request) {
            $category->name = $name;

            if ($request->exists('description')) {
                $category->description = $request->input('description');
            }

            $category->save();
        });

        return $responseService->success(
            1202,
            (new ContactCategoryResource($category->fresh()))->resolve($request)
        );
    }

    /**
     * Soft-delete a category.
     * Only Company Owner and Company Admin may delete categories.
     * Assignments are deliberately preserved.
     */
    public function destroy(
        Request $request,
        string $code,
        ApplicationResponseService $responseService
    ): JsonResponse {

        if (!$this->canManageCustomerCategories($request)) {
            return $responseService->error(702, 403);
        }

        $category = ContactCategory::query()
            ->where('customer_account_id', $this->accountId($request))
            ->where('category_code', $code)
            ->first();

        if (!$category) {
            return $responseService->error(1209, 404);
        }
        /*
        DB::transaction(function () use ($category) {
            $category->delete();
        });
        */

        $accountId = $this->accountId($request);

        DB::transaction(function () use ($category, $accountId) {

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
                    'email_campaign_audience_sources.contact_category_id',
                    $category->id
                )
                ->pluck('email_campaign_runs.id')
                ->all();

            // Update the runs after the SELECT has completed.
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

            $category->delete();
        });



        return $responseService->success(
            1203,
            ['category_code' => $category->category_code]
        );
    }

    /**
     * Retrieve deleted categories across all customer accounts.
     * Platform Admin and Super Admin only.
     */
    public function deleted(
        Request $request,
        ApplicationResponseService $responseService
    ): JsonResponse {

        if (!$request->user()?->hasPlatformAccess()) {
            return $responseService->error(702, 403);
        }

        $categories = ContactCategory::onlyTrashed()
            ->with('customerAccount:id,account_name,customer_code')
            ->orderByDesc('deleted_at')
            ->paginate(25);

        $categories->getCollection()->transform(
            fn (ContactCategory $category) => [
                ...$this->categoryData($category),
                'customer_account' => [
                    'customer_code' => $category->customerAccount?->customer_code,
                    'account_name' => $category->customerAccount?->account_name,
                ],
                'deleted_at' => $category->deleted_at,
            ]
        );

        return response()->json(['data' => $categories]);
    }

    /**
     * Restore a deleted category.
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

        $category = ContactCategory::onlyTrashed()
            ->where('category_code', $code)
            ->first();

        if (!$category) {
            return $responseService->error(1209, 404);
        }

        // Do not restore if another active category uses the same name.
        if ($this->activeCategoryNameExists(
            $category->customer_account_id,
            $category->name
        )) {
            return $responseService->error(1208, 422);
        }

        DB::transaction(function () use ($category) {
            $category->restore();
        });

        return $responseService->success(
            1204,
            $this->categoryData($category->fresh())
        );
    }

    /**
     * Permanently delete a deleted category.
     * Platform Admin and Super Admin only.
     */
    public function forceDestroy(
        Request $request,
        string $code,
        ApplicationResponseService $responseService
    ): JsonResponse {

        if (!$request->user()?->hasPlatformAccess()) {
            return $responseService->error(702, 403);
        }

        $category = ContactCategory::onlyTrashed()
            ->where('category_code', $code)
            ->first();

        if (!$category) {
            return $responseService->error(1209, 404);
        }

        DB::transaction(function () use ($category) {
            // Permanently removes the category.
            // Its assignment rows are removed by the foreign key cascade.
            $category->forceDelete();
        });

        return $responseService->success(
            1205,
            ['category_code' => $code]
        );
    }

    /**
     * Assign one or more categories to a contact.
     * All authenticated customer employees may assign categories.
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
                'category_codes' => ['required', 'array', 'min:1'],
                'category_codes.*' => [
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

        $codes = $request->input('category_codes');

        $categories = ContactCategory::query()
            ->where('customer_account_id', $accountId)
            ->whereIn('category_code', $codes)
            ->get();

        if ($categories->count() !== count($codes)) {
            return $responseService->error(1209, 404);
        }

        DB::transaction(function () use ($contact, $categories) {
            $assignments = [];

            foreach ($categories as $category) {
                $assignments[$category->id] = [
                    'created_at' => now(),
                ];
            }

            $contact->categories()->syncWithoutDetaching($assignments);
        });

        return $responseService->success(
            1206,
            [
                'contact_id' => $contact->contact_id,
                'category_codes' => $categories
                    ->pluck('category_code')
                    ->values(),
            ]
        );
    }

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

        $category = ContactCategory::query()
            ->where('customer_account_id', $accountId)
            ->where('category_code', $code)
            ->first();

        if (!$category) {
            return $responseService->error(1209, 404);
        }

        $assigned = $contact->categories()
            ->where('contact_categories.id', $category->id)
            ->exists();

        if (!$assigned) {
            return $responseService->error(1209, 404);
        }

        DB::transaction(function () use ($contact, $category) {
            $contact->categories()->detach($category->id);
        });

        return $responseService->success(
            1207,
            [
                'contact_id' => $contact->contact_id,
                'category_code' => $category->category_code,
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
     * Company Owner/Admin category management permission.
     */
    private function canManageCustomerCategories(Request $request): bool
    {
        $user = $request->user();

        return $user && (
            $user->isCompanyOwner() ||
            $user->isCompanyAdmin()
        );
    }

    /**
     * Check whether an active category name already exists in an account.
     */
    private function activeCategoryNameExists(
        int $accountId,
        string $name,
        ?int $ignoreId = null
    ): bool {

        $query = ContactCategory::query()
            ->where('customer_account_id', $accountId)
            ->where('name', $name);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }

    /**
     * Customer-facing category data.
     * Never expose internal database IDs.
     */
    private function categoryData(ContactCategory $category): array
    {
        return [
            'category_code' => $category->category_code,
            'name' => $category->name,
            'description' => $category->description,
            'created_at' => $category->created_at,
            'updated_at' => $category->updated_at,
        ];
    }

    public function assignContacts(
        Request $request,
        string $code,
        ApplicationResponseService $responseService
    ): JsonResponse {
        if ($request->user()?->hasPlatformAccess()) {
            return $responseService->error(702, 403);
        }

        $accountId = $this->accountId($request);

        $validation = ValidationRules::validate(
            $request->all(),
            [
                'contact_ids' => ['required', 'array', 'min:1'],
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

        $category = ContactCategory::query()
            ->where('customer_account_id', $accountId)
            ->where('category_code', $code)
            ->first();

        if (!$category) {
            return $responseService->error(1209, 404);
        }

        $contactCodes = $request->input('contact_ids');

        $contacts = Contact::query()
            ->where('customer_account_id', $accountId)
            ->whereIn('contact_id', $contactCodes)
            ->get();

        if ($contacts->count() !== count($contactCodes)) {
            return $responseService->error(403, 404);
        }

        DB::transaction(function () use ($category, $contacts) {
            $assignments = [];

            foreach ($contacts as $contact) {
                $assignments[$contact->id] = [
                    'created_at' => now(),
                ];
            }

            $category->contacts()->syncWithoutDetaching($assignments);
        });

        return $responseService->success(
            1206,
            [
                'category_code' => $category->category_code,
                'contact_ids' => $contacts
                    ->pluck('contact_id')
                    ->values(),
                'assigned_count' => $contacts->count(),
            ]
        );
    }
    public function availableContacts(
        Request $request,
        string $code
    ): AnonymousResourceCollection {

        $accountId = $this->accountId($request);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $category = ContactCategory::query()
            ->where('customer_account_id', $accountId)
            ->where('category_code', $code)
            ->firstOrFail();

        $query = Contact::query()
            ->with(['categories', 'tags'])
            ->where('customer_account_id', $accountId)
            ->whereDoesntHave('categories', function ($categoryQuery) use ($category) {
                $categoryQuery->where(
                    'contact_categories.id',
                    $category->id
                );
            });

        if (!empty($validated['search'])) {
            $search = trim($validated['search']);

            $query->where(function ($q) use ($search) {
                $q->where('brokerage_name', 'LIKE', "%{$search}%")
                    ->orWhere('contact', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('cell_phone', 'LIKE', "%{$search}%");
            });
        }

        $query->orderBy('brokerage_name')
            ->orderBy('id');

        return ContactResource::collection(
            $query->paginate($validated['per_page'] ?? 25)
        );
    }
}
