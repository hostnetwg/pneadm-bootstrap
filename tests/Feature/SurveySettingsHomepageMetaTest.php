<?php

namespace Tests\Feature;

use App\Models\SurveySetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SurveySettingsHomepageMetaTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_page_offers_course_topic_and_instructor_toggles(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('settings.surveys.edit'))
            ->assertOk()
            ->assertSee('Temat szkolenia', false)
            ->assertSee('Prowadzący', false);
    }

    public function test_admin_can_show_course_topic_and_instructor_on_homepage(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('settings.surveys.update'), $this->payload(true))
            ->assertRedirect(route('settings.surveys.edit'));

        $settings = SurveySetting::getSettings()->fresh();
        $this->assertTrue($settings->show_testimonial_course_topic_on_homepage);
        $this->assertTrue($settings->show_testimonial_instructor_on_homepage);

        SurveySetting::forgetSettingsCache();

        $this->actingAs($admin)
            ->post(route('settings.surveys.update'), $this->payload(false))
            ->assertRedirect(route('settings.surveys.edit'));

        $settings = SurveySetting::query()->find(SurveySetting::SINGLETON_ID);
        $this->assertFalse($settings->show_testimonial_course_topic_on_homepage);
        $this->assertFalse($settings->show_testimonial_instructor_on_homepage);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(bool $showMeta): array
    {
        return [
            'open_mode' => 'manual',
            'auto_open_offset_hours' => -2,
            'auto_close_after_days' => 14,
            'default_channel' => 'native',
            'show_testimonial_course_topic_on_homepage' => $showMeta ? '1' : '0',
            'show_testimonial_instructor_on_homepage' => $showMeta ? '1' : '0',
        ];
    }
}
