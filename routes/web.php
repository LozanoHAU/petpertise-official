<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\PetController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Staff\AppointmentController as StaffAppointmentController;
use App\Http\Controllers\Staff\AuthController as StaffAuthController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\PatientController as StaffPatientController;
use App\Http\Controllers\Staff\PostController as StaffPostController;
use App\Http\Controllers\Staff\ProfileController as StaffProfileController;
use App\Http\Controllers\Staff\ScheduleSettingsController as StaffScheduleController;
use App\Http\Controllers\Staff\ServiceTransactionController as StaffTransactionController;
use App\Http\Middleware\EnsureStaffIsActive;
use Illuminate\Support\Facades\Route;



Route::get('/', [PostController::class, 'home'])->name('user.home');
Route::view('/services', 'user.services')->name('services');
Route::get('/about', AboutController::class)->name('about');
Route::get('/map', MapController::class)->name('map');

// Posts: disease advisories AND community events on one page. Public, so signed-out visitors can read them too.
// /posts?type=advisories|events filters it; /posts/{id} opens one advisory or one event.
Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
Route::get('/posts/{post}', [PostController::class, 'show'])->whereNumber('post')->name('posts.show');

// The old Events pages were merged into Posts. Old /events links (bookmarks, past emails) still work and redirect there.
Route::get('/events', fn () => redirect()->route('posts.index', ['type' => 'events'], 301))->name('events.index');
Route::get('/events/{post}', fn ($post) => redirect()->route('posts.show', $post, 301))->whereNumber('post')->name('events.show');

// Sign in / sign up: same page, different starting tab (the toggle switches between them)
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.access', ['mode' => 'signin'])->name('login');
    Route::view('/register', 'auth.access', ['mode' => 'signup'])->name('register');

    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Profile: overview, transaction history, edit details, photo, password (one page, ?tab= picks the section)
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:10,1')->name('profile.update');
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo');
    Route::delete('/profile/photo', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:10,1')->name('profile.password');

    // My Pets
    Route::get('/my-pets', [PetController::class, 'index'])->name('pets.index');
    Route::get('/my-pets/create', [PetController::class, 'create'])->name('pets.create');
    Route::post('/my-pets', [PetController::class, 'store'])->name('pets.store');
    Route::post('/my-pets/{pet}/photo', [PetController::class, 'updatePhoto'])->name('pets.photo');

    // Community events: sign up / cancel (the owner comes from the session; every pet is checked on the server)
    Route::get('/posts/{post}/signup', [EventController::class, 'start'])->whereNumber('post')->name('posts.signup.start'); // "Sign in to sign up" lands here, then returns to the event
    Route::post('/posts/{post}/signup', [EventController::class, 'signUp'])->whereNumber('post')->middleware('throttle:10,1')->name('posts.signup');
    Route::post('/posts/{post}/cancel', [EventController::class, 'cancel'])->whereNumber('post')->middleware('throttle:10,1')->name('posts.cancel');

    // Booking an appointment (service chosen on the Services page)
    Route::get('/book/{service}', [BookingController::class, 'create'])->name('book.create');
    Route::get('/book/{service}/availability', [BookingController::class, 'availability'])->name('book.availability');
    Route::post('/book/{service}', [BookingController::class, 'store'])->name('book.store');
    Route::get('/appointments/{appointment}/confirmation', [BookingController::class, 'confirmation'])->name('book.confirmation');
});

// Staff side (separate "staff" guard, so pet owners can never open these pages)
Route::prefix('staff')->name('staff.')->group(function () {
    Route::middleware('guest:staff')->group(function () {
        Route::view('/login', 'staff.login')->name('login');
        Route::post('/login', [StaffAuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    });

    Route::middleware(['auth:staff', EnsureStaffIsActive::class])->group(function () {
        Route::get('/', fn () => redirect()->route('staff.dashboard'));
        Route::get('/dashboard', StaffDashboardController::class)->name('dashboard');

        // Appointments + slot settings
        Route::get('/appointments', [StaffAppointmentController::class, 'index'])->name('appointments');
        Route::get('/appointments/slots', [StaffAppointmentController::class, 'slots'])->name('appointments.slots');
        Route::post('/appointments', [StaffAppointmentController::class, 'store'])->name('appointments.store');
        Route::patch('/appointments/{appointment}/status', [StaffAppointmentController::class, 'updateStatus'])->name('appointments.status');
        Route::patch('/appointments/{appointment}/reschedule', [StaffAppointmentController::class, 'reschedule'])->name('appointments.reschedule');

        // Patients: one page (directory, profile, log forms) updated in place
        Route::get('/patients', [StaffPatientController::class, 'index'])->name('patients');
        Route::post('/patients', [StaffPatientController::class, 'store'])->name('patients.store');
        Route::post('/patients/visits', [StaffPatientController::class, 'storeVisit'])->name('patients.visits.store');
        Route::post('/patients/vaccinations', [StaffPatientController::class, 'storeVaccination'])->name('patients.vaccinations.store');
        Route::put('/patients/visit-records/{consultation}', [StaffPatientController::class, 'updateVisit'])->name('patients.visits.update');
        Route::delete('/patients/visit-records/{consultation}', [StaffPatientController::class, 'destroyVisit'])->name('patients.visits.destroy');
        Route::put('/patients/vaccination-records/{vaccination}', [StaffPatientController::class, 'updateVaccination'])->name('patients.vaccinations.update');
        Route::delete('/patients/vaccination-records/{vaccination}', [StaffPatientController::class, 'destroyVaccination'])->name('patients.vaccinations.destroy');
        Route::post('/patients/{pet}/notify', [StaffPatientController::class, 'notifyOwner'])->name('patients.notify');
        Route::put('/patients/{pet}', [StaffPatientController::class, 'updatePet'])->name('patients.update');
        Route::put('/patients/{pet}/owner', [StaffPatientController::class, 'updateOwner'])->name('patients.owner.update');

        // Service Transactions: one page (list, detail, record / edit form) updated in place. Edit / delete rules live in ServiceTransaction::canBeChangedBy().
        Route::get('/transactions', [StaffTransactionController::class, 'index'])->name('transactions');
        Route::post('/transactions', [StaffTransactionController::class, 'store'])->name('transactions.store');
        Route::put('/transactions/{transaction}', [StaffTransactionController::class, 'update'])->name('transactions.update');
        Route::delete('/transactions/{transaction}', [StaffTransactionController::class, 'destroy'])->name('transactions.destroy');

        // Advisories & community events: one page (list, builder, preview) updated in place. Veterinarian only (checked in the controller).
        Route::get('/posts', [StaffPostController::class, 'index'])->name('posts');
        Route::post('/posts', [StaffPostController::class, 'store'])->name('posts.store');
        Route::post('/posts/images', [StaffPostController::class, 'uploadImage'])->name('posts.images');
        Route::put('/posts/{post}', [StaffPostController::class, 'update'])->name('posts.update');
        Route::patch('/posts/{post}/status', [StaffPostController::class, 'updateStatus'])->name('posts.status');
        Route::delete('/posts/{post}', [StaffPostController::class, 'destroy'])->name('posts.destroy');
        Route::patch('/posts/{post}/cancel', [StaffPostController::class, 'cancelEvent'])->name('posts.cancel');
        Route::patch('/posts/{post}/complete', [StaffPostController::class, 'completeEvent'])->name('posts.complete');
        Route::delete('/posts/{post}/signups/{registration}', [StaffPostController::class, 'removeSignup'])->name('posts.signups.destroy');

        // Profile: one page, five sections. Staff accounts (create / role / deactivate) are veterinarian only (checked in the controller).
        Route::get('/profile', [StaffProfileController::class, 'show'])->name('profile');
        Route::put('/profile', [StaffProfileController::class, 'update'])->middleware('throttle:10,1')->name('profile.update');
        Route::post('/profile/photo', [StaffProfileController::class, 'updatePhoto'])->name('profile.photo');
        Route::delete('/profile/photo', [StaffProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
        Route::put('/profile/password', [StaffProfileController::class, 'updatePassword'])->middleware('throttle:10,1')->name('profile.password');
        Route::put('/profile/security', [StaffProfileController::class, 'updateSecurity'])->name('profile.security');
        Route::put('/profile/notifications', [StaffProfileController::class, 'updateNotifications'])->name('profile.notifications');
        Route::post('/profile/staff', [StaffProfileController::class, 'storeMember'])->middleware('throttle:10,1')->name('profile.staff.store');
        Route::put('/profile/staff/{member}', [StaffProfileController::class, 'updateMember'])->name('profile.staff.update');
        Route::patch('/profile/staff/{member}/active', [StaffProfileController::class, 'toggleMember'])->name('profile.staff.toggle');

        Route::put('/schedule/hours', [StaffScheduleController::class, 'updateHours'])->name('schedule.hours');
        Route::post('/schedule/blocks', [StaffScheduleController::class, 'storeBlock'])->name('schedule.blocks.store');
        Route::put('/schedule/blocks/{block}', [StaffScheduleController::class, 'updateBlock'])->name('schedule.blocks.update');
        Route::delete('/schedule/blocks/{block}', [StaffScheduleController::class, 'destroyBlock'])->name('schedule.blocks.destroy');
        Route::post('/logout', [StaffAuthController::class, 'logout'])->name('logout');
    });
});
