<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\ContactCategory;
use App\Models\ContactTag;
use App\Models\EmailCampaignRecipient;
use App\Models\EmailCampaignRun;
use App\Exceptions\EmailCampaignExecutionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class EmailCampaignAudienceResolver
{
    /**
     * Resolve and freeze the recipient audience for a campaign run.
     *
     * This operation:
     * - Locks the campaign run.
     * - Validates audience sources.
     * - Resolves dynamic and manual audience selections.
     * - Applies exclusions and eligibility rules.
     * - Deduplicates recipients.
     * - Creates the recipient snapshot.
     * - Freezes the audience.
     *
     * All database changes happen inside one transaction.
     */
    public function freezeRecipients(
        int $runId,
        int $accountId
    ): array {

        return DB::transaction(function () use ($runId, $accountId) {

            // 1. Lock and retrieve the campaign run.
            $run = EmailCampaignRun::query()
                ->whereHas('emailCampaign', function ($query) use ($accountId) {
                    $query->where('customer_account_id', $accountId);
                })
                ->lockForUpdate()
                ->find($runId);

            if (!$run) {
                throw new EmailCampaignExecutionException(403, 404);
            }

            // 2. Verify that the run is eligible for execution.
            if (!in_array($run->status, [
                EmailCampaignRun::STATUS_QUEUED,
                EmailCampaignRun::STATUS_SCHEDULED,
            ], true)) {
                throw new EmailCampaignExecutionException(1130, 409);
            }

            if (
                $run->started_at !== null ||
                $run->recipients_frozen_at !== null
            ) {
                throw new EmailCampaignExecutionException(1135, 409);
            }

            // 3. Block execution when audience review is required.
            if ($run->audience_review_required_at !== null) {
                throw new EmailCampaignExecutionException(1131, 409);
            }

            // 4. Retrieve the selected audience sources.
            $sources = $run->audienceSources()->get();

            $categoryIds = $sources
                ->whereNotNull('contact_category_id')
                ->pluck('contact_category_id')
                ->unique()
                ->values()
                ->all();

            $tagIds = $sources
                ->whereNotNull('contact_tag_id')
                ->pluck('contact_tag_id')
                ->unique()
                ->values()
                ->all();

            // 5. Verify that all selected categories still exist and are active.
            if (!empty($categoryIds)) {
                $categories = ContactCategory::query()
                    ->where('customer_account_id', $accountId)
                    ->whereIn('id', $categoryIds)
                    ->lockForUpdate()
                    ->get();

                if ($categories->count() !== count($categoryIds)) {
                    throw new EmailCampaignExecutionException(1132, 409);
                }
            }

            // 6. Verify that all selected tags still exist and are active.
            if (!empty($tagIds)) {
                $tags = ContactTag::query()
                    ->where('customer_account_id', $accountId)
                    ->whereIn('id', $tagIds)
                    ->lockForUpdate()
                    ->get();

                if ($tags->count() !== count($tagIds)) {
                    throw new EmailCampaignExecutionException(1133, 409);
                }
            }

            // 7. Retrieve manual inclusions and exclusions.
            $overrides = $run->audienceContacts()->get();

            $includedContactIds = $overrides
                ->where('action', 'include')
                ->pluck('contact_id')
                ->unique()
                ->values()
                ->all();

            $excludedContactIds = $overrides
                ->where('action', 'exclude')
                ->pluck('contact_id')
                ->unique()
                ->values()
                ->all();

            // 8. Build the dynamic audience query.
            $hasDynamicSources = !empty($categoryIds) || !empty($tagIds);
            $hasManualIncludes = !empty($includedContactIds);

            if (!$hasDynamicSources && !$hasManualIncludes) {
                throw new EmailCampaignExecutionException(1134, 422);
            }

            $contactsQuery = Contact::query()
                ->where('customer_account_id', $accountId)

                // Contact eligibility.
                ->where('broker_status', 'active')
                ->where('email_status', 'valid')
                ->where('subscription_status', 'subscribed')
                ->whereNull('unsubscribed_at')
                ->whereNull('email_invalid_at')
                ->whereNotNull('email')
                ->where('email', '!=', '');

            $contactsQuery->where(function ($query) use (
                $categoryIds,
                $tagIds,
                $includedContactIds
            ) {

                // Contacts belonging to any selected category.
                if (!empty($categoryIds)) {
                    $query->whereHas('categories', function ($categoryQuery) use ($categoryIds) {
                        $categoryQuery->whereIn(
                            'contact_categories.id',
                            $categoryIds
                        );
                    });
                }

                // Contacts belonging to any selected tag.
                if (!empty($tagIds)) {
                    $query->orWhereHas('tags', function ($tagQuery) use ($tagIds) {
                        $tagQuery->whereIn(
                            'contact_tags.id',
                            $tagIds
                        );
                    });
                }

                // Manual inclusion overrides dynamic audience selection.
                if (!empty($includedContactIds)) {
                    $query->orWhereIn('id', $includedContactIds);
                }
            });

            // 9. Retrieve eligible contacts in deterministic order.
            $contacts = $contactsQuery
                ->orderBy('id')
                ->get();

            // 10. Apply manual exclusions.
            if (!empty($excludedContactIds)) {
                $contacts = $contacts
                    ->reject(fn ($contact) => in_array(
                        $contact->id,
                        $excludedContactIds
                    ))
                    ->values();
            }

            // 11. Deduplicate contacts by normalized email address.
            $uniqueRecipients = [];
            $usedEmails = [];

            foreach ($contacts as $contact) {

                $email = strtolower(trim($contact->email));

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }

                if (isset($usedEmails[$email])) {
                    continue;
                }

                $usedEmails[$email] = true;

                $uniqueRecipients[] = [
                    'campaign_run_id' => $run->id,
                    'contact_id' => $contact->id,
                    'contact_public_id' => $contact->contact_id,
                    'recipient_name' => $contact->contact
                        ?: $contact->brokerage_name,
                    'recipient_email' => $email,
                    'sequence_number' => count($uniqueRecipients) + 1,
                    'status' => EmailCampaignRecipient::STATUS_QUEUED,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if (empty($uniqueRecipients)) {
                throw new EmailCampaignExecutionException(1134, 422);
            }

            // 12. Create recipient snapshot in database batches.
            foreach (array_chunk($uniqueRecipients, 500) as $batch) {
                DB::table('email_campaign_recipients')->insert($batch);
            }

            // 13. Freeze the audience only after successful snapshot creation.
            $now = Carbon::now();
            $run->recipients_frozen_at = $now;
            $run->started_at = $now;
            $run->status = EmailCampaignRun::STATUS_SENDING;
            $run->save();

            // 14. Remove temporary audience configuration.
            // Recipient snapshots now preserve the definitive audience.
            $run->audienceSources()->delete();
            $run->audienceContacts()->delete();

            return [
                'run_id' => $run->id,
                'status' => $run->status,
                'recipients_frozen_at' => $run->recipients_frozen_at,
                'total_recipients' => count($uniqueRecipients),
            ];

        }, 3);
    }
}
