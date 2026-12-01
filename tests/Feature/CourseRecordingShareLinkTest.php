<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseRecordingShareLink;
use App\Models\CourseVideo;
use App\Models\Instructor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CourseRecordingShareLinkTest extends TestCase
{
    use RefreshDatabase;

    private int $outputBufferLevel = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->outputBufferLevel = ob_get_level();
        config(['services.pnedu_frontend_url' => 'http://edu.localhost:8081']);
        Carbon::setTestNow(Carbon::parse('2026-12-01 12:00:00', 'Europe/Warsaw'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        while (ob_get_level() > $this->outputBufferLevel) {
            ob_end_clean();
        }
        parent::tearDown();
    }

    public function test_guest_cannot_create_a_share_link(): void
    {
        $course = $this->createCourse();

        $this->post(route('courses.recording-share-links.store', $course), [
            'school_name' => 'SP 1',
            'expires_on' => '2026-12-20',
        ])->assertRedirect(route('login'));
    }

    public function test_admin_creates_one_link_per_school_without_showing_the_password(): void
    {
        $user = $this->actingAdmin();
        $course = $this->createCourse();
        $this->addVideo($course);

        $this->actingAs($user)
            ->post(route('courses.recording-share-links.store', $course), [
                'school_name' => 'SP 12 w Gdańsku',
                'expires_on' => '2026-12-20',
                'password' => 'tajne-haslo',
            ])
            ->assertRedirect(route('courses.show', $course));

        $this->actingAs($user)
            ->post(route('courses.recording-share-links.store', $course), [
                'school_name' => 'SP 4 w Sopocie',
                'expires_on' => '2026-12-31',
            ])
            ->assertRedirect(route('courses.show', $course));

        $links = CourseRecordingShareLink::query()->where('course_id', $course->id)->orderBy('id')->get();
        $this->assertCount(2, $links);
        $this->assertTrue(Hash::check('tajne-haslo', (string) $links[0]->password_hash));
        $this->assertNull($links[1]->password_hash);
        $this->assertNotSame($links[0]->token, $links[1]->token);
        $this->assertSame(0, $links[0]->play_count);

        $this->actingAs($user)
            ->get(route('courses.show', $course))
            ->assertOk()
            ->assertSee('Link do nagrania dla szkoły', false)
            ->assertSee('SP 12 w Gdańsku', false)
            ->assertSee('SP 4 w Sopocie', false)
            ->assertSee('http://edu.localhost:8081/nagranie/'.$links[0]->token, false)
            ->assertDontSee('tajne-haslo', false);
    }

    public function test_link_requires_a_recording_and_a_date_that_is_not_in_the_past(): void
    {
        $user = $this->actingAdmin();
        $course = $this->createCourse();

        $this->actingAs($user)
            ->post(route('courses.recording-share-links.store', $course), [
                'school_name' => 'SP 1',
                'expires_on' => '2026-12-20',
            ])
            ->assertRedirect(route('courses.show', $course))
            ->assertSessionHas('error');

        $this->assertSame(0, CourseRecordingShareLink::query()->count());

        $this->addVideo($course);

        $this->actingAs($user)
            ->from(route('courses.show', $course))
            ->post(route('courses.recording-share-links.store', $course), [
                'school_name' => 'SP 1',
                'expires_on' => '2026-11-30',
            ])
            ->assertRedirect(route('courses.show', $course))
            ->assertSessionHasErrors('expires_on');

        $this->assertSame(0, CourseRecordingShareLink::query()->count());
    }

    public function test_admin_can_extend_the_date_and_revoke_the_link(): void
    {
        $user = $this->actingAdmin();
        $course = $this->createCourse();
        $this->addVideo($course);
        $link = $this->makeLink($course, 'SP 1', '2026-12-10');

        $this->actingAs($user)
            ->put(route('courses.recording-share-links.update', [$course, $link]), [
                'expires_on' => '2027-01-15',
            ])
            ->assertRedirect(route('courses.show', $course));

        $link->refresh();
        $this->assertSame('2027-01-15', $link->expires_on->toDateString());
        $this->assertNull($link->revoked_at);

        $this->actingAs($user)
            ->post(route('courses.recording-share-links.revoke', [$course, $link]))
            ->assertRedirect(route('courses.show', $course));

        $this->assertNotNull($link->fresh()->revoked_at);
    }

    public function test_link_from_another_course_cannot_be_changed(): void
    {
        $user = $this->actingAdmin();
        $course = $this->createCourse();
        $other = $this->createCourse();
        $this->addVideo($other);
        $link = $this->makeLink($other, 'Inna szkoła', '2026-12-20');

        $this->actingAs($user)
            ->post(route('courses.recording-share-links.revoke', [$course, $link]))
            ->assertNotFound();

        $this->assertNull($link->fresh()->revoked_at);
    }

    private function actingAdmin(): User
    {
        return User::factory()->create([
            'email_verified_at' => now(),
            'is_active' => 1,
        ]);
    }

    private function createCourse(): Course
    {
        $instructor = Instructor::create([
            'first_name' => 'Anna',
            'last_name' => 'Nowak',
            'title' => 'dr',
            'email' => 'anna.nowak.'.uniqid('', true).'@example.test',
            'is_active' => true,
        ]);

        return Course::create([
            'title' => 'Szkolenie z nagraniem',
            'description' => 'Test',
            'start_date' => Carbon::parse('2026-11-20 09:00:00', 'Europe/Warsaw'),
            'end_date' => Carbon::parse('2026-11-20 12:00:00', 'Europe/Warsaw'),
            'is_paid' => true,
            'type' => 'online',
            'category' => 'closed',
            'instructor_id' => $instructor->id,
            'is_active' => true,
            'certificate_format' => '{nr}/{course_id}/{year}/PNE',
        ]);
    }

    private function addVideo(Course $course): void
    {
        CourseVideo::create([
            'course_id' => $course->id,
            'video_url' => 'https://www.youtube.com/watch?v=abcdefghijk',
            'platform' => 'youtube',
            'title' => 'Nagranie rady',
            'order' => 1,
        ]);
    }

    private function makeLink(Course $course, string $school, string $expiresOn): CourseRecordingShareLink
    {
        return CourseRecordingShareLink::query()->create([
            'course_id' => $course->id,
            'school_name' => $school,
            'token' => bin2hex(random_bytes(24)),
            'expires_on' => $expiresOn,
            'play_count' => 0,
        ]);
    }
}
