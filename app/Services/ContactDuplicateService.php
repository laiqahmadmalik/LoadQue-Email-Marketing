<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\ContactCategory;
use App\Models\ContactTag;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

class ContactDuplicateService
{
    /**
     * Create a contact within a specific customer account.
     */

    public function createContact(
        array $data,
        int $customerAccountId,
        array $categoryIds = [],
        array $tagIds = []
    ): Contact {
        if ($customerAccountId < 1) {
            throw new LogicException('A valid customer account is required.');
        }

        return DB::transaction(function () use (
            $data,
            $customerAccountId,
            $categoryIds,
            $tagIds
        ) {
            $data = array_merge([
                'broker_status' => 'active',
                'email_status' => 'unknown',
                'subscription_status' => 'subscribed',
                'duplicate_status' => 'N',
                'phone_duplicate_status' => 'N',
                'possible_duplicate' => false,
                'duplicate_notes' => null,
            ], $data);

            $data = $this->prepareContactData($data);

            $contact = new Contact($data);

            // Account ownership is assigned by the server.
            $contact->customer_account_id = $customerAccountId;

            $contact->save();

            // Verify selected categories belong to this customer account.
            if (!empty($categoryIds)) {
                $validCategoryIds = ContactCategory::query()
                    ->where('customer_account_id', $customerAccountId)
                    ->whereIn('id', $categoryIds)
                    ->lockForUpdate()
                    ->pluck('id')
                    ->all();

                if (count($validCategoryIds) !== count($categoryIds)) {
                    throw (new ModelNotFoundException())
                        ->setModel(ContactCategory::class);
                }
            }

            // Verify selected tags belong to this customer account.
            if (!empty($tagIds)) {
                $validTagIds = ContactTag::query()
                    ->where('customer_account_id', $customerAccountId)
                    ->whereIn('id', $tagIds)
                    ->lockForUpdate()
                    ->pluck('id')
                    ->all();

                if (count($validTagIds) !== count($tagIds)) {
                    throw (new ModelNotFoundException())
                     ->setModel(ContactTag::class);
                }
            }

            // Assign selected categories.
            if (!empty($categoryIds)) {
                $contact->categories()->sync($categoryIds);
            }

            // Assign selected tags.
            if (!empty($tagIds)) {
                $contact->tags()->sync($tagIds);
            }

            $affectedIds = $this->matchingContactIds($contact);
            $affectedIds->push($contact->id);

            $this->recalculateDuplicates(
                $affectedIds,
                $customerAccountId
            );

            return $contact->fresh();
        });
    }

    /**
     * Update a contact and recalculate duplicates
     * within its existing customer account.
     */
    public function updateContact(
        Contact $contact,
        array $data,
        array $categoryIds = [],
        array $tagIds = []
    ): Contact {
        $customerAccountId = (int) $contact->customer_account_id;

        if ($customerAccountId < 1) {
            throw new LogicException('A valid customer account is required.');
        }

        return DB::transaction(function () use (
            $contact,
            $data,
            $customerAccountId,
            $categoryIds,
            $tagIds
        ) {
            $contact->refresh();

            // Verify selected categories belong to this customer account.
            if (!empty($categoryIds)) {
                $validCategoryIds = ContactCategory::query()
                    ->where('customer_account_id', $customerAccountId)
                    ->whereIn('id', $categoryIds)
                    ->lockForUpdate()
                    ->pluck('id')
                    ->all();

                if (count($validCategoryIds) !== count(array_unique($categoryIds))) {
                    throw (new ModelNotFoundException())
                        ->setModel(ContactCategory::class);
                }
            }

            // Verify selected tags belong to this customer account.
            if (!empty($tagIds)) {
                $validTagIds = ContactTag::query()
                    ->where('customer_account_id', $customerAccountId)
                    ->whereIn('id', $tagIds)
                    ->lockForUpdate()
                    ->pluck('id')
                    ->all();

                if (count($validTagIds) !== count(array_unique($tagIds))) {
                    throw (new ModelNotFoundException())
                        ->setModel(ContactTag::class);
                }
            }

            // Find contacts matching the old information.
            $oldMatchingIds = $this->matchingContactIds($contact);

            // Update contact information.
            $data = $this->prepareContactData($data);

            $contact->update($data);
            $contact->refresh();

            // Synchronize category assignments.
            $contact->categories()->sync($categoryIds);

            // Synchronize tag assignments.
            $contact->tags()->sync($tagIds);

            // Find contacts matching the new information.
            $newMatchingIds = $this->matchingContactIds($contact);

            // Recalculate the edited contact and affected contacts.
            $affectedIds = $oldMatchingIds
                ->merge($newMatchingIds)
                ->push($contact->id)
                ->unique()
                ->values();

            $this->recalculateDuplicates(
                $affectedIds,
                $customerAccountId
            );

            return $contact->fresh();
        });
    }


    /**
     * Normalize submitted contact information.
     */
    private function prepareContactData(array $data): array
    {
        if (array_key_exists('email', $data)) {
            $email = strtolower(trim($data['email'] ?? ''));

            $data['email'] = $email !== '' ? $email : null;
        }

        if (array_key_exists('cell_phone', $data)) {
            $phone = preg_replace('/\D/', '', $data['cell_phone'] ?? '');

            // Remove the North American country code if included.
            if (strlen($phone) === 11 && str_starts_with($phone, '1')) {
                $phone = substr($phone, 1);
            }

            // Save in standard North American format.
            if (strlen($phone) === 10) {
                $data['cell_phone'] = '+1 ' .
                    substr($phone, 0, 3) . '-' .
                    substr($phone, 3, 3) . '-' .
                    substr($phone, 6, 4);
            } else {
                $data['cell_phone'] = null;
            }
        }

        return $data;
    }

    /**
     * Find active contacts matching any duplicate criterion
     * within the same customer account.
     */
    private function matchingContactIds(Contact $contact): Collection
    {
        $email = strtolower(trim($contact->email ?? ''));
        $phone = $this->normalizePhone($contact->cell_phone);
        $contactName = trim($contact->contact ?? '');
        $brokerage = trim($contact->brokerage_name ?? '');
        $postalCode = trim($contact->zip_code ?? '');

        return Contact::query()
            ->where('customer_account_id', $contact->customer_account_id)
            ->where('id', '!=', $contact->id)
            ->where(function ($query) use (
                $email,
                $phone,
                $contactName,
                $brokerage,
                $postalCode
            ) {
                if ($email !== '') {
                    $query->orWhereRaw(
                        'LOWER(TRIM(email)) = ?',
                        [$email]
                    );
                }

                if ($phone !== null) {
                    $query->orWhereRaw(
                        "REGEXP_REPLACE(COALESCE(cell_phone, ''), '[^0-9]', '') = ?",
                        [$phone]
                    );
                }

                if ($contactName !== '') {
                    $query->orWhereRaw(
                        'LOWER(TRIM(contact)) = ?',
                        [Str::lower($contactName)]
                    );
                }

                if ($brokerage !== '' && $postalCode !== '') {
                    $query->orWhere(function ($branchQuery) use (
                        $brokerage,
                        $postalCode
                    ) {
                        $branchQuery
                            ->whereRaw(
                                'LOWER(TRIM(brokerage_name)) = ?',
                                [Str::lower($brokerage)]
                            )
                            ->whereRaw(
                                'LOWER(TRIM(zip_code)) = ?',
                                [Str::lower($postalCode)]
                            );
                    });
                }
            })
            ->pluck('id');
    }

    /**
     * Recalculate duplicate indicators only within one account.
     */
    private function recalculateDuplicates(
        Collection $contactIds,
        int $customerAccountId
    ): void {
        foreach ($contactIds->unique() as $contactId) {

            $contact = Contact::query()
                ->where('customer_account_id', $customerAccountId)
                ->find($contactId);

            if (!$contact) {
                continue;
            }

            $email = strtolower(trim($contact->email ?? ''));
            $phone = $this->normalizePhone($contact->cell_phone);
            $contactName = trim($contact->contact ?? '');
            $brokerage = trim($contact->brokerage_name ?? '');
            $postalCode = trim($contact->zip_code ?? '');

            $contact->duplicate_status = 'N';
            $contact->phone_duplicate_status = 'N';
            $contact->possible_duplicate = false;

            $notes = [];

            // EMAIL DUPLICATE CHECK
            if ($email !== '') {
                $emailExists = Contact::query()
                    ->where('customer_account_id', $customerAccountId)
                    ->where('id', '!=', $contact->id)
                    ->whereRaw(
                        'LOWER(TRIM(email)) = ?',
                        [$email]
                    )
                    ->exists();

                if ($emailExists) {
                    $contact->duplicate_status = 'D';
                }
            }

            // PHONE DUPLICATE CHECK
            if ($phone !== null) {
                $phoneExists = Contact::query()
                    ->where('customer_account_id', $customerAccountId)
                    ->where('id', '!=', $contact->id)
                    ->whereNotNull('cell_phone')
                    ->whereRaw(
                        "REGEXP_REPLACE(cell_phone, '[^0-9]', '') = ?",
                        [$phone]
                    )
                    ->exists();

                if ($phoneExists) {
                    $contact->phone_duplicate_status = 'D';
                    $notes[] = 'Shared phone number';
                }
            }

            // CONTACT NAME DUPLICATE CHECK
            if ($contactName !== '') {
                $nameExists = Contact::query()
                    ->where('customer_account_id', $customerAccountId)
                    ->where('id', '!=', $contact->id)
                    ->whereRaw(
                        'LOWER(TRIM(contact)) = ?',
                        [Str::lower($contactName)]
                    )
                    ->exists();

                if ($nameExists) {
                    $contact->possible_duplicate = true;
                    $notes[] = 'Matching contact name';
                }
            }

            // BROKERAGE + POSTAL CODE CHECK
            if ($brokerage !== '' && $postalCode !== '') {
                $branchExists = Contact::query()
                    ->where('customer_account_id', $customerAccountId)
                    ->where('id', '!=', $contact->id)
                    ->whereRaw(
                        'LOWER(TRIM(brokerage_name)) = ?',
                        [Str::lower($brokerage)]
                    )
                    ->whereRaw(
                        'LOWER(TRIM(zip_code)) = ?',
                        [Str::lower($postalCode)]
                    )
                    ->exists();

                if ($branchExists) {
                    $contact->possible_duplicate = true;
                    $notes[] = 'Matching brokerage and postal code';
                }
            }

            $contact->duplicate_notes = $notes
                ? implode('; ', array_unique($notes))
                : null;

            $contact->save();
        }
    }

    /**
     * Normalize phone numbers to digits only.
     */
    private function normalizePhone(?string $phone): ?string
    {
        if (!$phone) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $phone);

        return $digits !== '' ? $digits : null;
    }
}
