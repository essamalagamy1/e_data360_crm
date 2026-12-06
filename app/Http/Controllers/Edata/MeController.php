<?php

namespace App\Http\Controllers\Edata;

use App\Models\Employee;
use App\Models\Project;
use App\Support\Edata\Access;
use App\Support\Edata\AttendanceService;
use App\Support\Edata\EmployeeServices;
use App\Support\Edata\Labels;
use App\Support\Edata\Moments;
use App\Support\Edata\TaskRules;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The employee's own space: clock, tasks, projects and history.
 */
class MeController extends BaseController
{
    public function index(Request $request)
    {
        $me = $this->me();
        $company = $this->companyId();
        $employee = Employee::where('user_id', $me->id)->first();
        $service = AttendanceService::for($company);
        $state = $employee ? $service->stateFor($employee) : null;

        $monthStart = Carbon::now($service->rules()['zone'])->startOfMonth()->toDateString();
        $today = Carbon::now($service->rules()['zone'])->toDateString();
        $monthDays = $employee ? $service->report(collect([$employee]), $monthStart, $today) : collect();
        $monthTotals = $service->totals($monthDays);

        [$base, $open, $done] = $this->taskQueries();
        $overdueCount = (clone $open)->whereNotNull('end_date')->whereDate('end_date', '<', Carbon::today())->count();
        $doneCount = (clone $base)->whereNull('cancelled_at')->where(function ($q) use ($done) {
            $q->where('is_complete', 1)->orWhereIn('stage_id', $done);
        })->count();

        $tasks = (clone $open)
            ->with('project:id,project_name')
            ->orderByRaw('end_date IS NULL, end_date ASC')
            ->limit(8)
            ->get();

        $projects = Access::projects($me)
            ->whereIn('status', Labels::PROJECT_OPEN)
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $zone = $service->rules()['zone'];
        $now = Carbon::now($zone);
        $m = (string) $request->query('m');
        $summaryMonth = preg_match('/^\d{4}-\d{2}$/', $m) ? Carbon::parse($m . '-01', $zone) : $now->copy()->startOfMonth();
        if ($summaryMonth->greaterThan($now)) {
            $summaryMonth = $now->copy()->startOfMonth();
        }

        $dayLog = $employee ? EmployeeServices::dayLog($employee, $today) : null;
        $planIds = EmployeeServices::planIds($dayLog);
        $planChoices = (clone $open)->with('project:id,project_name')->orderByRaw('end_date IS NULL, end_date ASC')->limit(12)->get(['project_tasks.id', 'project_tasks.name', 'project_tasks.project_id', 'project_tasks.end_date']);
        $planTasks = $planIds ? Access::tasks($me)->whereIn('project_tasks.id', $planIds)->get(['project_tasks.id', 'project_tasks.name', 'project_tasks.is_complete', 'project_tasks.stage_id']) : collect();

        $running = EmployeeServices::runningTimer($me->id);
        $runningTask = $running ? DB::table('project_tasks')->where('id', $running->task_id)->value('name') : null;

        $can = collect(array_keys(EmployeeServices::FEATURES))->mapWithKeys(fn ($f) => [$f => EmployeeServices::allows($me, $f)])->all();

        return view('edata.me.index', [
            'can' => $can,
            'leaveTerms' => EmployeeServices::leaveTerms($company),
            'mySuggestions' => $can['suggest'] ? DB::table('edata_suggestions')->where('user_id', $me->id)->orderByDesc('id')->limit(5)->get() : collect(),
            'myReview' => $employee && $can['review'] ? DB::table('edata_reviews')->where('employee_id', $employee->id)->orderByDesc('month')->first() : null,
            'leaveBalances' => $employee ? EmployeeServices::leaveBalances($employee, $company, $now) : collect(),
            'myRequests' => $employee ? EmployeeServices::myRequests($employee) : collect(),
            'dayLog' => $dayLog,
            'planIds' => $planIds,
            'planTasks' => $planTasks,
            'planChoices' => $planChoices,
            'announcements' => EmployeeServices::announcements($company, $me->id),
            'running' => $running,
            'runningTask' => $runningTask,
            'taskSeconds' => EmployeeServices::taskSeconds($tasks->pluck('id')->all()),
            'summary' => EmployeeServices::monthSummary($me, $employee, $company, $summaryMonth),
            'isThisMonth' => $summaryMonth->isSameMonth($now),
            'todayDate' => $today,
            'employee' => $employee,
            'state' => $state,
            'monthTotals' => $monthTotals,
            'tasks' => $tasks,
            'openCount' => (clone $open)->count(),
            'overdueCount' => $overdueCount,
            'doneCount' => $doneCount,
            'projects' => $projects,
            'company' => $company,
            'monthDays' => $monthDays,
            'zone' => $service->rules()['zone'],
            'rules' => $employee ? $service->rulesFor($employee) : $service->rules(),
            'doneStage' => $done[0] ?? null,
            'journey' => Moments::journey($me, $employee, $doneCount, $company),
            'streak' => $employee ? Moments::onTimeStreak($employee, $company) : 0,
            'kudos' => Moments::recentKudos($company),
            'teammates' => Moments::teammates($company, $me->id),
        ]);
    }

    /** The current user's tasks: everything assigned, the open ones, and the done stage. */
    private function taskQueries(): array
    {
        $done = TaskRules::doneStageIds($this->companyId());
        $base = Access::tasks($this->me())->whereRaw('FIND_IN_SET(?, project_tasks.assign_to)', [$this->me()->id]);
        $open = (clone $base)->whereNull('cancelled_at')->where('is_complete', 0)->whereNotIn('stage_id', $done);

        return [$base, $open, $done];
    }

    public function attendance(Request $request)
    {
        $me = $this->me();
        $employee = Employee::where('user_id', $me->id)->first();
        if (!$employee) {
            return redirect()->route('dashboard')->with('error', 'حسابك غير مرتبط بسجل موظف، لذلك لا يمكنه تسجيل الحضور.');
        }

        $service = AttendanceService::for($this->companyId());
        $zone = $service->rules()['zone'];
        $month = $request->query('month');
        $start = $month && preg_match('/^\d{4}-\d{2}$/', $month)
            ? Carbon::parse($month . '-01', $zone)
            : Carbon::now($zone)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $todayLocal = Carbon::now($zone);
        if ($end->greaterThan($todayLocal)) {
            $end = $todayLocal;
        }

        $days = $service->report(collect([$employee]), $start->toDateString(), $end->toDateString());

        return view('edata.me.attendance', [
            'employee' => $employee,
            'state' => $service->stateFor($employee),
            'days' => $days,
            'totals' => $service->totals($days),
            'month' => $start,
            'isCurrentMonth' => $start->isSameMonth($todayLocal),
            'zone' => $zone,
        ]);
    }

    public function clockIn(Request $request)
    {
        $employee = Employee::where('user_id', $this->me()->id)->first();
        if (!$employee) {
            return $this->clockRefused($request, __('حسابك غير مرتبط بسجل موظف، لذلك لا يمكنه تسجيل الحضور.'));
        }

        $company = $this->companyId();
        $service = AttendanceService::for($company);

        try {
            $row = $service->clockIn($employee, $request->ip());
        } catch (DomainException $e) {
            return $this->clockRefused($request, __($e->getMessage()));
        }

        [, $open] = $this->taskQueries();
        $nearest = (clone $open)->orderByRaw('end_date IS NULL, end_date ASC')->value('name');
        $state = $service->stateFor($employee);
        $moment = Moments::clockIn($employee, $row, $state, (clone $open)->count(), $nearest, $company);

        return $this->clockDone($request, $employee, $service, $state, $moment);
    }

    public function clockOut(Request $request)
    {
        $employee = Employee::where('user_id', $this->me()->id)->first();
        if (!$employee) {
            return $this->clockRefused($request, __('حسابك غير مرتبط بسجل موظف، لذلك لا يمكنه تسجيل الانصراف.'));
        }

        $company = $this->companyId();
        $service = AttendanceService::for($company);

        $data = $request->validate(['report' => 'nullable|string|max:2000'], [], ['report' => 'تقرير اليوم']);

        try {
            $service->clockOut($employee, $request->ip());
        } catch (DomainException $e) {
            return $this->clockRefused($request, __($e->getMessage()));
        }

        // The end-of-day report is optional; it lands on the managers' daily reports page.
        $report = trim((string) ($data['report'] ?? ''));
        if ($report !== '' && EmployeeServices::allows($this->me(), 'plan')) {
            DB::table('edata_daily_logs')->updateOrInsert(
                ['employee_id' => $employee->id, 'date' => Carbon::now($service->rules()['zone'])->toDateString()],
                ['company_id' => $company, 'user_id' => $this->me()->id, 'report' => $report, 'updated_at' => now(), 'created_at' => now()]
            );
        }
        // Leaving for the day also stops a task timer that is still running.
        $stoppedTimer = false;
        if ($running = EmployeeServices::runningTimer($this->me()->id)) {
            EmployeeServices::stopTimer($running);
            $stoppedTimer = true;
        }

        [$base] = $this->taskQueries();
        $doneToday = (clone $base)->whereNull('cancelled_at')->where('is_complete', 1)->whereDate('marked_at', Carbon::today($service->rules()['zone']))->count();
        $state = $service->stateFor($employee);
        $moment = Moments::clockOut($employee, $state, $doneToday, $company);

        // A stopped task timer shows elsewhere on the page, so that page is loaded fresh after the moment.
        return $this->clockDone($request, $employee, $service, $state, $moment, $stoppedTimer);
    }

    /**
     * After clock-in or clock-out. The page sends the button without reloading and gets back only
     * the pieces that changed (the day card, the top-bar chip and the moment), which is far lighter
     * than loading the whole page again. A plain form post still gets the old redirect.
     */
    private function clockDone(Request $request, Employee $employee, AttendanceService $service, array $state, array $moment, bool $reload = false)
    {
        if (!$request->expectsJson()) {
            return back()->with('ed_moment', $moment);
        }

        return response()->json([
            'ok' => true,
            'day' => view('edata.attendance._clock', ['employee' => $employee, 'state' => $state])->render(),
            'chip' => view('edata.partials._clockchip', [
                'edEmployee' => $employee,
                'edOpen' => $service->openSession($employee),
                'edService' => $service,
            ])->render(),
            'moment' => view('edata.partials.moment', ['moment' => $moment])->render(),
            'reload' => $reload,
        ]);
    }

    private function clockRefused(Request $request, string $message)
    {
        return $request->expectsJson()
            ? response()->json(['ok' => false, 'message' => $message], 422)
            : back()->with('error', $message);
    }
}
