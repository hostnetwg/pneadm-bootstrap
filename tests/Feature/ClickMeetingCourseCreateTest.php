<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseOnlineDetails;
use App\Models\Instructor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ClickMeetingCourseCreateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        config([
            'services.clickmeeting.url' => 'https://api.clickmeeting.com/v1/',
            'services.clickmeeting.token' => 'test-api-key',
            'services.google_calendar.enabled' => false,
            'services.pnedu_frontend_url' => 'https://pnedu.pl',
        ]);
    }

    public function test_edit_shows_create_button_only_for_online_course_without_event_id(): void
    {
        $user = User::factory()->create();
        $course = $this->makeOnlineCourse();

        $this->actingAs($user)
            ->get(route('courses.edit', $course->id))
            ->assertOk()
            ->assertSee('Utwórz wydarzenie w ClickMeeting', false);

        CourseOnlineDetails::query()->create([
            'course_id' => $course->id,
            'platform' => 'ClickMeeting',
            'clickmeeting_event_id' => '10099001',
            'meeting_link' => 'https://pnedu.clickmeeting.com/juz-jest',
        ]);

        Http::fake([
            'api.clickmeeting.com/v1/conferences/10099001' => Http::response([
                'conference' => [
                    'id' => 10099001,
                    'room_url' => 'https://pnedu.clickmeeting.com/juz-jest',
                    'access_type' => 3,
                ],
            ], 200),
        ]);

        $this->actingAs($user)
            ->get(route('courses.edit', $course->id))
            ->assertOk()
            ->assertDontSee('Utwórz wydarzenie w ClickMeeting', false);
    }

    public function test_create_saves_closed_course_as_open_access_and_invites_presenter(): void
    {
        $user = User::factory()->create();
        $instructor = $this->makeInstructor();
        $course = $this->makeOnlineCourse('closed', $instructor->id);

        $this->fakeClickMeetingApi(10099011, 1);

        $this->actingAs($user)
            ->post(route('courses.create-clickmeeting-event', $course->id))
            ->assertRedirect(route('courses.edit', $course->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('course_online_details', [
            'course_id' => $course->id,
            'platform' => 'ClickMeeting',
            'clickmeeting_event_id' => '10099011',
            'meeting_link' => 'https://pnedu.clickmeeting.com/nowy-pokoj',
            'presenter_meeting_link' => 'https://pnedu.clickmeeting.com/nowy-pokoj/presenterhash12345678',
        ]);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.clickmeeting.com/v1/conferences'
                && $request->method() === 'POST'
                && (string) $request['access_type'] === '1'
                && $request['name'] === 'RP: Szkolenie bez pokoju [mgr Anna Nowak]';
        });
        Http::assertSent(function ($request) use ($instructor) {
            return str_contains($request->url(), '/invitation/email/pl')
                && $request['role'] === 'presenter'
                && $request['attendees'][0]['email'] === $instructor->email;
        });
    }

    public function test_create_uses_tokens_for_open_course(): void
    {
        $user = User::factory()->create();
        $instructor = $this->makeInstructor();
        $course = $this->makeOnlineCourse('open', $instructor->id);

        $this->fakeClickMeetingApi(10099012, 3);

        $this->actingAs($user)
            ->post(route('courses.create-clickmeeting-event', $course->id))
            ->assertRedirect(route('courses.edit', $course->id))
            ->assertSessionHas('success');

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.clickmeeting.com/v1/conferences'
                && $request->method() === 'POST'
                && (string) $request['access_type'] === '3'
                && $request['name'] === 'Szkolenie bez pokoju [mgr Anna Nowak]';
        });
    }

    public function test_conference_name_shortens_topic_and_keeps_instructor(): void
    {
        $instructor = $this->makeInstructor();
        $course = $this->makeOnlineCourse('closed', $instructor->id);
        $course->title = trim(str_repeat('Bardzo długi temat szkolenia rady pedagogicznej ', 5));
        $course->save();

        $name = app(\App\Services\ClickMeetingCourseCreateService::class)->conferenceName($course->fresh(['instructor']));

        $this->assertLessThanOrEqual(100, mb_strlen($name));
        $this->assertStringStartsWith('RP: ', $name);
        $this->assertStringEndsWith(' [mgr Anna Nowak]', $name);
        $this->assertStringNotContainsString($course->title, $name);
    }

    public function test_create_requires_instructor_and_does_not_call_api(): void
    {
        $user = User::factory()->create();
        $course = $this->makeOnlineCourse();

        Http::fake();

        $this->actingAs($user)
            ->post(route('courses.create-clickmeeting-event', $course->id))
            ->assertRedirect(route('courses.edit', $course->id))
            ->assertSessionHas('error');

        Http::assertNothingSent();
        $this->assertDatabaseMissing('course_online_details', [
            'course_id' => $course->id,
            'clickmeeting_event_id' => '10099011',
        ]);
    }

    public function test_create_does_not_save_event_when_api_fails(): void
    {
        $user = User::factory()->create();
        $instructor = $this->makeInstructor();
        $course = $this->makeOnlineCourse('open', $instructor->id);

        Http::fake([
            'api.clickmeeting.com/v1/conferences' => Http::response(['error' => 'nope'], 500),
        ]);

        $this->actingAs($user)
            ->post(route('courses.create-clickmeeting-event', $course->id))
            ->assertRedirect(route('courses.edit', $course->id))
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('course_online_details', [
            'course_id' => $course->id,
        ]);
    }

    private function fakeClickMeetingApi(int $eventId, int $accessType): void
    {
        Http::fake(function ($request) use ($eventId, $accessType) {
            $url = rtrim($request->url(), '/');
            if ($request->method() === 'POST' && $url === 'https://api.clickmeeting.com/v1/conferences') {
                return Http::response([
                    'room' => [
                        'id' => $eventId,
                        'name' => 'Szkolenie bez pokoju',
                        'room_url' => 'https://pnedu.clickmeeting.com/nowy-pokoj/',
                        'access_type' => $accessType,
                    ],
                ], 200);
            }
            if ($request->method() === 'GET' && $url === 'https://api.clickmeeting.com/v1/conferences/'.$eventId) {
                return Http::response([
                    'conference' => [
                        'id' => $eventId,
                        'room_url' => 'https://pnedu.clickmeeting.com/nowy-pokoj/',
                        'access_type' => $accessType,
                        'access_role_hashes' => [
                            'presenter' => 'presenterhash12345678',
                        ],
                    ],
                ], 200);
            }
            if (str_contains($url, '/invitation/email/pl')) {
                return Http::response(['status' => 'OK'], 200);
            }
            if ($request->method() === 'PUT' && $url === 'https://api.clickmeeting.com/v1/conferences/'.$eventId) {
                return Http::response(['room' => ['id' => $eventId]], 200);
            }

            return Http::response(['unexpected' => $url], 500);
        });
    }

    private function makeInstructor(): Instructor
    {
        return Instructor::query()->create([
            'title' => 'mgr',
            'first_name' => 'Anna',
            'last_name' => 'Nowak',
            'email' => 'anna.cm.'.uniqid('', true).'@example.test',
            'is_active' => true,
        ]);
    }

    private function makeOnlineCourse(string $category = 'open', ?int $instructorId = null): Course
    {
        $start = now()->addDays(7)->seconds(0);

        return Course::query()->create([
            'title' => 'Szkolenie bez pokoju',
            'description' => 'Test',
            'start_date' => $start,
            'end_date' => $start->copy()->addHours(3),
            'is_paid' => true,
            'type' => 'online',
            'category' => $category,
            'instructor_id' => $instructorId,
            'is_active' => true,
            'certificate_format' => '{nr}/{course_id}/{year}/PNE',
        ]);
    }
}
