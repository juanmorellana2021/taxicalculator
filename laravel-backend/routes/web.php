<?php

use App\Http\Controllers\AccountModeController;
use App\Http\Controllers\AltoqueController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DriverDocumentReviewController as AdminDriverDocumentReviewController;
use App\Http\Controllers\Admin\FareController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\DriverAvailabilityController;
use App\Http\Controllers\DriverClientController;
use App\Http\Controllers\DriverDocumentController;
use App\Http\Controllers\DriverVehicleController;
use App\Http\Controllers\FriendController;
use App\Http\Controllers\FareQuoteController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CircuitController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PasswordChallengeController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\RideOfferController;
use App\Http\Controllers\RideRequestController;
use App\Http\Controllers\TripController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Admin dashboard. Served on ALTOQUE_ADMIN_DOMAIN when set, otherwise under /admin.
Route::group([
    'domain' => config('altoque_admin.domain'),
    'prefix' => config('altoque_admin.domain') ? null : 'admin',
    'as' => 'admin.',
], function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'passwordLogin'])->middleware('throttle:6,1,auth-password-login')->name('login.store');
        Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirectToGoogle'])->name('auth.google.redirect');
        Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
    });

    Route::middleware(['auth:web', 'admin'])->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/tarifas', [FareController::class, 'edit'])->name('fares.edit');
        Route::put('/tarifas', [FareController::class, 'update'])->name('fares.update');
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::post('/users/{user}/messages', [AdminUserController::class, 'sendMessage'])->name('users.messages');
        Route::get('/documents/{document}/file', [AdminDriverDocumentReviewController::class, 'file'])->name('documents.file');
        Route::post('/documents/{document}/approve', [AdminDriverDocumentReviewController::class, 'approve'])->name('documents.approve');
        Route::post('/documents/{document}/reject', [AdminDriverDocumentReviewController::class, 'reject'])->name('documents.reject');
    });
});

// Driver login host. Served only when ALTOQUE_DRIVER_DOMAIN is set. Login and signup here create driver accounts.
if (config('altoque_driver.domain')) {
    Route::domain(config('altoque_driver.domain'))->as('driver.')->group(function () {
        Route::get('/', fn () => redirect()->route(auth()->check() ? 'altoque' : 'driver.login'))->name('home');
        Route::middleware('guest')->group(function () {
            Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
            Route::post('/login', [AuthController::class, 'passwordLogin'])->middleware('throttle:6,1,auth-password-login')->name('login.store');
            Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
            Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1,auth-register')->name('register.store');
            Route::post('/register/account', [AuthController::class, 'startDriverRegistration'])->middleware('throttle:6,1,auth-register')->name('register.account');
            Route::get('/register/vehicle', [AuthController::class, 'showDriverVehicle'])->name('register.vehicle');
            Route::post('/register/vehicle', [AuthController::class, 'completeDriverRegistration'])->middleware('throttle:6,1,auth-register')->name('register.vehicle.store');
            Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirectToGoogle'])->name('auth.google.redirect');
            Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
        });
    });
}

Route::get('/', function () {
    return redirect()->route('altoque');
});

Route::get('/terminos', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/privacidad', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::middleware('auth:web')->controller(LegalController::class)->group(function () {
    Route::get('/acuerdos', 'show')->name('legal.acceptance');
    Route::post('/acuerdos', 'accept')->name('legal.accept');
});

Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'passwordLogin')->middleware('throttle:6,1,auth-password-login')->name('login.store');
    Route::get('/register', 'showRegister')->name('register');
    Route::post('/register', 'register')->middleware('throttle:6,1,auth-register')->name('register.store');
});

Route::controller(PasswordResetController::class)->group(function () {
    Route::get('/forgot-password', 'requestForm')->name('password.request');
    Route::post('/forgot-password', 'sendLink')->middleware('throttle:6,1,password-reset-request')->name('password.email');
    Route::get('/reset-password/{token}', 'resetForm')->name('password.reset');
    Route::post('/reset-password', 'reset')->middleware('throttle:6,1,password-reset')->name('password.update');
});

Route::middleware('auth:web')->group(function () {
    Route::get('/email/verify', function (Request $request) {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('altoque');
        }

        return view('auth.verify-email');
    })->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('altoque')->with('status', 'email-verified');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');

    Route::post('/email/verification-notification', function (Request $request) {
        if (!$request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('status', 'verification-link-sent');
    })->middleware('throttle:6,1')->name('verification.send');

    Route::post('/logout', [AuthController::class, 'logoutPage'])->name('logout');
});

Route::get('/dashboard', function () {
    return redirect()->route('altoque');
})->middleware(['auth:web', 'verified'])->name('dashboard');

Route::get('/altoque', [AccountModeController::class, 'home'])->name('altoque');

Route::get('/altoque/modo', [AccountModeController::class, 'choose'])
    ->middleware('auth:web')
    ->name('altoque.mode');

Route::middleware('auth:web')->controller(DriverVehicleController::class)->group(function () {
    Route::get('/altoque/vehiculo', 'edit')->name('altoque.vehicle.edit');
    Route::put('/altoque/vehiculo', 'update')->name('altoque.vehicle.update');
});

Route::middleware('auth:web')->controller(DriverClientController::class)->group(function () {
    Route::get('/altoque/libro', 'book')->name('altoque.book');
    Route::post('/altoque/libro', 'store')->name('altoque.book.store');
    Route::post('/altoque/libro/transferir', 'transfer')->name('altoque.book.transfer');
    Route::post('/altoque/libro/transferencias/{transfer}/{decision}', 'respondTransfer')->name('altoque.book.transfer.respond');
    Route::post('/altoque/libro/{client}/viaje', 'sendRide')->name('altoque.book.ride');
    Route::patch('/altoque/libro/{client}', 'update')->name('altoque.book.update');
    Route::delete('/altoque/libro/{client}', 'destroy')->name('altoque.book.destroy');
    Route::get('/altoque/mis-conductores', 'drivers')->name('altoque.drivers');
    Route::post('/altoque/mis-conductores/{client}/{decision}', 'respond')->name('altoque.drivers.respond');
});

// Driver document upload has its own page, separate from the map and account menu.
Route::get('/altoque/documentos', function (Request $request) {
    if ($request->user()->role !== 'driver') {
        return redirect()->route('altoque');
    }

    return response()->view('altoque.documents')
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
})->middleware('auth:web')->name('altoque.documents');

Route::prefix('altoque/api')->name('altoque.api.')->controller(AltoqueController::class)->group(function () {
    Route::get('/destination-suggestions', 'destinationSuggestions')->middleware('throttle:240,1')->name('destination-suggestions');
    Route::post('/transcribe-destination', 'transcribeDestination')->middleware('throttle:20,1')->name('transcribe-destination');
});

Route::get('/altoque/api/taxis/nearby', [DriverAvailabilityController::class, 'nearby'])
    ->middleware('throttle:60,1')
    ->name('altoque.api.taxis.nearby');

Route::get('/altoque/api/fare-quote', [FareQuoteController::class, 'show'])
    ->middleware('throttle:60,1,fare-quote')
    ->name('altoque.api.fare-quote');

Route::put('/altoque/api/account/mode', [AccountModeController::class, 'update'])
    ->middleware(['auth:web', 'throttle:10,1,account-mode'])
    ->name('altoque.api.account.mode');

Route::prefix('altoque/api/preferences')->name('altoque.api.preferences.')->middleware(['auth:web', 'throttle:60,1,preferences'])->controller(PreferenceController::class)->group(function () {
    Route::post('/initialize', 'initialize')->name('initialize');
    Route::put('/', 'update')->name('update');
    Route::put('/rates', 'rates')->name('rates');
    Route::post('/meter-recommendation', 'meterRecommendation')->name('meter-recommendation');
});

Route::prefix('altoque/api/driver')->name('altoque.api.driver.')->middleware(['auth:web', 'throttle:30,1'])->controller(DriverAvailabilityController::class)->group(function () {
    Route::get('/availability', 'status')->name('availability');
    Route::post('/availability', 'setAvailability')->name('availability.update');
    Route::post('/location', 'updateLocation')->name('location');
});

Route::prefix('altoque/api/rides')->name('altoque.api.rides.')->middleware(['auth:web', 'throttle:60,1'])->controller(RideRequestController::class)->group(function () {
    Route::get('/active', 'active')->name('active');
    Route::get('/nearby', 'nearby')->name('nearby');
    Route::post('/', 'store')->name('store');
    Route::post('/{ride}/accept', 'accept')->name('accept');
    Route::post('/{ride}/start', 'start')->name('start');
    Route::post('/{ride}/complete', 'complete')->name('complete');
    Route::post('/{ride}/cancel', 'cancel')->name('cancel');
    Route::post('/{ride}/circuit-stops/{stop}/check-in', 'checkInCircuitStop')->middleware('throttle:20,1')->name('circuit-stops.check-in');
    Route::get('/{ride}/messages', 'messages')->name('messages');
    Route::post('/{ride}/messages', 'sendMessage')->middleware('throttle:30,1')->name('messages.store');
});

Route::prefix('altoque/api/rides')->name('altoque.api.rides.')->middleware(['auth:web'])->controller(RideOfferController::class)->group(function () {
    Route::get('/{ride}/offers', 'index')->middleware('throttle:60,1,ride-offers')->name('offers.index');
    Route::post('/{ride}/offers/passenger', 'storePassengerOffer')->middleware('throttle:20,1,ride-offer-create')->name('offers.passenger');
    Route::post('/{ride}/offers/driver', 'storeDriverOffer')->middleware('throttle:20,1,ride-offer-create')->name('offers.driver');
    Route::post('/{ride}/offers/{offer}/accept', 'acceptDriverOffer')->middleware('throttle:60,1,ride-offers')->name('offers.accept');
    Route::post('/{ride}/offers/{offer}/withdraw', 'withdraw')->middleware('throttle:60,1,ride-offers')->name('offers.withdraw');
});

Route::prefix('altoque/api/wallet')->name('altoque.api.wallet.')->middleware(['auth:web', 'throttle:30,1'])->controller(WalletController::class)->group(function () {
    Route::get('/', 'show')->name('show');
    Route::put('/address', 'saveWalletAddress')->name('address.update');
    Route::delete('/address', 'removeWalletAddress')->name('address.destroy');
    Route::put('/payout-account', 'savePayoutAccount')->name('payout-account.update');
});

Route::prefix('altoque/api/friends')->name('altoque.api.friends.')->middleware(['auth:web', 'throttle:60,1'])->controller(FriendController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/search', 'search')->middleware('throttle:30,1')->name('search');
    Route::get('/invite', 'invite')->name('invite');
    Route::post('/invite', 'redeemInvite')->middleware('throttle:20,1')->name('invite.redeem');
    Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
    Route::post('/messages/{message}/report', 'report')->middleware('throttle:20,1')->name('report');
    Route::post('/{friendship}/accept', 'accept')->name('accept');
    Route::post('/{friendship}/decline', 'decline')->name('decline');
    Route::post('/{friendship}/block', 'block')->name('block');
    Route::delete('/{friendship}', 'destroy')->name('destroy');
    Route::get('/{friendship}/messages', 'messages')->name('messages');
    Route::post('/{friendship}/messages', 'sendMessage')->middleware('throttle:30,1')->name('messages.store');
});

Route::prefix('altoque/api/circuit')->name('altoque.api.circuit.')->middleware(['auth:web', 'throttle:30,1'])->controller(CircuitController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::put('/', 'join')->name('join');
    Route::delete('/', 'leave')->name('leave');
});

Route::prefix('altoque/api/trips')->name('altoque.api.trips.')->middleware(['auth:web', 'throttle:30,1'])->controller(TripController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::post('/{trip}/complete', 'complete')->name('complete');
});

Route::prefix('altoque/api/messages')->name('altoque.api.messages.')->middleware(['auth:web', 'throttle:30,1,inbox'])->controller(MessageController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/{message}/read', 'markRead')->name('read');
});

Route::prefix('altoque/api/driver/documents')->name('altoque.api.driver.documents.')->middleware(['auth:web', 'throttle:20,1,driver-documents'])->controller(DriverDocumentController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
});

Route::prefix('auth')->name('auth.')->controller(AuthController::class)->group(function () {
    Route::middleware('auth:web')->group(function () {
        Route::get('/me', 'me')->name('me');
        Route::post('/logout', 'logout')->name('logout');
    });

});

Route::middleware('guest')->prefix('auth')->name('auth.')->controller(PasswordChallengeController::class)->group(function () {
    Route::get('/code', 'show')->name('challenge');
    Route::post('/code', 'verify')->middleware('throttle:10,1,auth-verify-code')->name('challenge.verify');
});

Route::prefix('auth/google')->name('auth.google.')->controller(GoogleAuthController::class)->middleware('guest')->group(function () {
    Route::get('/redirect', 'redirectToGoogle')->name('redirect');
    Route::get('/callback', 'handleGoogleCallback')->name('callback');
});
