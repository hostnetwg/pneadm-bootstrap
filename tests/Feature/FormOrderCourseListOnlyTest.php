<?php

namespace Tests\Feature;

use App\Models\FormOrder;
use App\Models\FormOrderParticipant;
use App\Models\Participant;
use App\Models\PneduUser;
use App\Services\FormOrderOperationalStatusService;
use App\Services\FormOrderPneduProvisionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FormOrderCourseListOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_roster_only_adds_people_to_the_course_list_without_marking_pnedu(): void
    {
        Notification::fake();

        $courseId = (int) DB::table('courses')->insertGetId([
            'title' => 'Kurs tylko lista',
            'description' => 'Test',
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(2),
            'is_paid' => 1,
            'type' => 'online',
            'category' => 'open',
            'is_active' => 1,
            'certificate_format' => '{nr}/{course_id}/{year}/PNE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $order = FormOrder::query()->create([
            'product_id' => $courseId,
            'product_name' => 'Kurs tylko lista',
            'status_completed' => 0,
            'orderer_email' => 'anna.lista@example.test',
            'pnedu_provisioned_at' => null,
        ]);

        FormOrderParticipant::query()->create([
            'form_order_id' => $order->id,
            'participant_firstname' => 'Anna',
            'participant_lastname' => 'Lista',
            'participant_email' => 'anna.lista@example.test',
            'is_primary' => true,
            'participant_id' => null,
        ]);
        FormOrderParticipant::query()->create([
            'form_order_id' => $order->id,
            'participant_firstname' => 'Bartek',
            'participant_lastname' => 'Lista',
            'participant_email' => 'bartek.lista@example.test',
            'is_primary' => false,
            'participant_id' => null,
        ]);

        $pneduBefore = Schema::connection('pnedu')->hasTable('users')
            ? PneduUser::query()->count()
            : null;

        $result = app(FormOrderPneduProvisionService::class)->addAllToCourseRosterOnly($order->id);

        $this->assertTrue($result['success'] ?? false, $result['error'] ?? json_encode($result));
        $this->assertSame(2, $result['added'] ?? null);

        $rows = Participant::query()->where('course_id', $courseId)->orderBy('id')->get();
        $this->assertCount(2, $rows);
        $this->assertTrue($rows->every(fn (Participant $row) => $row->roster_only === true));

        $order->refresh();
        $this->assertNull($order->pnedu_provisioned_at);

        $fops = FormOrderParticipant::query()->where('form_order_id', $order->id)->get();
        $this->assertTrue($fops->every(fn (FormOrderParticipant $fop) => $fop->participant_id === null));

        $ops = app(FormOrderOperationalStatusService::class);
        foreach ($fops as $fop) {
            $this->assertFalse($ops->isParticipantProvisioned($fop, $courseId));
        }

        Notification::assertNothingSent();

        if ($pneduBefore !== null) {
            $this->assertSame($pneduBefore, PneduUser::query()->count());
        }

        $again = app(FormOrderPneduProvisionService::class)->addAllToCourseRosterOnly($order->id);
        $this->assertTrue($again['success'] ?? false, $again['error'] ?? json_encode($again));
        $this->assertSame(0, $again['added'] ?? null);
        $this->assertSame(2, $again['already_on_list'] ?? null);
        $this->assertSame(2, Participant::query()->where('course_id', $courseId)->count());
    }
}
