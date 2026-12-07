<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\EmailCampaignAttachment;
use App\Http\Controllers\Controller;
use App\Models\EmailCampaign;
use App\Services\ApplicationResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EmailCampaignAttachmentController extends Controller
{
    private const MAX_ATTACHMENTS = 5;
    private const MAX_FILE_SIZE = 10 * 1024 * 1024;
    private const MAX_TOTAL_SIZE = 20 * 1024 * 1024;

    private const ALLOWED_MIMES = [
        'pdf',
        'doc',
        'docx',
        'xls',
        'xlsx',
        'csv',
        'txt',
        'png',
        'jpg',
        'jpeg',
        'gif',
        'webp',
    ];

    public function __construct(
        protected ApplicationResponseService $responseService
    ) {
    }

    /**
     * List attachments belonging to a draft campaign.
     */
    public function index(
        Request $request,
        int $campaignId
    ): JsonResponse {
        $campaign = $this->findCampaign($request, $campaignId);

        if ($campaign instanceof JsonResponse) {
            return $campaign;
        }

        $attachments = $campaign->attachments()
            ->orderByDesc('id')
            ->get()
            ->map(fn ($attachment) => $this->attachmentData($attachment));

        return response()->json([
            'success' => true,
            'messages' => [],
            'data' => $attachments,
        ]);
    }

    /**
     * Upload an attachment to a draft campaign.
     */
    public function store(
        Request $request,
        int $campaignId
    ): JsonResponse {
        $campaign = $this->findCampaign($request, $campaignId);

        if ($campaign instanceof JsonResponse) {
            return $campaign;
        }

        $file = $request->file('file');

        if (!$file || !$file->isValid()) {
            return $this->responseService->error(1125, 422);
        }

        if ($campaign->attachments()->count() >= self::MAX_ATTACHMENTS) {
            return $this->responseService->error(1126, 422);
        }

        if ($file->getSize() > self::MAX_FILE_SIZE) {
            return $this->responseService->error(1127, 422);
        }

        $currentTotalSize = (int) $campaign->attachments()->sum('size');

        if (($currentTotalSize + $file->getSize()) > self::MAX_TOTAL_SIZE) {
            return $this->responseService->error(1128, 422);
        }

        $extension = strtolower($file->getClientOriginalExtension());

        $mime = $file->getMimeType();

        $allowedMimeTypes = [
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword', 'application/octet-stream'],
            'docx' => [
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/zip',
                'application/octet-stream',
            ],
            'xls' => [
                'application/vnd.ms-excel',
                'application/octet-stream',
            ],
            'xlsx' => [
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/zip',
                'application/octet-stream',
            ],
            'csv' => ['text/csv', 'text/plain', 'application/csv'],
            'txt' => ['text/plain'],
            'png' => ['image/png'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
        ];

        if (
            !in_array($extension, self::ALLOWED_MIMES, true) ||
            !in_array($mime, $allowedMimeTypes[$extension] ?? [], true)
        ) {
            return $this->responseService->error(1129, 422);
        }

        $storedName = Str::uuid()->toString() . '.' . $extension;

        $path = null;

        try {
            $path = $file->storeAs(
                "campaign-attachments/{$campaign->id}",
                $storedName,
                'local'
            );

            if (!$path) {
                return $this->responseService->error(1122, 500);
            }

            $attachment = $campaign->attachments()->create([
                'uploaded_by' => $request->user()->id,
                'original_name' => $file->getClientOriginalName(),
                'stored_name' => $storedName,
                'disk' => 'local',
                'path' => $path,
                'mime_type' => $mime,
                'size' => $file->getSize(),
            ]);
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            report($exception);

            return $this->responseService->error(1122, 500);
        }

        return $this->responseService->success(
            1120,
            $this->attachmentData($attachment),
            201
        );
    }

    /**
     * Delete an attachment from a draft campaign.
     */
    public function destroy(
        Request $request,
        int $campaignId,
        int $attachmentId
    ): JsonResponse {
        $campaign = $this->findCampaign($request, $campaignId);

        if ($campaign instanceof JsonResponse) {
            return $campaign;
        }

        $attachment = EmailCampaignAttachment::query()
            ->where('email_campaign_id', $campaign->id)
            ->find($attachmentId);

        if (!$attachment) {
            return $this->responseService->error(1124, 404);
        }

        try {
            $deleted = Storage::disk($attachment->disk)->delete($attachment->path);

            if (!$deleted) {
                return $this->responseService->error(1123, 500);
            }

            $attachment->delete();
        } catch (\Throwable $exception) {
            report($exception);

            return $this->responseService->error(1123, 500);
        }

        return $this->responseService->success(
            1121,
            ['id' => $attachmentId]
        );
    }

    /**
     * Return safe attachment fields for API responses.
     */
    private function attachmentData(
        EmailCampaignAttachment $attachment
    ): array {
        return [
            'id' => $attachment->id,
            'original_name' => $attachment->original_name,
            'mime_type' => $attachment->mime_type,
            'size' => $attachment->size,
            'created_at' => $attachment->created_at,
        ];
    }

    /**
     * Find a draft campaign belonging to the authenticated
     * user's customer account.
     */
    private function findCampaign(
        Request $request,
        int $campaignId
    ): EmailCampaign|JsonResponse {
        $accountId = $request->user()?->customer_account_id;

        if (!$accountId) {
            return $this->responseService->error(701, 403);
        }

        $campaign = EmailCampaign::query()
            ->where('customer_account_id', $accountId)
            ->where('status', 'draft')
            ->find($campaignId);

        if (!$campaign) {
            return $this->responseService->error(403, 404);
        }

        return $campaign;
    }
}
