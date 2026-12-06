<?php

namespace Tests\Feature\Edata;

use App\Support\Edata\Tables;
use Carbon\Carbon;

/** Clock-in and clock-out sent from the page without reloading it. */
class QuickClockTest extends EdataTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('ar');
        Carbon::setTestNow(Carbon::parse('2026-11-05 09:00', 'Africa/Cairo')->utc());
    }

    public function test_clock_in_answers_with_only_the_changed_pieces(): void
    {
        $user = $this->staff();
        $this->employeeFor($user);

        $reply = $this->actingAs($user)->postJson(route('edata.me.clock-in'))->assertOk()->json();

        $this->assertTrue($reply['ok']);
        $this->assertStringContainsString('data-day', $reply['day']);
        $this->assertStringContainsString('data-open-since', $reply['day']);
        $this->assertStringContainsString(route('edata.me.clock-out'), $reply['day']);
        $this->assertStringContainsString('data-clockchip', $reply['chip']);
        $this->assertStringContainsString('id="edMoment"', $reply['moment']);
        $this->assertStringContainsString('توكلنا على الله', $reply['moment']);
        $this->assertFalse($reply['reload']);
        // The moment came in the reply, so it is not shown again on the next page.
        $this->assertNull(session('ed_moment'));
        $this->get(route('edata.me'))->assertOk()->assertDontSee('id="edMoment"', false);
    }

    public function test_clock_out_answers_and_the_day_card_offers_clock_in_again(): void
    {
        $user = $this->staff();
        $this->employeeFor($user);
        $this->actingAs($user)->postJson(route('edata.me.clock-in'))->assertOk();
        Carbon::setTestNow(Carbon::now()->addHours(8));

        $reply = $this->postJson(route('edata.me.clock-out'))->assertOk()->json();

        $this->assertTrue($reply['ok']);
        $this->assertStringContainsString(route('edata.me.clock-in'), $reply['day']);
        $this->assertStringNotContainsString('data-clockchip', $reply['chip']);
        $this->assertStringContainsString('is-out', $reply['moment']);
    }

    public function test_a_refused_clock_in_answers_with_the_reason(): void
    {
        $user = $this->staff();
        $this->employeeFor($user);
        $this->actingAs($user)->postJson(route('edata.me.clock-in'))->assertOk();

        $this->postJson(route('edata.me.clock-in'))
            ->assertStatus(422)
            ->assertJson(['ok' => false])
            ->assertJsonStructure(['message']);
    }

    public function test_a_user_without_an_employee_record_is_refused_politely(): void
    {
        $this->actingAs($this->staff())->postJson(route('edata.me.clock-in'))
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    public function test_a_plain_form_post_still_redirects_with_the_moment(): void
    {
        $user = $this->staff();
        $this->employeeFor($user);

        $this->actingAs($user)->from(route('edata.me'))->post(route('edata.me.clock-in'))
            ->assertRedirect(route('edata.me'))
            ->assertSessionHas('ed_moment');
    }

    public function test_the_table_check_remembers_tables_that_exist(): void
    {
        $this->assertTrue(Tables::has('edata_requests'));
        $this->assertTrue(Tables::has('edata_requests'));
        $this->assertFalse(Tables::has('no_such_table_here'));
    }
}
