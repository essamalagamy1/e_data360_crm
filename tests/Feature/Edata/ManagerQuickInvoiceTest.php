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

    public function test_after_saving_the_manager_goes_back_home_not_to_a_forbidden_page(): void
    {
        $customer = $this->customer();
        $product = $this->product(500);
        $category = DB::table('product_service_categories')->insertGetId(['name' => 'Income', 'type' => 'income', 'chart_account_id' => 0, 'color' => '#000', 'created_by' => $this->company, 'created_at' => now(), 'updated_at' => now()]);
        $manager = $this->manager();

        $this->actingAs($manager)->get(route('edata.invoices.create'))->assertOk()
            ->assertSee(route('dashboard'), false);

        $this->post(route('edata.invoices.store'), [
            'customer_id' => $customer->id,
            'issue_date' => '2026-12-09',
            'due_date' => '2026-12-20',
            'category_id' => $category,
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'price' => 500, 'discount' => 0, 'description' => 'x']],
            'payment_state' => 'pending',
        ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard'))->assertSessionHas('success');

        $this->assertSame(1, Invoice::where('customer_id', $customer->id)->count());
        $this->get(route('dashboard'))->assertSee(Fmt::money(1000, $this->company), false);
        // Opening invoices still needs its own permission.
        $this->get(route('edata.invoices.index'))->assertForbidden();
    }
}
