<?php

use App\Models\User;
use App\Modules\InstitutionalManagement\Models\Institution;
use App\Modules\InstitutionalManagement\Models\SchoolCalendar;
use App\Modules\InstitutionalManagement\Models\SchoolCalendarEvent;
use App\Modules\InstitutionalManagement\Models\SchoolYear;
use App\Modules\InstitutionalManagement\Services\SchoolCalendarService;
use App\Support\Tenancy\TenantContext;
use Carbon\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('isolates school years, calendar events, and seeded holidays by institution', function (): void {
    $institutions = [];
    foreach (['A', 'B'] as $suffix) {
        $school = Institution::create(['name' => "CALENDARIO $suffix", 'country' => 'PERU', 'address' => 'DIR', 'is_active' => true]);
        $director = User::factory()->create();
        grantMembership($director, $school);
        $this->flushSession();
        $this->actingAs($director)->post(route('institutional.school-years.store'), [
            'name' => "2027 $suffix",
            'code' => "2027$suffix",
            'starts_at' => '2027-03-01',
            'ends_at' => '2027-12-20',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $year = SchoolYear::where('institution_id', $school->id)->sole();
        $calendar = SchoolCalendar::where('school_year_id', $year->id)->sole();
        $holidays = $calendar->events()->where('event_type', 'HOLIDAY')->get();
        expect($holidays)->not->toBeEmpty()
            ->and($holidays->pluck('institution_id')->map(fn ($id) => (int) $id)->unique()->values()->all())->toBe([$school->id]);

        $payload = [
            'school_calendar_id' => $calendar->id,
            'title' => "EVENTO $suffix",
            'event_type' => 'INSTITUTIONAL_EVENT',
            'scope' => 'INSTITUTIONAL',
            'start_date' => '2027-06-15',
            'end_date' => '2027-06-15',
            'affects_attendance' => $suffix === 'A',
        ];
        $this->post(route('institutional.calendar.events.store'), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $event = SchoolCalendarEvent::where('title', "EVENTO $suffix")->sole();
        expect((int) $event->getAttribute('institution_id'))->toBe($school->id);
        $institutions[$suffix] = compact('school', 'year', 'calendar', 'event', 'payload');
    }

    $a = $institutions['A'];
    $b = $institutions['B'];
    $this->get(route('institutional.calendar.index', ['school_year_id' => $b['year']->id, 'year' => 2027, 'month' => 6]))
        ->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('institutional/Calendar')
        ->has('schoolYears', 1)->where('schoolYears.0.id', $b['year']->id)
        ->where('calendar.id', $b['calendar']->id)
        ->where('monthEvents', fn ($events) => collect($events)->pluck('id')->contains($b['event']->id)
            && ! collect($events)->pluck('id')->contains($a['event']->id))
        ->where('allEvents', fn ($events) => ! collect($events)->pluck('id')->contains($a['event']->id)));

    $this->get(route('institutional.calendar.index', ['school_year_id' => $a['year']->id]))->assertNotFound();
    $this->put(route('institutional.calendar.events.update', $a['event']), [])->assertNotFound();
    $this->delete(route('institutional.calendar.events.destroy', $a['event']))->assertNotFound();
    $this->post(route('institutional.calendar.events.store'), $a['payload'])->assertSessionHasErrors(['school_calendar_id']);
    $this->assertDatabaseHas('school_calendar_events', ['id' => $a['event']->id, 'title' => 'EVENTO A']);

    foreach ([$a, $b] as $data) {
        $data['year']->update(['status' => 'ACTIVE']);
    }
    $service = app(SchoolCalendarService::class);
    $date = Carbon::parse('2027-06-15', 'America/Lima');
    app(TenantContext::class)->runFor($b['school']->id, function () use ($service, $date, $a, $b): void {
        expect($service->isSchoolDay($date))->toBeTrue()
            ->and($service->isSchoolDay($date, $a['school']->id))->toBeFalse()
            ->and($service->isAttendanceAffected($date))->toBeFalse()
            ->and($service->isAttendanceAffected($date, $a['school']->id))->toBeTrue()
            ->and($service->getEventsForDate($date)->modelKeys())->toBe([$b['event']->id]);
    });
});
