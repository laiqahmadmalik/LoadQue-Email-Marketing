<?php

namespace Database\Seeders;

use App\Models\ApplicationMessage;
use Illuminate\Database\Seeder;

class ApplicationMessageSeeder extends Seeder
{
    /**
     * Register LOADQUE's standard application messages.
     */
    public function run(): void
    {
        $messages = [
            // GENERAL VALIDATION ERRORS: 101–199
            [101, 'error', 'This field is required.'],
            [102, 'error', 'Please enter a valid name.'],
            [103, 'error', 'This field must contain at least :min characters.'],
            [104, 'error', 'This field cannot exceed :max characters.'],
            [105, 'error', 'The submitted value has an invalid format.'],

            // CONTACT VALIDATION ERRORS: 201–299
            [201, 'error', 'Please enter a valid email address.'],
            [202, 'error', 'Please enter a valid phone number.'],
            [203, 'error', 'Please enter a valid postal or ZIP code.'],
            [204, 'error', 'Please enter a valid website address.'],
            [205, 'error', 'Please enter a valid date.'],

            // DATABASE AND RECORD ERRORS: 401–499
            [401, 'error', 'This email address is already registered.'],
            [402, 'error', 'This phone number is already registered.'],
            [403, 'error', 'The requested record could not be found.'],
            [404, 'error', 'This record already exists.'],

            // SYSTEM ERRORS: 501–599
            [501, 'error', 'Something went wrong. Please try again.'],
            [502, 'error', 'We could not complete your request.'],
            [503, 'error', 'The service is temporarily unavailable.'],

            // AUTHENTICATION ERRORS: 601–699
            [601, 'error', 'Invalid username or password.'],
            [602, 'error', 'Your session has expired. Please sign in again.'],

            // PERMISSION ERRORS: 701–799
            [701, 'error', 'You are not authorized to perform this action.'],
            [702, 'error', 'You do not have permission to access this resource.'],


            // EMAIL CAMPAIGN MESSAGES: 1101–1199
            [1101, 'success', 'Email campaign created successfully.'],
            [1102, 'success', 'Email campaign updated successfully.'],
            [1103, 'success', 'Email campaign deleted successfully.'],
            [1104, 'error', 'Email campaign could not be created.'],

            [1119, 'success', 'Campaign execution started successfully.'],
            [1130, 'error', 'This campaign run is not eligible for execution.'],
            [1131, 'error', 'Audience review is required before execution.'],
            [1132, 'error', 'A selected category is deleted or unavailable.'],
            [1133, 'error', 'A selected tag is deleted or unavailable.'],
            [1134, 'error', 'No eligible recipients were found.'],
            [1135, 'error', 'Campaign recipients have already been frozen.'],

            [1120, 'success', 'Campaign attachment uploaded successfully.'],
            [1121, 'success', 'Campaign attachment deleted successfully.'],
            [1122, 'error', 'Campaign attachment could not be uploaded.'],
            [1123, 'error', 'Campaign attachment could not be deleted.'],
            [1124, 'error', 'The requested attachment could not be found.'],
            [1125, 'error', 'Please select a valid file to upload.'],

            [1126, 'error', 'A campaign cannot have more than 5 attachments.'],
            [1127, 'error', 'Each attachment must be 10 MB or smaller.'],
            [1128, 'error', 'The combined attachment size cannot exceed 20 MB.'],
            [1129, 'error', 'This file type is not supported.'],


            // SUCCESS MESSAGES: 1001–1099
            [1001, 'success', 'Contact created successfully.'],
            [1002, 'success', 'Contact updated successfully.'],
            [1003, 'success', 'Contact deleted successfully.'],
            [1004, 'success', 'Changes saved successfully.'],
            [1005, 'success', 'Record restored successfully.'],
            [1006, 'success', 'Record permanently deleted successfully.'],

            // WARNING MESSAGES: 2001–2099
            [2001, 'warning', 'Some information needs your attention.'],
            [2002, 'warning', 'You have unsaved changes.'],
            [2003, 'warning', 'This action cannot be undone.'],

            // INFORMATION MESSAGES: 3001–3099
            [3001, 'info', 'Your request is being processed.'],
            [3002, 'info', 'No records were found.'],
            [3003, 'info', 'Your information has been received.'],
        ];

        foreach ($messages as [$code, $type, $message]) {
            ApplicationMessage::firstOrCreate(
                [
                    'message_code' => $code,
                    'language' => 'en',
                ],
                [
                    'message_type' => $type,
                    'message' => $message,
                    'is_active' => true,
                ]
            );
        }
    }
}
