<?php

namespace Tests\Unit;

use App\Services\FormOrderOperationalStatusService;
use Tests\TestCase;

class FormOrderOperationalStatusServiceSqlTest extends TestCase
{
    public function test_participant_provisioned_sql_includes_participant_id_and_email_fallback(): void
    {
        $service = new FormOrderOperationalStatusService;
        $sql = $service->participantProvisionedExistsSql('fop', 'fo.product_id');

        $this->assertStringContainsString('fop.participant_id', $sql);
        $this->assertStringContainsString('email_normalized', $sql);
        $this->assertStringContainsString('participants p_enr', $sql);
        $this->assertStringContainsString('roster_only', $sql);
    }

    public function test_resolve_course_id_sql_uses_product_id_and_legacy_id_old(): void
    {
        $service = new FormOrderOperationalStatusService;
        $sql = $service->resolveCourseIdSql('form_orders');

        $this->assertStringContainsString('form_orders.product_id', $sql);
        $this->assertStringContainsString('NULLIF', $sql);
        $this->assertStringContainsString('publigo_product_id', $sql);
        $this->assertStringContainsString('id_old', $sql);
    }

    public function test_scope_needs_operational_handling_sql_checks_invoice_and_provisioning(): void
    {
        $service = new FormOrderOperationalStatusService;
        $query = \App\Models\FormOrder::query();
        $service->scopeNeedsOperationalHandling($query);
        $sql = $query->toSql();

        $this->assertStringContainsString('cancelled_at', $sql);
        $this->assertStringContainsString('invoice_number', $sql);
        $this->assertStringContainsString('form_order_participants', $sql);
        $this->assertStringContainsString('order_kind', $sql);
        $this->assertStringContainsString('order_fulfillments', $sql);
    }

    public function test_product_recipient_fulfilled_sql_checks_succeeded_fulfillment(): void
    {
        $service = new FormOrderOperationalStatusService;
        $sql = $service->productRecipientFulfilledExistsSql('oir_unprov');

        $this->assertStringContainsString('order_fulfillments', $sql);
        $this->assertStringContainsString('oir_unprov.id', $sql);
        $this->assertStringContainsString('succeeded', $sql);
    }

    public function test_scope_needs_invoice_sql_checks_invoice_exemption_and_cancellation(): void
    {
        $service = new FormOrderOperationalStatusService;
        $query = \App\Models\FormOrder::query();
        $service->scopeNeedsInvoice($query);
        $sql = $query->toSql();

        $this->assertStringContainsString('cancelled_at', $sql);
        $this->assertStringContainsString('legacy_handled_at', $sql);
        $this->assertStringContainsString('invoice_exempt_at', $sql);
        $this->assertStringContainsString('invoice_number', $sql);
        $this->assertStringNotContainsString('ifirma_invoice_id', $sql);
    }

    public function test_scope_needs_attention_sql_includes_pnedu_provisioned_at(): void
    {
        $service = new FormOrderOperationalStatusService;
        $query = \App\Models\FormOrder::query();
        $service->scopeNeedsAttention($query);
        $sql = $query->toSql();

        $this->assertStringContainsString('pnedu_provisioned_at', $sql);
        $this->assertStringContainsString('form_order_participants', $sql);
        $this->assertStringContainsString('order_kind', $sql);
        $this->assertStringContainsString('order_fulfillments', $sql);
    }

    public function test_scope_processed_sql_includes_product_fulfillments(): void
    {
        $service = new FormOrderOperationalStatusService;
        $query = \App\Models\FormOrder::query();
        $service->scopeProcessed($query);
        $sql = $query->toSql();

        $this->assertStringContainsString('order_kind', $sql);
        $this->assertStringContainsString('order_fulfillments', $sql);
        $this->assertStringContainsString('form_order_participants', $sql);
    }
}
