# Alto Que Taxi - Project Status & Development Roadmap

**Last Updated:** November 6, 2026
**Status:** Taxi calculator, auth, ride requests/chat, friend requests/chat, and the first optional AlToque Circuit XP slice are implemented. Precise live tracking, turn-by-turn navigation, payment policy, safety reporting, rider/driver history, and production-browser verification remain; token payouts and Mainnet are deferred.

---

## 📊 Executive Summary

**Alto Que Taxi** is evolving from a simple taxi fare calculator into a **blockchain-enabled gamified ride-sharing platform** where users earn cryptocurrency by completing taxi trips. The foundation is built on Laravel 12, MariaDB, and Solana blockchain integration.

**Vision:** Build a reliable taxi app first. Once passengers can request rides and drivers can accept, navigate, and complete them safely, add the game and token rewards as optional layers.

## Taxi MVP Completion Roadmap (Highest Priority)

### Review of Current Product

- The current main screen calculates a route and suggested fare for a driver.
- A driver can opt in to nearby availability; public results are approximate and expire when location heartbeats go stale.
- Authenticated trips are currently recorded under the driver's account. A first rider-to-driver request flow is now deployed: passengers can request a calculated fare, nearby online drivers can accept, and the assigned passenger/driver can use a private ride chat.
- Pending in that flow: turn-by-turn directions, richer ETA/arrival states, rider/driver booking history, safety/reporting, payment policy, cancellation rules, and an automated test run in a PHPUnit-enabled environment.
- The app has browser microphone recording and xAI STT code, but production `XAI_API_KEY` is missing, so voice transcription is not operational yet.
- One driver account represents one car for the initial product. Multi-car fleet management and admin fleet dashboards are out of scope.

### Milestones

1. **Finish current driver basics:** configure the xAI key privately and test mic capture, Spanish transcription, destination suggestions, and typed fallback. Finish driver profile with contact and the minimum car details passengers need to recognize the assigned taxi.
2. **Add passenger accounts and ride requests:** support rider and driver roles explicitly. Riders enter pickup/drop-off, review the fare estimate, and request a ride. Keep fare quotes distinct from accepted bookings.
3. **Build driver matching and ride state:** nearby available drivers can accept or decline; atomically assign a request to at most one driver. Define and enforce states such as requested, accepted, arriving, in progress, completed, and cancelled, with ownership checks at every transition.
4. **Add matched live tracking and navigation:** while a request is merely public, expose only coarse available-taxi positions. After assignment, share precise live location only between that rider and assigned driver. Add route steps/ETA and driver rerouting; stop sharing on cancellation or completion.
5. **Complete rider/driver journeys:** rider can see assigned taxi, driver/car identification, status and ETA; driver can navigate to pickup and destination. Add cancellation, no-driver-found, GPS loss, stale location, and poor-network states.
6. **History, payment policy, and safety:** show each rider their own bookings and each driver their own completed trips. Decide the initial payment model before implementing payment processing; include basic trip sharing/contact and incident-reporting flows before a public launch.
7. **Release readiness:** test role isolation, duplicate acceptance races, location privacy, mobile browser GPS/mic permissions, map behavior, migration/backup recovery, and load with the expected number of online drivers. Measure before increasing heartbeat frequency or adding realtime infrastructure.

### Product Decisions Still Needed

- Is the first release dispatch-based (driver accepts a request) or do riders choose a driver from the nearby map?
- Are fares estimates only, or does the app need a confirmed fare/payment record for each ride?
- Which pickup/drop-off and driver/car details should be visible to the rider before acceptance and during an assigned ride?
- What cancellation/no-show rules should apply to riders and drivers?

### Deferred Until Taxi MVP Works

- Mainnet ALTQ rewards and token payouts.
- Multi-car fleet management and an admin fleet dashboard.
- TTS spoken navigation; first validate STT destination entry and driver map navigation.

### Friends (Deployed October 27, 2026) and Follow-ups

- Live: friend requests between people who shared a completed ride in the last 7 days, accept/decline, block, remove, one-to-one friend chat (5s polling), per-message report. Menu: Amigos.
- Next: friend ride matching (offer a ride to a chosen friend driver first, fall back to nearby drivers after about 60s; never reveal a friend's live location).
- Later: invite-only driver group chats with admins, member limits, removal and reporting.

### AlToque Circuit (Initial XP Slice)

- Players can separately opt in to Circuit and select Taxi Hunt; ordinary ride requests remain available without game participation.
- The passenger's participation is snapshotted when requesting; the driver's is snapshotted when accepting. Leaving Circuit affects future rides, not already eligible rides.
- Each opted-in participant earns 10 non-crypto XP when the ride completes. The database ledger prevents duplicate awards; progress is board-specific.
- City Control and Circuit Time Trials are visible as upcoming boards but cannot be joined yet. Missions, crews, live district events, and ALTQ rewards are future phases.

---

## Recent Work (November 2026)

### Admin Portal (Deployed)
- Served on the admin host set by `ALTOQUE_ADMIN_DOMAIN`. Falls back to `/admin` when unset.
- Admin-only guest routes for password and Google login. Admin sessions are host-scoped, so admin and main-app logins do not carry across subdomains.
- Dashboard, users list and detail, direct messages to users, and driver document review (approve and reject, with a notice to the driver).
- Google redirect URI for the admin callback was added to the OAuth client. Admin login confirmed working by the owner.

### Driver Document Compliance (Deployed)
- Drivers upload DNI and driver license photos in Ajustes. Uploads are stored as `driver_documents` with pending, approved, or rejected status.
- Each driver gets a 30-day deadline (`users.driver_documents_due_at`).
- Command `altoque:notify-missing-documents` sends a "Documentos pendientes" system notice to drivers missing either document. It skips drivers notified in the last 7 days.
- Scheduled daily at 09:00 America/Lima. A cron entry runs `schedule:run` every minute as `www-data`. The first manual run sent 8 notices.
- Notices in Mensajes include a "Subir documentos" button. It opens Ajustes and scrolls to the upload form. A separate upload screen is still planned.

### Login and Logout (Deployed, Pending Browser Check)
- `/altoque` responses send `Cache-Control: no-store`, so the browser back button after logout requests the page from the server.
- Feature test covers logout, guest view, and mode chooser after re-login (`ModeChooserTest`, 4 of 4 passing).
- Owner has not yet confirmed the fix in a browser.

### Test Status
- `AdminAndInboxTest`: 21 passed (78 assertions).
- `AuthFlowTest`: 4 passed. The `send-code` tests include `name` and `role`, which the controller requires.
- `ModeChooserTest`: 4 passed.

---

## Current Platform Foundation

### Architecture
- **Backend:** Laravel 12 (PHP 8.3.6)
- **Database:** MariaDB 10.11.14 (connection details are configured outside the repository)
- **Frontend:** Bootstrap 5.3.3, Leaflet 1.9.4 (maps)
- **Hosting:** Linux VPS (provider and addresses are kept in private deployment configuration)
- **Domain:** Configured privately; HTTPS enabled

### Completed Features

#### Authentication (✅ LIVE)
- **Google OAuth 2.0** login integration
  - Route: `auth.google.redirect` → Google consent screen
  - Callback: `auth.google.callback` → Auto-creates user account
  - Auto-populates: Name, email (from Google profile)
  - Session lifetime: 30 days (43200 minutes)
  - Session storage: Database-backed
- **User Model:** Stores ID, name, email, verified_email, password hash
- **Deployment:** Verified working end-to-end

#### Taxi Fare Calculator (✅ FUNCTIONAL)
- **Trip flow:**
  1. User starts trip (captures current location)
  2. Enters destination via autocomplete (Geoapify + Photon)
  3. Calculates fare based on distance (haversine formula)
  4. Completes trip → stores in database
- **Features:**
  - Voice-to-text destination entry (xAI Grok speech recognition)
  - Real-time map display (Leaflet)
  - Route visualization (OSRM)
  - Geocoding (Geoapify)

#### Database Schema (✅ DEPLOYED)
```
users
├── id (PK)
├── name (auto-populated from Google)
├── email (auto-populated from Google)
├── verified_email (bool)
├── password (hashed)
├── created_at, updated_at

trips
├── id (PK)
├── user_id (FK)
├── pickup_location
├── dropoff_location
├── pickup_lat, pickup_lng
├── dropoff_lat, dropoff_lng
├── distance_km
├── fare_amount
├── status (active, completed)
├── started_at, completed_at
├── created_at, updated_at

sessions (Laravel database-backed sessions)
├── id (PK, session token)
├── user_id (FK, nullable for guests)
├── payload
├── last_activity
```

#### API Endpoints (✅ DEPLOYED)
- `POST /altoque/api/trips` — Save new trip
- `POST /altoque/api/trips/{trip}/complete` — Mark trip complete
- `GET /altoque/api/destination-suggestions` — Autocomplete destinations
- `POST /altoque/api/transcribe-destination` — Voice-to-text

---

## 🎮 Phase 2: Gamification + Solana Token (IN PROGRESS)
## Taxi-App-First Navigation Plan (Next UI Work)

### Goal

Keep the taxi calculator and new-trip flow as the primary experience. Replace the top-right gear control with a hamburger menu that opens a compact dropdown. The current gear dropdown contains fare-calculation controls and a login button; separate those from account navigation instead of simply hiding them.

### Menu Structure

- **Profile:** Signed-in user's name, email, verification state, and editable contact details when supported. Guests see a sign-in/register action instead.
- **Wallet:** Dedicated wallet page/panel for connect/disconnect, public address, network, and future ATQ balance/rewards. Do not make crypto the main taxi screen; show clear unavailable/not-connected states. Implemented: each logged-in user can save, change or remove their own Solana payout address (`users.wallet_address`, validated as a base58 32-byte key; any wallet works). ATQ rewards will be sent to this address; ownership is not signature-verified yet.
- **Trip history:** Recommended addition. Let signed-in users review past trips, routes, dates, and fare estimates; this is a core taxi-app feature and more immediately useful than game achievements.
- **Settings:** General app preferences such as language, currency, notifications, privacy, and location/voice permissions.
- **Trip and fare settings:** Keep existing fare inputs (base fare, per-km rate, waiting, airport, terrain, trip type, fuel/night factors) in a distinct trip-pricing area, not mixed with profile/account links. Decide whether these are personal preferences, driver settings, or admin-configured rates before persisting them.
- **Help / support:** Include a simple route to troubleshooting and contact/support information.
- **Sign out:** Visible for authenticated users, placed separately from navigation links and protected with the existing logout flow.

### Implementation Phases

1. **Define roles and data:** confirm whether the app serves riders, drivers, or both; decide which profile fields are collected and who may edit fare rates.
2. **Build the menu shell:** accessible hamburger button, keyboard support, clear labels, guest/authenticated states, mobile-friendly dropdown, and consistent close behavior.
3. **Create the first account destinations:** Profile and Settings, reusing existing authentication and user data; add Trip History using the existing trips records.
4. **Add Wallet as a separate, optional destination:** initially show connection state only; add ALTQ balance/rewards after a verified Mainnet launch and wallet-signature ownership check.
5. **Keep the taxi path primary:** opening the app should continue to lead into creating/estimating a trip. Do not place game dashboards or token marketing ahead of core trip controls.

### Acceptance Criteria

- The gear icon is replaced by a labeled/accessible hamburger control in the top-right app bar.
- Profile, Wallet, Trip History, Settings, Help, and authenticated Sign out are easy to find without obscuring the map or trip form.
- Fare-calculation controls remain available but are separated from account settings and retain their current behavior.
- Guest users are not shown private account information; sign-in actions remain clear.
- Menu and destinations work on mobile and desktop, by mouse and keyboard, and have loading/empty/error states where data is involved.
- The default app experience remains taxi-first; wallet/game features are optional and secondary.

## Taxi Location, Nearby Discovery, and Ride Coordination Plan

### Current State

- A driver's browser now publishes an approximate location only while the driver explicitly chooses Online; assigned-trip precise sharing is not implemented yet.
- Trip records store origin, destination, distance, duration, fare estimate, and status. There is not yet a rider request/driver assignment workflow.
- A live dot is current position, not a prediction of where a taxi will be. For an assigned trip, show the agreed destination, route, and estimated arrival time.

### Implementation Status (October 25, 2026)

- **Deployed:** Drivers have an explicit Online/Offline switch under Settings; availability defaults to Offline.
- **Deployed:** Online drivers publish GPS heartbeats while the browser has a fresh location fix. Switching Offline clears the shared coordinates.
- **Deployed:** The map shows nearby available taxis using coordinates rounded to three decimals, limited to a 15 km search radius and 45-second freshness window. No driver identity or destination is exposed by the public nearby endpoint.
- **Verified live:** Nearby endpoint returns an empty list when no taxis are available; guests cannot access driver availability state. The availability migration completed on production.
- **Not built yet:** Passenger ride requests, driver accept/decline, assigned-trip precise location sharing, and turn-by-turn driver directions. Admin fleet dashboard remains out of scope.

### Recommended Visibility Rules

- **Public nearby view:** Show only taxis explicitly set to on-duty and available. Use approximate locations and a last-updated indicator; do not expose the driver's identity, phone, exact destination, or trip route before assignment.
- **Assigned passenger and driver:** Once a driver accepts a ride, both parties can see the assigned taxi's precise live location, pickup/drop-off, route, and ETA. Access ends when the ride is completed or cancelled.
- **Driver navigation:** During an accepted/active ride, show turn-by-turn directions and rerouting to the driver. The existing OSRM request uses `steps=false`, so navigation instructions are additional work.
- **Admin:** Add a private fleet dashboard later, with role-based access and an audit trail. Do not make an admin dashboard a prerequisite for the first driver/rider experience.
- **Admin/fleet management:** Out of scope for the initial release. Keep location APIs ownership-checked so an admin view can be added later only if operations require it.

### Data and Privacy Design

- Create a separate **vehicle** record linked to a driver account; do not assume a user account permanently equals one taxi. Capture only the minimum vehicle label/plate data needed for riders to identify their assigned taxi.
- Assume one driver account maps to one car for the initial release. Keep only a minimal vehicle label/plate on the driver's profile if riders need to identify the assigned taxi; do not build multi-vehicle assignment or fleet operations.
- Track explicit availability states such as `offline`, `available`, `assigned`, and `on_trip`.
- Require location permission and clear on-duty consent. Stop publishing immediately when the driver goes offline; stop trip sharing on completion/cancellation.
- Keep only the latest location for public discovery. Avoid storing a continuous movement history unless a defined safety/business need and retention policy are approved.
- Use authenticated, ownership-checked APIs for precise locations and assigned-trip data. Public endpoints return only nearby available vehicles with coarse coordinates and freshness; never accept a client-supplied driver identity as authorization.
- First implementation can poll location updates over HTTPS every few seconds while moving and less often when stationary, with server-side stale-location expiry. Consider WebSockets only after the polling version is reliable.

### Implementation Phases

1. **Driver location and availability:** add vehicle/availability data, a clear On duty/Offline control, consent, and secure GPS heartbeat updates. Verify stale vehicles disappear from discovery.
1. **Driver location and availability:** add a clear On duty/Offline control to the driver's account, consent, and secure GPS heartbeat updates. Verify stale locations disappear from discovery.
2. **Public nearby taxis:** add a passenger-facing map/list with nearby available taxis, approximate map markers, distance, and last-seen status. Do not show route or destination.
3. **Ride request and assignment:** allow a passenger to request a pickup/drop-off and a driver to accept or decline. Create an explicit assigned ride relationship before sharing precise coordinates.
4. **Live matched ride:** show exact taxi location and ETA to the assigned passenger and driver; give the driver route instructions and rerouting; stop sharing when the ride ends.
5. **Admin fleet view:** add later for authorized operators to see online/active vehicles, assignment state, and stale GPS alerts.
5. **Admin fleet management:** explicitly deferred; do not build multi-car fleet tools for the initial taxi app.

### Acceptance Criteria

- Drivers control when their taxi is publicly discoverable and can go offline at any time.
- Public viewers see only approximate locations for available taxis, never a passenger's trip destination or an assigned taxi's private route.
- Only the assigned driver and passenger can access precise active-trip location and route data.
- Location updates are fresh, ownership-checked, rate-limited, and stop/expire reliably after offline, completion, cancellation, or stale heartbeat.
- Driver directions, passenger visibility, and later admin access are tested separately; map visibility alone is not treated as proof of assignment or authorization.
- Driver directions and passenger visibility are tested separately; map visibility alone is not treated as proof of assignment or authorization. Multi-vehicle fleet operations and the admin fleet dashboard are out of scope initially.

## 🎮 Phase 2: Gamification + Solana Token (IN PROGRESS)

### Concept
Transform taxi trips into a **play-to-earn game** where:
- Users earn **ALTQ tokens** (Solana SPL token) for completed trips
- Rewards based on: distance, time, frequency
- Tokens can be withdrawn to real wallets
- Leaderboards, achievements, streak bonuses

### Devnet Token Prototype (Complete on Devnet Only)

### Devnet Prototype (Created; Not a Mainnet Asset)

Details below came from Solana Playground output and are for testing only:
- **Mint:** `8P8xqk9by3yUCQd3F8KxoCEyrkqcGzmkGWmTQx55X7CB`
- **Token account:** `9KDNeWXdBGg6AcLFynQmQX4jo3FGhTiyt8KshDpa1Qsa`
- **Reported supply:** 1,000,000 ALTQ
- **Decimals:** 9
- **Network:** Devnet; Devnet SOL has no Mainnet value
- **Metadata JSON:** Public metadata URL configured outside the repository
- **Logo:** Project logo asset

This is a prototype, not a launch. The metadata files are public, but no on-chain metadata transaction has been confirmed. Verify mint authorities and metadata against a working RPC before relying on the reported state. Do not reuse this mint address for Mainnet.

## Primary Phase 2 Goal: Launch ALTOQUE on Solana Mainnet

### Decisions to Confirm Before Spending Mainnet SOL

- **Name and symbol:** ALTOQUE / ATQ (decided 2026-11-12; earlier docs and the devnet prototype used ALTQ). Check for naming conflicts before public launch.
- **Decimals:** 9, matching the Devnet prototype.
- **Initial mint:** 1,000,000,000 ATQ (decided 2026-11-12; 1 billion fits Solana's u64 limit at 9 decimals). Earlier docs proposed 1,000,000.
- **Future issuance:** The user wants the option to mint more later. Keeping mint authority active means there is no fixed maximum supply. Publish an issuance policy and secure that authority; consider multisig control before public distribution.
- **Freeze authority:** Decide whether one is needed. If retained, its holder can freeze token accounts; if revoked, it cannot be restored.
- **Token program and metadata:** Choose before mint creation. The original SPL Token Program can use Metaplex Token Metadata for name, symbol, and URI and has broad ecosystem compatibility. Token-2022 can store metadata with its metadata extensions, but those extensions must be enabled when the mint is created and cannot be retrofitted onto the existing original-program Devnet mint. Check wallet and venue support before choosing.
- **Treasury:** Decide which Mainnet wallet receives the initial supply and who controls it. Never put a seed phrase or private key in Laravel, Playground, chat, or a hosted service.
- **Treasury:** Decide which Mainnet wallet receives the initial supply and who controls it. Never put a seed phrase or private key in Laravel, Playground, chat, or a hosted service.
- **Legal and tax review:** Before offering tokens as real-world rewards, get qualified advice for the intended countries and operating model. Do not promise token value, profits, or liquidity.
- **Public profile storage:** Current HTTPS metadata and logo URLs are usable while publicly accessible. They are hosted on the app server and can be changed; consider durable content-addressed hosting for long-term use.

### Recommended Implementation Sequence

1. **Finalize token policy:** confirm initial supply, future issuance rules, authority custody, freeze policy, treasury address, and applicable legal/tax review. Do not describe supply as capped while mint authority remains active.
2. **Validate metadata:** check the configured JSON and image URLs from outside the deployment environment.
3. **Build a Phantom-signed creation flow** using supported Solana and metadata libraries. Before signing, show Mainnet, the connected public address, token program, decimals, supply, authorities, destination, and estimated SOL costs. Never request or store wallet secrets.
4. **Use a dependable Mainnet RPC.** Playground's earlier 403 was an RPC access failure, not proof that the wallet or mint was wrong. Do not proceed while RPC requests fail. Keep any provider credential out of source control and public logs.
5. **Create a new Mainnet mint and profile:** create the mint with the chosen program, attach fungible-token metadata using the matching method, create the treasury token account, and mint only the approved initial amount. Review each Phantom prompt; cancel if network, amount, authority, or destination differs from the plan.
6. **Verify on Mainnet:** record the mint address and transaction signatures; inspect supply, decimals, authorities, treasury balance, metadata URI, and rendered profile in Explorer and target wallets. Indexers may take time and wallets may display metadata differently.
7. **Integrate rewards only after verification:** connect verified trip completion to a controlled distribution design with anti-fraud checks, idempotency, audit logs, and treasury balance checks.

### Do Not Repeat

- Do not use Devnet airdrop SOL for Mainnet fees.
- Do not confuse Playground's internal wallet with Phantom; verify the public key and signer for every flow.
- Do not repeat the Playground `spl-token create-token` steps for the Mainnet launch. Its CLI did not support the attempted `--enable-metadata` flag.
- Do not describe the Devnet token as a Mainnet asset, exchange-listed token, fixed-supply token, or production-ready rewards system.

### Research References

- [Solana token CLI quickstart](https://solana.com/docs/tokens/quickstart) - Devnet CLI lifecycle and optional Token-2022 metadata flags; availability depends on CLI version.
- [Solana create mint](https://solana.com/docs/tokens/basics/create-mint) - mint accounts, decimals, authorities, and metadata options.
- [Solana Token-2022 metadata](https://solana.com/docs/tokens/extensions/metadata) - metadata extensions and rent/account sizing requirements.
- [Metaplex metadata minting](https://www.metaplex.com/docs/smart-contracts/token-metadata/mint) - off-chain JSON URI and fungible metadata accounts.
- [Metaplex token standards](https://www.metaplex.com/docs/smart-contracts/token-metadata/token-standard) - fungible token metadata fields.
- [Phantom connection docs](https://docs.phantom.com/solana/establishing-a-connection) - connection exposes the public key; each transaction requires separate user approval.

---

## 📋 Phase 2 Implementation Plan

### 2.1 Web3 Wallet Integration (Laravel)
- **Package:** `web3.php` or similar Solana PHP library
- **Features:**
  - Connect user's Phantom/Solflare wallet to app
  - Display wallet balance in ALTO
  - Store Solana public address in users table

### 2.2 Reward Smart Contract (Anchor/Rust)
- **Functionality:**
  - Mint ALTO tokens to user wallets upon trip completion
  - Anti-fraud: Verify trip data on-chain (optional)
  - Claim rewards: User can withdraw ALTO to external wallet

### 2.3 Leaderboard System (Laravel + Frontend)
- **Metrics:**
  - Total trips completed
  - Total ALTQ earned
  - Weekly/monthly rankings
  - Streak bonus (consecutive days playing)

### 2.4 Database Extensions
```sql
-- Add to users table
ALTER TABLE users ADD COLUMN solana_wallet VARCHAR(88) NULLABLE;
ALTER TABLE users ADD COLUMN altq_balance DECIMAL(20,6) DEFAULT 0;

-- Add to trips table
ALTER TABLE trips ADD COLUMN reward_amount DECIMAL(20,6) DEFAULT 0;
ALTER TABLE trips ADD COLUMN blockchain_tx_hash VARCHAR(255) NULLABLE;
ALTER TABLE trips ADD COLUMN blockchain_status ENUM('pending', 'confirmed', 'failed') DEFAULT 'pending';

-- New table for blockchain transactions
CREATE TABLE blockchain_transactions (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    trip_id BIGINT UNSIGNED NULLABLE,
    tx_hash VARCHAR(255) NOT NULL UNIQUE,
    amount_altq DECIMAL(20,6) NOT NULL,
    status ENUM('pending', 'confirmed', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (trip_id) REFERENCES trips(id)
);

-- New table for achievements
CREATE TABLE user_achievements (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    achievement_type VARCHAR(100),
    description TEXT,
    reward_altq DECIMAL(20,6),
    unlocked_at TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
```

---

## 🚀 Current Deployment Status

### Live Services
- ✅ **Domain:** HTTPS endpoint configured outside the repository
- ✅ **Database:** MariaDB (connection details stored outside the repository)
- ✅ **Authentication:** Google OAuth working
- ✅ **Admin portal:** Admin-only login, dashboard, users, and document review
- ✅ **Driver notices:** daily missing-documents notice via scheduler
- ✅ **Driver trip records:** start/complete API and private history (not a passenger booking/assignment flow)
- ✅ **Maps:** route/fare map plus approximate nearby available driver markers
- ⚠️ **Voice:** xAI STT code integrated; production `XAI_API_KEY` is missing, so mic transcription is not operational yet

### Infrastructure
- **Hosting:** Linux VPS (provider and addresses kept private)
- **OS:** Ubuntu 24.04.5 LTS
- **Web Server:** Apache 2.4 (mod_rewrite, mod_ssl, PHP-FPM)
- **SSL:** Let's Encrypt (auto-renew configured)
- **Mail:** Postfix (infrastructure ready, Gmail auth pending)
- **Scheduler:** Runs Laravel's scheduler every minute
- **Environment:** Production values and deployment settings are maintained outside the repository.

### Code Repositories
- **Local:** This workspace
- **Deployment Target:** Configured privately
- **Deployment Method:** Private deployment workflow

---

## 🔧 Next Immediate Actions
### Priority 0: Admin, Driver Documents, and Login Follow-ups
- [ ] Confirm production `APP_ENV` and `APP_DEBUG` settings
- [ ] Verify configured `GOOGLE_REDIRECT_URI` values match the main and admin callbacks
- [ ] Confirm logout, back button, and mode chooser behavior in a browser
- [ ] Build a separate driver document upload screen (currently in Ajustes)
- [ ] Browser-check admin dashboard, users, documents, and driver inbox
- [ ] Split throttle buckets (rides, driver, circuit, trips, friends)

### Priority 1: Finish Taxi MVP
- [ ] Configure the xAI key privately and verify the mic/STT flow end to end
- [ ] Define passenger and driver roles and profile fields
- [ ] Add passenger ride requests and driver accept/decline/assignment
- [ ] Add assigned-trip live location, route steps, ETA, and cancellation states
- [ ] Add rider and driver trip histories, safety/reporting, and payment policy
- [ ] Load-test nearby search and location heartbeat behavior for the expected driver count

### Priority 2: Taxi Release Readiness
- [ ] Add end-to-end tests for authorization, assignment races, stale GPS, and cancellation
- [ ] Verify mobile GPS/microphone permissions, poor network behavior, and privacy disclosures
- [ ] Confirm backup, monitoring, and rollback procedures

### Priority 3: Game and Token (After Taxi MVP)
- [ ] Confirm Mainnet token policy and custody
- [ ] Build rewards only after the ride lifecycle and anti-fraud rules are stable
- [ ] Add ALTQ balance, leaderboards, and achievements after Mainnet launch decisions

---

## 📚 Technology Stack Summary

| Layer | Technology |
|-------|-----------|
| **Backend** | Laravel 12, PHP 8.3.6 |
| **Database** | MariaDB 10.11.14 |
| **Auth** | Google OAuth 2.0, Laravel Socialite |
| **Frontend** | Bootstrap 5.3.3, Blade templates, Leaflet.js |
| **Maps** | Leaflet, OSRM, Geoapify, Photon |
| **Speech** | xAI Grok (grok-voice-transcribe-2.0) |
| **Blockchain** | Solana, SPL Token CLI |
| **Wallet** | Phantom/Solflare (Web3.js) |
| **Hosting** | Linux VPS, Ubuntu 24.04, Apache |
| **SSL** | Let's Encrypt |

---

## 📝 Developer Notes

### Deployment Workflow
Deployment commands, hostnames, filesystem paths, and access settings are maintained privately and are not stored in this repository.

### Database Connection
Production database host, name, username, and password are configured in the ignored `.env` file and are not stored in this repository.

### Environment (.env)
- APP_URL is configured privately for each environment.
- GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_REDIRECT_URI
- DB_CONNECTION=mysql and database connection values are configured privately.
- SESSION_DRIVER=database, SESSION_LIFETIME=43200

---

## 🎯 Long-Term Vision

1. **Taxi MVP:** Rider requests, driver matching, live trip, completion, history, and safety.
2. **Taxi launch:** Reliable operations, support, and measured expansion city by city.
3. **Game layer:** Optional rewards, achievements, and leaderboards after taxi workflows are proven.
4. **Token launch:** Mainnet token and reward distribution after policy, custody, and applicable legal review.

---

## 📞 Questions & Support

For deployment issues, database questions, or blockchain integration help:
- Consult the privately configured application and web-server logs.
- Use the authorized database access procedure for the target environment.
- Solana docs: https://solana.com/docs/

---

**Next Session:** Configure xAI privately and verify mic transcription, then design the passenger request and driver assignment flow. Mainnet token work remains deferred until the taxi MVP is complete.
