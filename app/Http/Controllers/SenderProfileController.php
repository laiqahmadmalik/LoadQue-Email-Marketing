<?php

namespace App\Http\Controllers;

use App\Mail\VerifyReplyToEmail;
use App\Models\SenderProfile;
use App\Rules\ValidationRules;
use App\Services\ApplicationResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class SenderProfileController extends Controller
{
    /**
     * Get the sender profile belonging to the user's company account.
     */
    private function companySenderProfile(Request $request): ?SenderProfile
    {
        $user = $request->user();

        abort_unless(
            $user && $user->customer_account_id !== null,
            403
        );

        abort_unless(
            $user->isCompanyOwner()
            || $user->isCompanyAdmin()
            || $user->isCustomerEmployee(),
            403
        );

        return $user->customerAccount?->senderProfiles()->first();
    }

    /**
     * Only the company owner and company admin can change sender settings.
     */
    private function authorizeSenderProfileManagement(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user
            && ($user->isCompanyOwner() || $user->isCompanyAdmin()),
            403
        );
    }

    public function show(Request $request): View
    {
        $senderProfile = $this->companySenderProfile($request);

        return view(
            'sender-profile.sender-profile',
            compact('senderProfile')
        );
    }

    public function edit(Request $request): View
    {
        $this->authorizeSenderProfileManagement($request);

        $senderProfile = $this->companySenderProfile($request);

        abort_if(!$senderProfile, 404);

        return view(
            'sender-profile.edit-profile',
            compact('senderProfile')
        );
    }

    public function update(
        Request $request,
        ApplicationResponseService $responseService
    ): JsonResponse {

        $this->authorizeSenderProfileManagement($request);

        $senderProfile = $this->companySenderProfile($request);

        abort_if(!$senderProfile, 404);

        $validation = ValidationRules::validate(
            $request->all(),
            [
                'sender_name' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'reply_to_email' => ValidationRules::email(true),
            ]
        );

        if (!$validation['valid']) {
            return $responseService->validationError(
                $validation['errors']
            );
        }

        $validated = $request->only([
            'sender_name',
            'reply_to_email',
        ]);

        $replyToEmailChanged =
            strtolower(trim($senderProfile->reply_to_email)) !==
            strtolower(trim($validated['reply_to_email']));

        if ($replyToEmailChanged) {
            $senderProfile->reply_to_verified_at = null;
        }

        $senderProfile->sender_name = $validated['sender_name'];
        $senderProfile->reply_to_email = $validated['reply_to_email'];

        $senderProfile->save();

        if ($replyToEmailChanged) {
            $verificationUrl = URL::temporarySignedRoute(
                'sender-profile.verify',
                now()->addMinutes(60),
                [
                    'senderProfile' => $senderProfile->id,
                    'email' => sha1($senderProfile->reply_to_email),
                ]
            );

            Mail::to($senderProfile->reply_to_email)->send(
                new VerifyReplyToEmail(
                    $senderProfile->sender_name,
                    $verificationUrl
                )
            );
        }

        return $responseService->success(
            1004,
            $senderProfile
        );
    }

    public function verifyReplyToEmail(
        Request $request,
        SenderProfile $senderProfile
    ): View|\Illuminate\Http\RedirectResponse {

        $user = $request->user();

        abort_unless(
            $user
            && $user->customer_account_id !== null
            && (int) $user->customer_account_id ===
                (int) $senderProfile->customer_account_id
            && ($user->isCompanyOwner() || $user->isCompanyAdmin()),
            403
        );

        abort_unless(
            hash_equals(
                sha1($senderProfile->reply_to_email),
                (string) $request->query('email')
            ),
            403
        );

        $senderProfile->reply_to_verified_at = now();
        $senderProfile->save();

        return redirect()
            ->route('sender-profile.show')
            ->with('status', 'Your Reply-To email has been verified successfully.');
    }
}
