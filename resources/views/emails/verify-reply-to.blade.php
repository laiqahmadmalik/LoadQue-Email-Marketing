<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Reply-To Email</title>
</head>
<body style="margin:0; padding:30px; background:#f4f7fb; font-family:Arial,sans-serif; color:#17243b;">

    <div style="max-width:600px; margin:0 auto; background:#ffffff; border-radius:10px; overflow:hidden;">

        <div style="background:#011d48; padding:25px; text-align:center;">
            <h1 style="margin:0; color:#ffffff; font-size:24px;">LOADQUE</h1>
        </div>

        <div style="padding:35px 30px;">

            <h2 style="color:#011d48; margin-top:0;">
                Verify Your Reply-To Email
            </h2>

            <p>Hello {{ $senderName }},</p>

            <p>
                You recently added or changed the Reply-To email address
                associated with your LOADQUE Sender Profile.
            </p>

            <p>
                Please confirm that you own this email address by clicking
                the button below.
            </p>

            <div style="text-align:center; margin:30px 0;">
                <a href="{{ $verificationUrl }}"
                   style="display:inline-block; background:#0561cc; color:#ffffff;
                   text-decoration:none; padding:14px 28px; border-radius:6px;
                   font-weight:bold;">
                    Verify Email Address
                </a>
            </div>

            <p style="font-size:13px; color:#64748b;">
                This verification link expires in 60 minutes.
            </p>

            <p style="font-size:13px; color:#64748b;">
                If you did not request this change, you can safely ignore
                this email.
            </p>

            <p>
                Regards,<br>
                LOADQUE Team
            </p>

        </div>

        <div style="background:#f4f7fb; padding:18px; text-align:center;
                    font-size:12px; color:#64748b;">
            © {{ date('Y') }} LOADQUE. All rights reserved.
        </div>

    </div>

</body>
</html>
