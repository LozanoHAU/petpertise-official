<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Pet;
use App\Models\PetOwner;
use App\Models\Post;
use App\Models\Staff;
use App\Support\Clinic;
use App\Support\ClinicSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * End-to-end checks of every main feature: public pages, owner account, pets, booking,
 * events, profile, and the staff side (appointments, patients, transactions, posts, settings).
 */
class SystemTest extends TestCase
{
    use RefreshDatabase;

    private function owner(array $attrs = []): PetOwner
    {
        return PetOwner::create($attrs + [
            'full_name' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'password' => 'password123',
            'contact_number' => '09171234567',
            'address' => 'Street, Barangay, City',
        ]);
    }

    private function pet(PetOwner $owner, array $attrs = []): Pet
    {
        return Pet::create($attrs + [
            'owner_id' => $owner->owner_id,
            'pet_name' => 'Mochi',
            'species' => 'Dog',
            'breed' => 'Shih Tzu',
            'date_of_birth' => '2022-05-14',
            'gender' => 'Male',
        ]);
    }

    private function vet(array $attrs = []): Staff
    {
        return Staff::create($attrs + [
            'full_name' => 'Dr. Vet',
            'role' => 'Veterinarian',
            'email' => 'vet@clinic.test',
            'password' => 'password',
            'contact_number' => '09123456789',
        ])->fresh();
    }

    /** The next date with at least one free booking slot, and that slot. */
    private function nextSlot(): array
    {
        $schedule = app(ClinicSchedule::class);
        for ($d = 1; $d <= 14; $d++) {
            $date = today()->addDays($d);
            $slots = $schedule->slotTimes($date);
            if ($slots !== []) {
                return [$date->toDateString(), $slots[0]];
            }
        }
        $this->fail('No open slot in the next two weeks.');
    }

    // ------------------------------------------------------------------ Public pages + branding

    public function test_public_pages_load_and_show_the_clinic_from_config(): void
    {
        foreach (['/', '/services', '/map', '/posts', '/about', '/login', '/register', '/staff/login'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/')
            ->assertSee(config('clinic.home.hero_title'))
            ->assertSee(config('clinic.address'))
            ->assertSee(config('clinic.phone'))
            ->assertSee('Powered by Petpertise')
            ->assertSee(e(Clinic::directionsUrl()), false)
            ->assertSee(urlencode(config('clinic.map.query')), false);

        $this->get('/map')
            ->assertSee('Find ' . config('clinic.name'))
            ->assertSee('Get Directions');
    }

    public function test_changing_the_config_rebrands_the_site(): void
    {
        config([
            'clinic.name' => 'Sunrise Animal Hospital',
            'clinic.logo_title' => 'Sunrise',
            'clinic.address' => '12 Rizal Ave, Tarlac City',
            'clinic.phone' => '(045) 111-2222',
            'clinic.map.query' => null,
            'clinic.map.lat' => 15.48,
            'clinic.map.lng' => 120.59,
            'clinic.colors.primary' => '#008060',
            'clinic.city' => 'Tarlac',
            'clinic.address_short' => 'Rizal Ave, Tarlac City',
            'clinic.short_name' => 'Sunrise',
            'clinic.home.hero_title' => 'Welcome to Sunrise',
            'clinic.home.tagline' => 'Caring for Tarlac pets',
            'clinic.home.story' => ['Sunrise Animal Hospital has cared for pets since 1999.'],
        ]);

        $page = $this->get('/')->assertOk();
        $page->assertSee('Sunrise Animal Hospital')
            ->assertSee('Welcome to Sunrise')
            ->assertSee('12 Rizal Ave, Tarlac City')
            ->assertSee('(045) 111-2222')
            ->assertSee('--clinic-primary: #008060', false)
            ->assertSee(urlencode('15.48,120.59'), false)
            ->assertDontSee('Mabalacat');

        foreach (['/services', '/map', '/posts', '/about', '/login'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Mabalacat');
        }
    }

    public function test_hours_shown_on_the_site_follow_the_staff_schedule(): void
    {
        $this->assertSame('8:00 AM to 5:00 PM, Mondays to Saturdays', Clinic::hoursSummary());

        // Staff change Saturday hours in Slot settings
        $this->actingAs($this->vet(), 'staff')->put(route('staff.schedule.hours'), [
            'slot_minutes' => 30,
            'hours' => collect(range(1, 7))->mapWithKeys(fn ($d) => [$d => match (true) {
                $d <= 5 => ['open' => 1, 'opens' => '08:00', 'closes' => '17:00'],
                $d === 6 => ['open' => 1, 'opens' => '09:00', 'closes' => '12:00'],
                default => ['opens' => null, 'closes' => null],
            }])->all(),
        ])->assertSessionHasNoErrors();

        \Illuminate\Support\Once::flush();
        $this->app->forgetInstance(ClinicSchedule::class);

        $this->get('/')->assertSee('Mondays to Fridays: 8:00 AM to 5:00 PM; Saturdays: 9:00 AM to 12:00 PM');
    }

    // ------------------------------------------------------------------ Owner account

    public function test_owner_can_register_sign_in_and_sign_out(): void
    {
        $this->post('/register', [
            'full_name' => 'Maria Santos',
            'email' => 'maria@example.com',
            'contact_number' => '09181234567',
            'address' => 'Somewhere',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('user.home'));
        $this->assertAuthenticated();

        $this->post('/logout')->assertRedirect(route('user.home'));
        $this->assertGuest();

        $this->post('/login', ['email' => 'maria@example.com', 'password' => 'wrong'])->assertSessionHasErrors(['email'], null, 'login');
        $this->assertGuest();

        $this->post('/login', ['email' => 'maria@example.com', 'password' => 'secret123'])->assertRedirect(route('user.home'));
        $this->assertAuthenticated();
    }

    public function test_signed_in_nav_and_member_pages(): void
    {
        $owner = $this->owner();
        $this->pet($owner);

        $this->actingAs($owner);
        $this->get('/')->assertSee('My Pets')->assertSee('Sign Out');
        $this->get('/my-pets')->assertOk()->assertSee('Mochi')->assertSee('Registered at ' . config('clinic.name'));
        $this->get('/my-pets/create')->assertOk();
        $this->get('/profile')->assertOk();
    }

    public function test_guests_are_sent_to_sign_in_for_member_pages(): void
    {
        foreach (['/my-pets', '/profile', '/book/vaccination'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    // ------------------------------------------------------------------ Pets, booking

    public function test_owner_can_add_a_pet(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->post('/my-pets', [
            'pet_name' => 'Luna',
            'species' => 'Cat',
            'breed' => 'Persian',
            'date_of_birth' => '2023-01-10',
            'gender' => 'Female',
        ])->assertRedirect();

        $this->assertDatabaseHas('pets', ['owner_id' => $owner->owner_id, 'pet_name' => 'Luna']);
    }

    public function test_owner_can_book_an_appointment_and_the_slot_is_then_taken(): void
    {
        Log::spy();
        $owner = $this->owner();
        $pet = $this->pet($owner);
        [$date, $time] = $this->nextSlot();

        $this->actingAs($owner);
        $this->get('/book/comprehensive-wellness-exam')->assertOk();
        $this->getJson('/book/comprehensive-wellness-exam/availability')->assertOk();

        $response = $this->post('/book/comprehensive-wellness-exam', [
            'date' => $date, 'time' => $time, 'pet_id' => $pet->pet_id,
            'symptoms' => [config('clinic.symptoms')[0]],
        ]);
        $appointment = Appointment::firstOrFail();
        $response->assertRedirect(route('book.confirmation', $appointment));
        $this->get(route('book.confirmation', $appointment))->assertOk()->assertSee(config('clinic.name'));

        // Text message starts with the clinic's name, not the product name
        Log::shouldHaveReceived('info')->withArgs(fn ($msg) => str_contains($msg, config('clinic.short_name') . ':'))->atLeast()->once();

        // Same slot cannot be booked twice
        $other = $this->pet($owner, ['pet_name' => 'Kiko']);
        $this->post('/book/comprehensive-wellness-exam', ['date' => $date, 'time' => $time, 'pet_id' => $other->pet_id]);
        $this->assertSame(1, Appointment::count());
    }

    public function test_owner_cannot_book_for_someone_elses_pet_or_see_their_confirmation(): void
    {
        $me = $this->owner();
        $stranger = $this->owner(['email' => 'other@example.com']);
        $theirPet = $this->pet($stranger);
        [$date, $time] = $this->nextSlot();

        $this->actingAs($me)->post('/book/vaccination', ['date' => $date, 'time' => $time, 'pet_id' => $theirPet->pet_id])
            ->assertSessionHasErrors('pet_id');

        $appointment = Appointment::create([
            'pet_id' => $theirPet->pet_id, 'purpose' => 'Vaccination',
            'appointment_date' => $date, 'appointment_time' => $time, 'status' => 'Scheduled',
        ]);
        $this->get(route('book.confirmation', $appointment))->assertNotFound();
    }

    // ------------------------------------------------------------------ Profile

    public function test_owner_can_update_details_and_password(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $this->put('/profile', [
            'full_name' => 'Juan D. Cruz', 'email' => 'juan@example.com',
            'contact_number' => '09170000000', 'address' => 'New address',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Juan D. Cruz', $owner->fresh()->full_name);

        $this->put('/profile/password', [
            'current_password' => 'password123', 'password' => 'newpass456', 'password_confirmation' => 'newpass456',
        ])->assertSessionHasNoErrors();
    }

    // ------------------------------------------------------------------ Staff side

    public function test_staff_sign_in_and_all_staff_pages_load(): void
    {
        $this->vet();

        $this->post('/staff/login', ['email' => 'vet@clinic.test', 'password' => 'wrong'])->assertSessionHasErrors(['email'], null, 'login');
        $this->post('/staff/login', ['email' => 'vet@clinic.test', 'password' => 'password'])->assertRedirect(route('staff.dashboard'));
        // Each real request reloads the signed-in account; do the same here instead of reusing the login request's copy.
        $this->actingAs(Staff::firstOrFail()->fresh(), 'staff');

        foreach (['dashboard', 'appointments', 'patients', 'transactions', 'posts', 'profile'] as $page) {
            $this->get(route('staff.' . $page))->assertOk()->assertSee(config('clinic.name'));
        }

        // An owner session cannot open staff pages
        $this->post(route('staff.logout'));
        $this->actingAs($this->owner())->get(route('staff.dashboard'))->assertRedirect(route('staff.login'));
    }

    public function test_staff_appointment_flow_and_service_transaction(): void
    {
        $vet = $this->vet();
        $owner = $this->owner();
        $pet = $this->pet($owner);
        [$date, $time] = $this->nextSlot();

        $this->actingAs($vet, 'staff');
        $this->getJson(route('staff.appointments.slots', ['date' => $date]))->assertOk()->assertJsonStructure(['slots']);

        $this->post(route('staff.appointments.store'), [
            'owner_id' => $owner->owner_id, 'pet_id' => $pet->pet_id,
            'service' => 'vaccination', 'date' => $date, 'time' => $time,
        ])->assertSessionHasNoErrors();
        $appointment = Appointment::firstOrFail();

        // Move it to the next free slot that day / later
        $slots = app(ClinicSchedule::class)->slotTimes(Carbon::parse($date));
        $this->patch(route('staff.appointments.reschedule', $appointment), ['date' => $date, 'time' => $slots[1]])->assertSessionHasNoErrors();
        $this->assertSame($slots[1], substr($appointment->fresh()->appointment_time, 0, 5));

        // Completing needs a visit on or after today; set the date to today for the transaction rules
        $appointment->update(['appointment_date' => today()->toDateString()]);
        $this->patch(route('staff.appointments.status', $appointment), ['status' => 'Completed'])->assertSessionHasNoErrors();
        $this->assertSame('Completed', $appointment->fresh()->status);

        $this->post(route('staff.transactions.store'), [
            'appointment_id' => $appointment->appointment_id,
            'transaction_date' => today()->toDateString(),
            'items' => [['name' => 'Vaccination', 'price' => '450.00'], ['name' => 'Consultation', 'price' => '300']],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('service_transactions', ['appointment_id' => $appointment->appointment_id, 'total_amount' => 750]);

        // The owner sees it under Profile > Transactions
        $this->actingAs($owner)->get('/profile?tab=transactions')->assertOk()->assertSee('750');
    }

    public function test_staff_patient_records(): void
    {
        $vet = $this->vet();
        $this->actingAs($vet, 'staff');

        $this->post(route('staff.patients.store'), [
            'owner_id' => 'new', 'owner_name' => 'Pedro Penduko', 'owner_email' => 'pedro@example.com',
            'owner_contact' => '09190000000', 'owner_address' => 'Somewhere',
            'pet_name' => 'Bantay', 'species' => 'Dog', 'breed' => 'Aspin', 'date_of_birth' => '2021-03-03', 'gender' => 'Male',
        ])->assertSessionHasNoErrors();
        $pet = Pet::where('pet_name', 'Bantay')->firstOrFail();

        $this->post(route('staff.patients.visits.store'), [
            'pet_id' => $pet->pet_id, 'visit_date' => today()->toDateString(), 'diagnosis' => 'Healthy',
        ])->assertSessionHasNoErrors();

        $this->post(route('staff.patients.vaccinations.store'), [
            'pet_id' => $pet->pet_id, 'vaccine_name' => 'Rabies', 'date_administered' => today()->toDateString(),
            'next_due_date' => today()->addYear()->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('consultations', ['pet_id' => $pet->pet_id, 'diagnosis' => 'Healthy']);
        $this->assertDatabaseHas('vaccinations', ['pet_id' => $pet->pet_id, 'vaccine_name' => 'Rabies']);
        $this->get(route('staff.patients', ['pet' => $pet->pet_id]))->assertOk()->assertSee('Bantay');
    }

    public function test_vet_publishes_an_advisory_and_an_event_owners_can_join(): void
    {
        $vet = $this->vet();
        $owner = $this->owner();
        $pet = $this->pet($owner);
        $blocks = json_encode([['layout' => 1, 'sections' => [['type' => 'text', 'text' => 'Watch out for parvo.']]]]);

        $this->actingAs($vet, 'staff');
        $this->post(route('staff.posts.store'), ['type' => 'Advisory', 'title' => 'Parvo alert', 'blocks' => $blocks, 'intent' => 'publish'])
            ->assertSessionHasNoErrors();
        $this->post(route('staff.posts.store'), [
            'type' => 'Community Event', 'title' => 'Free anti-rabies drive', 'blocks' => $blocks, 'intent' => 'publish',
            'event_date' => today()->addDays(10)->toDateString(), 'start_time' => '09:00', 'end_time' => '12:00',
            'location' => 'City Plaza', 'capacity' => 20,
        ])->assertSessionHasNoErrors();

        $advisory = Post::where('title', 'Parvo alert')->firstOrFail();
        $event = Post::where('title', 'Free anti-rabies drive')->firstOrFail();
        $this->assertSame('Live', $advisory->status);

        // Public can read both; the home page lists the advisory
        auth('staff')->logout();
        $this->get('/')->assertSee('Parvo alert');
        $this->get('/posts')->assertOk()->assertSee('Free anti-rabies drive');
        $this->get(route('posts.show', $advisory))->assertOk()->assertSee('Watch out for parvo.');

        // Owner signs a pet up, then cancels
        $this->actingAs($owner);
        $this->post(route('posts.signup', $event), ['pets' => [$pet->pet_id]])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('event_registrations', 1);
        $this->post(route('posts.cancel', $event), ['pets' => [$pet->pet_id]])->assertSessionHasNoErrors();
    }

    public function test_staff_can_add_a_team_member_and_block_time(): void
    {
        $this->actingAs($this->vet(), 'staff');

        $this->post(route('staff.profile.staff.store'), [
            'full_name' => 'Ana Reyes', 'email' => 'ana@clinic.test', 'contact_number' => '09170001111', 'role' => 'Vet Assistant',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('staff', ['email' => 'ana@clinic.test', 'role' => 'Vet Assistant']);

        [$date] = $this->nextSlot();
        $this->post(route('staff.schedule.blocks.store'), [
            'reason' => 'Staff meeting', 'block_date' => $date, 'start_time' => '13:00', 'end_time' => '14:00',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('blocked_slots', ['reason' => 'Staff meeting']);
    }
}
