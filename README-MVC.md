# MVC Auth Flow for La Ruta

This folder includes a lightweight MVC-style structure for the authentication flow.

## Main files
- app/Controllers/AuthController.php
- app/Services/VerificationService.php
- app/Models/User.php
- routes/web.php

## Flow
1. User chooses WhatsApp or email and enters the matching destination.
2. `api.php` starts a PHP session and dispatches the auth request.
3. AuthController validates the destination and asks VerificationService to send a code through the selected provider.
4. VerificationService sends an approved WhatsApp template through Meta Cloud API or an email through Resend, then stores a hash of the code in the session.
5. User enters the code.
6. AuthController verifies it for up to five minutes, with at most five attempts, and the API marks the session as authenticated.

## WhatsApp setup
Configure these environment variables in the PHP/Apache server. Do not put the access token in browser code or commit it to the project:

- `WHATSAPP_ACCESS_TOKEN`: a Meta WhatsApp Cloud API access token
- `WHATSAPP_PHONE_NUMBER_ID`: the sending phone number ID from the WhatsApp app
- `WHATSAPP_TEMPLATE_NAME`: the approved template name (defaults to `verification_code`)
- `WHATSAPP_TEMPLATE_LANGUAGE`: the approved language code (defaults to `es`)
- `WHATSAPP_API_VERSION`: Graph API version (defaults to `v23.0`)

The WhatsApp Business account must have a registered sending number and an approved template with one body parameter for the code. The sender must also be allowed to message the recipient under Meta's WhatsApp rules. Email is a user-selected alternate channel, not an automatic fallback. The server needs PHP cURL enabled.

## Email setup
Configure these server environment variables to enable email verification:

- `RESEND_API_KEY`: a Resend API key
- `RESEND_FROM_EMAIL`: a sender address verified with Resend

Email requires a Resend account and verified sender domain/address. Keep provider keys on the server, never in browser code or project files. The user may choose email using the small link below the sign-in button.

## Local run
Use XAMPP/Apache or `php -S localhost:8000`; opening `index.html` directly or using Python's static server cannot run the PHP API.
