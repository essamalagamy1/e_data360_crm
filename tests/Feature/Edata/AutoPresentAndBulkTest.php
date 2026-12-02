<?php

namespace Tests\Feature\Edata;

use App\Models\Project;
use App\Support\Edata\AttendanceService;
use Carbon\Carbon;

class AutoPresentAndBulkTest extends EdataTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('ar');
        Carbon::setTestNow(Carbon::parse('2026-11-05 18:00', 'Africa/Cairo')->utc());
    }

    public function test_automatic_attendance_turns_absent_work_days_into_present(): void
    {
        $employee = $this->employeeFor($this->staff());
        $service = AttendanceService::for($this->company);
        $this->assertSame('absent', $service->report(collect([$employee]), '2026-11-03', '2026-11-03')->first()['status']);

        $employee->edata_auto_present = true;
        $employee->save();

        $days = AttendanceService::for($this->company)->report(collect([$employee->fresh()]), '2026-11-01', '2026-11-10');
        $this->assertSame(0, $days->where('status', 'absent')->count());
        $this->assertSame('present', $days->firstWhere('date', '2026-11-03')['status']);
        $this->assertGreaterThan(0, $days->firstWhere('date', '2026-11-03')['seconds']);
        // Days ahead stay "not yet" until they come; weekends stay weekends.
        $this->assertSame('not_yet', $days->firstWhere('date', '2026-11-09')['status']);
        $this->assertSame(100, AttendanceService::for($this->company)->totals($days->where('date', '<=', '2026-11-05'))['rate']);
    }

    public function test_the_form_saves_automatic_attendance(): void
    {
        $user = $this->staff([], 'own', 'Owner Account');
        $employee = $this->employeeFor($user);
        $base = ['name' => 'Owner Account', 'email' => $user->email, 'role' => $user->roles->first()->id, 'employment_status' => 'active'];
        $this->actingAs($this->owner)->get(route('edata.people.edit', $user->id))->assertOk()->assertSee('value="auto"', false);

        $this->put(route('edata.people.update', $user->id), $base + ['work_type' => 'auto'])->assertSessionHasNoErrors();
        $this->assertTrue((bool) $employee->fresh()->edata_auto_present);
        $this->get(route('edata.people.edit', $user->id))->assertSee('value="auto" checked', false);

        $this->put(route('edata.people.update', $user->id), $base + ['work_type' => 'full'])->assertSessionHasNoErrors();
        $this->assertFalse((bool) $employee->fresh()->edata_auto_present);
    }

    public function test_several_projects_change_status_at_once(): void
    {
        $a = $this->project(['status' => 'in_progress']);
        $b = $this->project(['status' => 'new']);
        $c = $this->project(['status' => 'in_progress']);

        $this->actingAs($this->owner)->get(route('projects.index'))->assertOk()->assertSee('data-bulk-item', false)->assertSee('data-pstage', false);
        $this->actingAs($this->owner)->get(route('projects.index', ['view' => 'table']))->assertOk()->assertSee('data-bulk-all', false);

        $this->post(route('edata.projects.bulk'), ['ids' => [$a->id, $b->id], 'status' => 'complete'])->assertSessionHas('success');
        $this->assertSame('complete', Project::find($a->id)->status);
        $this->assertSame('complete', Project::find($b->id)->status);
        $this->assertSame('in_progress', Project::find($c->id)->status);

        $this->post(route('edata.projects.bulk'), ['status' => 'complete'])->assertSessionHasErrors('ids');
        $this->post(route('edata.projects.bulk'), ['ids' => [$c->id], 'status' => 'nope'])->assertSessionHasErrors('status');
    }

    public function test_bulk_status_needs_permission(): void
    {
        $a = $this->project(['status' => 'in_progress']);
        $this->actingAs($this->staff(['manage project'], 'all'));
        $this->post(route('edata.projects.bulk'), ['ids' => [$a->id], 'status' => 'complete'])->assertForbidden();
        $this->assertSame('in_progress', Project::find($a->id)->status);
    }
}
