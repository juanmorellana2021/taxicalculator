# Project map

Use this map to move from the application as a whole to a feature, its entry
point, and the code and tests behind it. The source code and routes remain the
authority if this map becomes outdated. Update the relevant links when moving
or adding a feature; keep deployment addresses, credentials, and private
server details out of this file.

## 1. Applications in this project

| Area | Start here | Purpose |
| --- | --- | --- |
| AlToque Laravel app | [laravel-backend/](laravel-backend/) | Main application: accounts, taxi workflows, admin, and APIs. |
| Legacy taxi calculator | [index.html](index.html), [script.js](script.js), [api.php](api.php) | Separate vanilla JavaScript/PHP calculator and its API. |
| Token tools | [scripts/create-altq-coin.mjs](scripts/create-altq-coin.mjs), [token guide](TOKEN_CREATION_GUIDE.md) | Solana token prototype and setup guidance. |
| Project status | [PROJECT_STATUS.md](PROJECT_STATUS.md) | Feature history, plans, and open work; check code and tests for current behavior. |

[README.md](README.md) contains local startup instructions and migration notes.
The [Laravel configuration example](laravel-backend/.env.example) lists
environment settings without supplying private values.

## 2. How the Laravel app fits together

1. **Browser:** [AlToque view](laravel-backend/resources/views/altoque/index.blade.php)
   renders the interface and passes route URLs to
   [AlToque JavaScript](laravel-backend/public/altoque-assets/script.js).
2. **Routes:** [web.php](laravel-backend/routes/web.php) connects pages and API
   endpoints to controller methods. It also shows authentication and throttling
   middleware.
3. **Controllers and services:** [controllers](laravel-backend/app/Http/Controllers/)
   validate and handle requests; [services](laravel-backend/app/Services/) hold
   supporting operations such as destination suggestions and email delivery.
4. **Data:** [models](laravel-backend/app/Models/) describe application data;
   [migrations](laravel-backend/database/migrations/) define database changes.
5. **Verification:** [feature tests](laravel-backend/tests/Feature/) exercise
   the request flows, and [unit tests](laravel-backend/tests/Unit/) cover
   smaller pieces.

Example: destination text -> `searchDestinationSuggestions()` in the
[frontend script](laravel-backend/public/altoque-assets/script.js) -> `GET
/altoque/api/destination-suggestions` in [routes](laravel-backend/routes/web.php)
-> `destinationSuggestions()` in [AltoqueController](laravel-backend/app/Http/Controllers/AltoqueController.php)
-> `suggest()` in [DestinationSuggestionService](laravel-backend/app/Services/DestinationSuggestionService.php)
-> [AltoqueApiTest](laravel-backend/tests/Feature/AltoqueApiTest.php).

## 3. Find a Laravel feature

All API paths below are defined in [web.php](laravel-backend/routes/web.php).
Methods in parentheses are useful starting points, not a complete list.

| Feature | Entry point -> implementation -> data and tests |
| --- | --- |
| Main screen and account mode | `/altoque`, `/altoque/modo` -> [AccountModeController](laravel-backend/app/Http/Controllers/AccountModeController.php) (`home`, `choose`, `update`) -> [AccountRole](laravel-backend/app/Support/AccountRole.php), [mode view](laravel-backend/resources/views/altoque/mode.blade.php), [AccountModeTest](laravel-backend/tests/Feature/AccountModeTest.php). |
| Registration and sign-in | `/register`, driver `/register/account` and `/register/vehicle`, `/login`, `/auth/code`, `/auth/google/*` -> [AuthController](laravel-backend/app/Http/Controllers/AuthController.php) (`startDriverRegistration`, `completeDriverRegistration`, `register`, `passwordLogin`), [PasswordChallengeController](laravel-backend/app/Http/Controllers/PasswordChallengeController.php) (`start`, `verify`), [GoogleAuthController](laravel-backend/app/Http/Controllers/GoogleAuthController.php) -> [User](laravel-backend/app/Models/User.php), [VerificationChallenge](laravel-backend/app/Models/VerificationChallenge.php), [auth views](laravel-backend/resources/views/auth/), [AuthFlowTest](laravel-backend/tests/Feature/AuthFlowTest.php). Driver signup collects account and required vehicle details on separate pages before email verification. |
| Legal acceptance | `/terminos`, `/privacidad`, `/acuerdos` -> [LegalController](laravel-backend/app/Http/Controllers/LegalController.php), [EnsureLegalAcceptance](laravel-backend/app/Http/Middleware/EnsureLegalAcceptance.php), [LegalDocuments](laravel-backend/app/Support/LegalDocuments.php) -> [LegalAcceptance](laravel-backend/app/Models/LegalAcceptance.php), [LegalAcceptanceTest](laravel-backend/tests/Feature/LegalAcceptanceTest.php). Disabled by default. Draft texts are in [resources/legal](laravel-backend/resources/legal) (need legal review) and versioned in [legal config](laravel-backend/config/legal.php). New accounts accept at registration/Google signup; existing users get an accept pop-up ([legal-modal](laravel-backend/resources/views/altoque/legal-modal.blade.php)) in the app; `LEGAL_ACCEPTANCE_ENFORCED` optionally blocks access until accepted. |
| Password recovery and verification delivery | `/forgot-password`, `/reset-password/{token}` -> [PasswordResetController](laravel-backend/app/Http/Controllers/PasswordResetController.php), [VerificationCodeDeliveryService](laravel-backend/app/Services/VerificationCodeDeliveryService.php) (`send`) -> [AccountPasswordReset](laravel-backend/app/Notifications/AccountPasswordReset.php), [AuthFlowTest](laravel-backend/tests/Feature/AuthFlowTest.php). |
| Destination search and voice | `/altoque/api/destination-suggestions`, `/altoque/api/transcribe-destination` -> [AltoqueController](laravel-backend/app/Http/Controllers/AltoqueController.php) -> [DestinationSuggestionService](laravel-backend/app/Services/DestinationSuggestionService.php) (`suggest`), [VoiceTranscriptionService](laravel-backend/app/Services/VoiceTranscriptionService.php) (`transcribe`) -> [AltoqueApiTest](laravel-backend/tests/Feature/AltoqueApiTest.php). |
| Map, location, and route | [Frontend script](laravel-backend/public/altoque-assets/script.js) (`startLocationTracking`, `fetchDrivingRoute`, `drawRoute`) -> [AlToque view](laravel-backend/resources/views/altoque/index.blade.php) and destination API above. |
| Fare recommendations and preferences | `/altoque/api/fare-quote`, `/altoque/api/preferences/*` -> [FareQuoteController](laravel-backend/app/Http/Controllers/FareQuoteController.php) (`show`), [PreferenceController](laravel-backend/app/Http/Controllers/PreferenceController.php) -> [FareRecommendation](laravel-backend/app/Models/FareRecommendation.php) (`current`, `quote`), [UserPreference](laravel-backend/app/Models/UserPreference.php), [FareAndPreferencesTest](laravel-backend/tests/Feature/FareAndPreferencesTest.php). Admin fare editing is in the admin row below. |
| Driver book of business (phases 1-3) | `/altoque/libro` (driver), `/altoque/mis-conductores` (passenger) -> [DriverClientController](laravel-backend/app/Http/Controllers/DriverClientController.php) (`book`, `store`, `respond`) -> [DriverClient](laravel-backend/app/Models/DriverClient.php) (pending/active/declined/removed), [DriverClientBookTest](laravel-backend/tests/Feature/DriverClientBookTest.php). A driver invites a passenger from a completed ride; nothing is added until the passenger accepts, and they can leave anytime. Phase 2: `POST /altoque/libro/{client}/viaje` (`sendRide`) creates a ride for an active client with `ride_requests.referrer_id` set; the owner cannot see/accept/offer on it, and on completion `referral_commission_amount` (`altoque_wallet.referral_commission_percent`, default 10%, env `ALTOQUE_REFERRAL_COMMISSION_PERCENT`) is deducted from the completing driver's net and shown to the owner (book page, wallet `earnings.referral`). Phase 3: `POST /altoque/libro/transferir` (`transfer`) offers one client or the whole book to another driver by email (optional informational price; no money moves), and `transferencias/{transfer}/{accept|decline|cancel}` (`respondTransfer`) resolves it, moving the `driver_clients` link ([ClientTransfer](laravel-backend/app/Models/ClientTransfer.php), table `client_transfers`). Passengers can still leave. |
| Driver availability and vehicle | `/altoque/api/driver/*`, `/altoque/api/taxis/nearby`, `/altoque/vehiculo` -> [DriverAvailabilityController](laravel-backend/app/Http/Controllers/DriverAvailabilityController.php) (`setAvailability`, `updateLocation`, `nearby`), [DriverVehicleController](laravel-backend/app/Http/Controllers/DriverVehicleController.php) -> [DriverSetting](laravel-backend/app/Models/DriverSetting.php), [DriverAvailabilityTest](laravel-backend/tests/Feature/DriverAvailabilityTest.php), [VehicleDetailsTest](laravel-backend/tests/Feature/VehicleDetailsTest.php). Drivers need vehicle details and a submitted, non-rejected license to take new rides; active rides remain accessible. |
| Ride requests and messages | `/altoque/api/rides/*` -> [RideRequestController](laravel-backend/app/Http/Controllers/RideRequestController.php) (`store`, `accept`, `start`, `complete`, `cancel`, `sendMessage`) -> [RideRequest](laravel-backend/app/Models/RideRequest.php), [RideMessage](laravel-backend/app/Models/RideMessage.php), [RideRequestFlowTest](laravel-backend/tests/Feature/RideRequestFlowTest.php). Frontend entry points include `requestRide`, `acceptRide`, and `sendRideMessage` in the [script](laravel-backend/public/altoque-assets/script.js). |
| Ride offers | `/altoque/api/rides/{ride}/offers/*` -> [RideOfferController](laravel-backend/app/Http/Controllers/RideOfferController.php) (`storePassengerOffer`, `storeDriverOffer`, `acceptDriverOffer`, `withdraw`) -> [RideOffer](laravel-backend/app/Models/RideOffer.php), [RideOfferFlowTest](laravel-backend/tests/Feature/RideOfferFlowTest.php). |
| Driver trip records | `/altoque/api/trips/*` -> [TripController](laravel-backend/app/Http/Controllers/TripController.php) (`store`, `complete`, `index`) -> [Trip](laravel-backend/app/Models/Trip.php), [TripApiTest](laravel-backend/tests/Feature/TripApiTest.php). These are separate from ride requests. |
| Friends and chat | `/altoque/api/friends/*` -> [FriendController](laravel-backend/app/Http/Controllers/FriendController.php) (`invite`, `redeemInvite`, `accept`, `sendMessage`) -> [Friendship](laravel-backend/app/Models/Friendship.php), [FriendMessage](laravel-backend/app/Models/FriendMessage.php), [FriendFlowTest](laravel-backend/tests/Feature/FriendFlowTest.php). |
| Circuit and rewards | `/altoque/api/circuit/*` and ride check-ins -> [CircuitController](laravel-backend/app/Http/Controllers/CircuitController.php), [RideRequestController](laravel-backend/app/Http/Controllers/RideRequestController.php) (`checkInCircuitStop`, `complete`) -> [CircuitRewards](laravel-backend/app/Services/CircuitRewards.php) (`awardForCompletedRide`), [CircuitProfile](laravel-backend/app/Models/CircuitProfile.php), [CircuitXpEntry](laravel-backend/app/Models/CircuitXpEntry.php), [CircuitRewardsTest](laravel-backend/tests/Feature/CircuitRewardsTest.php), [CircuitRideFlowTest](laravel-backend/tests/Feature/CircuitRideFlowTest.php). |
| Wallet and payout account | `/altoque/api/wallet/*` -> [WalletController](laravel-backend/app/Http/Controllers/WalletController.php) (`show`, `saveWalletAddress`, `savePayoutAccount`) -> [DriverPayoutAccount](laravel-backend/app/Models/DriverPayoutAccount.php), [SolanaAddress](laravel-backend/app/Support/SolanaAddress.php), [WalletFlowTest](laravel-backend/tests/Feature/WalletFlowTest.php). |
| Driver documents | `/altoque/documentos`, `/altoque/api/driver/documents/*` -> [document view](laravel-backend/resources/views/altoque/documents.blade.php), [documents.js](laravel-backend/public/altoque-assets/documents.js), [DriverDocumentController](laravel-backend/app/Http/Controllers/DriverDocumentController.php) -> [DriverDocument](laravel-backend/app/Models/DriverDocument.php), [DriverDocumentPageTest](laravel-backend/tests/Feature/DriverDocumentPageTest.php). After driver email verification, those without a submitted license are directed to upload it; pending review is sufficient, but rejected licenses must be resubmitted. |
| Inbox | `/altoque/api/messages/*` -> [MessageController](laravel-backend/app/Http/Controllers/MessageController.php) (`index`, `markRead`) -> [UserMessage](laravel-backend/app/Models/UserMessage.php), [AdminAndInboxTest](laravel-backend/tests/Feature/AdminAndInboxTest.php). |
| Admin dashboard, fares, users, and document review | Admin routes in [web.php](laravel-backend/routes/web.php) -> [admin controllers](laravel-backend/app/Http/Controllers/Admin/), [admin views](laravel-backend/resources/views/admin/) -> [EnsureUserIsAdmin](laravel-backend/app/Http/Middleware/EnsureUserIsAdmin.php), [AdminAndInboxTest](laravel-backend/tests/Feature/AdminAndInboxTest.php), [FareAndPreferencesTest](laravel-backend/tests/Feature/FareAndPreferencesTest.php). |

### Shared interface and operations

- **Visual styles and theme:** [styles.css](laravel-backend/public/altoque-assets/styles.css),
  [ui-theme.js](laravel-backend/public/altoque-assets/ui-theme.js), and
  [ui-theme.css](laravel-backend/public/altoque-assets/ui-theme.css).
- **Scheduled notices:** [routes/console.php](laravel-backend/routes/console.php)
  schedules [NotifyMissingDriverDocuments](laravel-backend/app/Console/Commands/NotifyMissingDriverDocuments.php).
- **Configuration:** [config/](laravel-backend/config/) includes application,
  service, driver, fare-related, wallet, and Circuit configuration. Runtime
  secrets belong in environment configuration, not this map or source control.
- **Tests:** [phpunit.xml](laravel-backend/phpunit.xml) configures Laravel tests.
  From `laravel-backend`, run `php artisan test`; use a focused feature test
  file when checking a single flow.

## 4. Legacy calculator path

[index.html](index.html) -> [script.js](script.js) (`drawRoute`,
`calculateFare`, `startTrip`, `endTrip`) -> [api.php](api.php), which dispatches
destination suggestions, voice transcription, and code-based authentication.
The legacy implementation uses its own [controllers](app/Controllers/),
[services](app/Services/), and [route map](routes/web.php); it is not the
Laravel API. See [README-MVC.md](README-MVC.md) for its authentication flow.

## 5. Updating the map

After making changes, review this map and update affected entries when
features, routes, files, key functions, data, or tests change. Update other
directly related documentation as needed. Include the route, main controller
or function, relevant model or service, and focused test where applicable.
Prefer links to the source over duplicating implementation details. Add code
comments only where they explain non-obvious intent or constraints. This rule
is also recorded in [AGENTS.md](AGENTS.md).
