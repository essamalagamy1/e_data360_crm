<?php

namespace Tests\Feature\Edata;

use App\Models\Invoice;
use App\Support\Edata\Fmt;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** The manager role adds invoices from the home page and sees only this month's invoice total. */
class ManagerQuickInvoiceTest extends EdataTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('ar');
        Carbon::setTestNow(Carbon::parse('2026-12-09 10:00', 'Africa/Cairo')->utc());
    }

    /** Like the live «مديره» role: full company view, may add and issue invoices, no finance figures. */
    private function manager()
    {
        return $this->staff(['manage project', 'create invoice', 'send invoice'], 'all');
    }

    public function test_the_manager_sees_the_add_button_and_only_this_months_total(): void
    {
        $this->invoice(1500, 1, ['issue_date' => '2026-12-03']);
        $this->invoice(700, 1, ['issue_date' => '2026-12-08']);
        $this->invoice(9000, 1, ['issue_date' => '2026-11-20']);

        $page = $this->actingAs($this->manager())->get(route('dashboard'))->assertOk();

        $page->assertSee('data-quick-invoice', false)
            ->assertSee(route('edata.invoices.create'), false)
            ->assertSee('data-month-invoices', false)
            ->assertSee(Fmt::money(2200, $this->company), false)
            // The overall finance figures stay hidden.
            ->assertDontSee(Fmt::money(11200, $this->company), false)
            ->assertDontSee('الفواتير والتحصيل')
            ->assertDontSee('تم تحصيله')
            ->assertDontSee('مستحقة التحصيل');
    }

    public function test_without_the_add_invoice_permission_nothing_shows(): void
    {
        $this->actingAs($this->staff(['manage project'], 'all'))->get(route('dashboard'))->assertOk()
            ->assertDontSee('data-quick-invoice', false)
            ->assertDontSee('data-month-invoices', false);
    }

    public function test_whoever_sees_finance_keeps_the_full_section_and_gets_the_button(): void
    {
        $this->actingAs($this->staff(['manage project', 'create invoice', 'manage invoice', 'show invoice'], 'all'))
            ->get(route('dashboard'))->assertOk()
            ->assertSee('data-quick-invoice', false)
            ->assertSee('الفواتير والتحصيل')
            ->assertDontSee('data-month-invoices', false);
    }

    public function test_the_manager_sees_every_invoice_but_only_this_months_total(): void
    {
        $old = $this->invoice(9000, 1, ['issue_date' => '2026-10-15']);
        $this->invoice(1500, 1, ['issue_date' => '2026-12-03']);
        $manager = $this->manager();

        $this->actingAs($manager)->get(route('edata.invoices.index'))->assertOk()
            ->assertSee('data-month-only', false)
            ->assertSee(Fmt::money(1500, $this->company), false)
            // Every invoice is listed, the old one included.
            ->assertSee(Fmt::money(9000, $this->company), false)
            ->assertSee(route('edata.invoices.show', $old->id), false)
            // The overall money figures stay hidden.
            ->assertDontSee('إجمالي قيمة الفواتير')
            ->assertDontSee('إجمالي المدفوعات')
            ->assertDontSee('المبالغ المستحقة')
            ->assertDontSee('إيراد هذا العام')
            ->assertDontSee(route('edata.invoices.export'), false);

        $this->get(route('edata.invoices.show', $old->id))->assertOk();
        $this->get(route('edata.invoices.export'))->assertForbidden();
        // The sidebar now links to the invoices.
        $this->get(route('dashboard'))->assertSee(route('edata.invoices.index'), false);
    }

    public function test_whoever_has_the_finance_permission_keeps_all_totals(): void
    {
        $this->actingAs($this->staff(['manage invoice'], 'all'))->get(route('edata.invoices.index'))->assertOk()
            ->assertSee('إجمالي قيمة الفواتير')
            ->assertSee('المبالغ المستحقة')
            ->assertDontSee('data-month-only', false);
    }

    public function test_after_saving_the_manager_opens_the_new_invoice(): void
    {
        $customer = $this->customer();
        $product = $this->product(500);
        $category = DB::table('product_service_categories')->insertGetId(['name' => 'Income', 'type' => 'income', 'chart_account_id' => 0, 'color' => '#000', 'created_by' => $this->company, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($this->manager())->get(route('edata.invoices.create'))->assertOk();

        $this->post(route('edata.invoices.store'), [
            'customer_id' => $customer->id,
            'issue_date' => '2026-12-09',
            'due_date' => '2026-12-20',
            'category_id' => $category,
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'price' => 500, 'discount' => 0, 'description' => 'x']],
            'payment_state' => 'pending',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $invoice = Invoice::where('customer_id', $customer->id)->firstOrFail();
        $this->get(route('edata.invoices.show', $invoice->id))->assertOk();
        $this->get(route('dashboard'))->assertSee(Fmt::money(1000, $this->company), false);
    }
}
