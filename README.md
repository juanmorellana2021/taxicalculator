# Cusco Taxi Calculator

A simple driver-focused fare calculator for Cusco built with Bootstrap and vanilla JavaScript.

For an overview of the applications, features, routes, source files, and tests, see the [project map](PROJECT_MAP.md).

## Features
- Cusco trip planner with pickup and destination search
- live current-location pickup while the app is open, with manual pickup override
- driving route and distance from OpenStreetMap-based services
- automatic fare calculation and client fare review
- full-screen map while a trip is active
- optional phone/email sign-in entry point
- fare calculator with terrain and hill adjustment
- adjustable rate settings
- mobile-friendly UI

## Run locally
Run the app through XAMPP/Apache, or use PHP's built-in server so the verification API can run:

```bash
php -S localhost:8000
```

Run the command from the project root, then open http://localhost:8000. The trip planner can be used without signing in.

## Notes
The legacy calculator stores fare settings in browser local storage. Geoapify reads its key from the project-root `.secure` file; Grok speech-to-text reads its separate xAI key from `.xai.secure`. Keep both files out of version control and block direct web access to them. Without a Geoapify key, AlToque falls back to Photon. Voice destination search records up to eight seconds and sends the clip to xAI's speech-to-text API. Both geocoders use OpenStreetMap-derived data, so missing streets may still need a different data source. Final text geocoding uses Nominatim and driving routes use the OSRM public demo router; these services have usage limits and no production SLA. Browser geolocation uses the device's current position and requires HTTPS or localhost.

## Laravel fares and preferences

The admin portal's Tarifas page controls suggested fares for new ride requests. The server quotes and checks the recommendation using the route distance supplied by the app; the distance itself is not independently verified. Existing rides and negotiated offers are unchanged. The initial formula retains the previous steep-terrain default and always-applied night multiplier; terrain is not detected automatically.

Signed-in drivers' calculator rates, users' day/night theme, and Circuit level-notice state are stored in their accounts. A driver's first sign-in imports valid legacy rates from that browser if no account rates exist. Drivers can keep their meter rates or adopt changed base/per-km recommendations when prompted on a later page load. Guests' theme remains browser-local; transient friend-invitation state remains device-local.

Drivers provide their vehicle type, make, model, year, and color at registration or under **Mi vehículo** after Google sign-in. Existing drivers must complete these details before going available or accepting new rides; trips already underway can continue. Admins can view the details, and they are shown to the passenger only after a driver is assigned.

## Legal acceptance

Legal acceptance is disabled by default. The draft Spanish terms and privacy notice live in `laravel-backend/resources/legal/` and **must be reviewed by a lawyer for Peru and the USA** before enabling. Edit the text, then bump `LEGAL_DOCUMENT_VERSION` (changing text or version asks users to accept again; the database keeps the accepted texts, fingerprint, and timestamp).

Rollout: run the migration, set `LEGAL_ACCEPTANCE_ENABLED=true` (new accounts must tick the terms checkbox, including the driver vehicle step; Google signups accept by continuing), refresh cached routes, Existing users then see a pop-up in the app with the documents and a single "Acepto" button. By default they are not otherwise blocked; set `LEGAL_ACCEPTANCE_ENFORCED=true` to block app access until they accept. Public pages: `/terminos` and `/privacidad`.

## Migration plan
The taxi calculator is moving from the legacy PHP app to AlToque, a Laravel app. Hostnames, server addresses, filesystem paths, database names, backups, and credentials are managed privately and are intentionally not stored in this repository.

Application routes:
- Legacy PHP taxi calculator: `/taxicalculator/`.
- AlToque in Laravel: `/altoque/`.

Goal: Laravel handles users, login, sessions, and MVC. The taxi calculator UI and its API endpoints move into Laravel. Existing users stay in the `users` table.

Steps:
1. Backup: use the private deployment backup procedure before each cutover step.
2. Inventory: list the legacy pages, JS/CSS assets, `api.php` actions (for example `destination-suggestions`, geocoding, routing), and the auth code in `app/Services/VerificationService.php`.
3. Auth: registration uses a password and an emailed verification code. Password login requires a session-bound email code; existing passwordless users can set a password using the recovery link. Google login remains a separate method.
4. UI: move the taxi calculator pages and assets into Laravel Blade views and `public/`. Keep the Bootstrap 5 and vanilla JS behavior unchanged. Done (staging): view `resources/views/altoque/index.blade.php`, route `/altoque`, assets in `public/altoque-assets/` (not `public/altoque/`, which Apache would serve as a directory and shadow the route). The UI still calls the legacy `/taxicalculator/api.php` endpoints until step 5.
5. API: port `api.php` actions to Laravel routes and controllers. Done (staging): `AltoqueController` with `GET /altoque/api/destination-suggestions` (throttle 240/min) and `POST /altoque/api/transcribe-destination` (throttle 20/min). Services `DestinationSuggestionService` (Geoapify, then Photon fallback) and `VoiceTranscriptionService` (xAI). `GEOAPIFY_API_KEY` and `XAI_API_KEY` were added to the server `.env` from the legacy `.secure` files (values not printed). The UI now calls Laravel endpoints with the CSRF token. Feature tests: `tests/Feature/AltoqueApiTest.php`. Legacy `api.php` is untouched.
6. Sessions and trips: use the Laravel `database` session driver and the `trips` table. Map any legacy session data. Done (staging): legacy PHP session data is transient (OTP and rate-limit only, no session files on the server), so nothing needs migrating; users stay in the Laravel `users` table. Sessions use the `database` driver. For logged-in users, `TripController` saves a trip on start (`POST /altoque/api/trips`, status `started`) and marks it complete on end (`POST /altoque/api/trips/{trip}/complete`). Guests get 401 and their trips are not saved. Tests: `TripApiTest`.
7. Mail: authentication emails use the dedicated `altoque_auth` SMTP mailer and `ALTOQUE_AUTH_MAIL_FROM`, with the sender address configured privately. `VERIFICATION_CODE_DRIVER` selects `mail` or `resend`. Confirm external delivery and configure SPF, DKIM and DMARC before requiring verification codes.
8. Cutover: configure the web server to serve Laravel's `public/` directory at `/altoque/`. Keep the legacy app at `/taxicalculator/` for testing and rollback.
9. Decommission: remove the legacy app only after the user confirms the new app works with real accounts.

Working defaults (confirm or change):
- Continue the existing Laravel app, not a rebuild.
- Keep OTP login and password login. The legacy `send-code` and `verify-code` map to the Laravel OTP routes that already exist.
- Keep `transcribe-destination` (xAI) and `destination-suggestions` (Geoapify, Photon fallback) in the port.

Open items:
- URL decision: new app at `/altoque/`. Legacy stays at `/taxicalculator/` for testing.
- OTP email needs a domain. WhatsApp OTP needs provider credentials.

## Things to build
Not started. Listed in rough order of priority.

1. Login codes by email: buy a domain, set up Resend, add `RESEND_API_KEY` and `RESEND_FROM` on the server (blocks step 7).
2. Resolve any certificate mismatch for the privately configured deployment hostname before cutover (step 8).
3. Verify voice destination input on staging with real audio (mic permission, then transcription result).
4. Noisy-environment voice capture in `script.js`: request echo cancellation, noise suppression, and auto gain; measure ambient noise and use a noise gate; keep a 300 ms pre-roll buffer; stop after about 1.2 s of silence (8 s max); show "No te entendí, repite" on empty results.
5. Voice queries: tell "where is X" (show place and answer) apart from "go to X" (set destination and route). If several places match, confirm before routing.
6. Spoken answers and directions: request `steps=true` from OSRM, turn maneuvers into Spanish phrases, and speak them during a trip.
7. Own TTS service: Piper with a Spanish voice, a Python service bound to localhost and called by Laravel. Add 2 GB swap before deployment if required.
8. Browser test of trip start and end while logged in. Decide whether guest trips should be saved (currently not saved).
