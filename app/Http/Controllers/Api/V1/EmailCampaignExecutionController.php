<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\EmailCampaignExecutionException;
use App\Http\Controllers\Controller;
use App\Services\ApplicationResponseService;
use App\Services\EmailCampaignManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class EmailCampaignExecutionController extends Controller
{
    /**
     * Start execution of a campaign run.
     */
    public function execute(
        Request $request,
        int $runId,
        EmailCampaignManager $campaignManager,
        ApplicationResponseService $responseService
    ): JsonResponse {

        $accountId = $this->accountId($request);

        try {
            $result = $campaignManager->executeRun(
                $runId,
                $accountId
            );

            return $responseService->success(
                1119,
                $result,
                200
            );

        } catch (EmailCampaignExecutionException $exception) {
            return $responseService->error(
                $exception->messageCode,
                $exception->httpStatus
            );

        } catch (Throwable $exception) {
            report($exception);

            return $responseService->error(501, 500);
        }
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