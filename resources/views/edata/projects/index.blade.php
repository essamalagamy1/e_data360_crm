@extends('layouts.admin')
@section('edata-page', true)
@section('page-title', __('المشاريع'))

@php
    use App\Support\Edata\Labels;
    use App\Support\Edata\ProjectStats;
    $query = request()->except(['view', 'page']);
    $views = ['cards' => ['ti-layout-grid', 'بطاقات'], 'table' => ['ti-table', 'جدول'], 'board' => ['ti-layout-kanban', 'لوحة'], 'timeline' => ['ti-calendar-stats', 'خط زمني']];
@endphp

@section('content')
<x-ed.head :title="__('المشاريع')" :sub="__('حالة كل مشروع من نظرة واحدة، بدون فتح تفاصيله.')">
    <div class="ed-seg" role="tablist" aria-label="{{ __('طريقة العرض') }}">
        @foreach ($views as $key => [$icon, $label])
            <a href="{{ route('projects.index', array_merge($query, ['view' => $key])) }}" class="{{ $view === $key ? 'is-active' : '' }}"><i class="ti {{ $icon }}"></i>{{ __($label) }}</a>
        @endforeach
    </div>
    @if ($canCreate)
        <a class="ed-btn ed-btn--primary" href="{{ route('projects.create') }}"><i class="ti ti-plus"></i>{{ __('مشروع جديد') }}</a>
    @endif
</x-ed.head>

<div class="ed-stack ed-reveal">
    <div class="ed-figures">
        <x-ed.figure :label="__('إجمالي المشاريع')" :count="$total" :href="route('projects.index', ['view' => $view])" />
        <x-ed.figure :label="__('قيد التنفيذ')" :count="$counts['in_progress'] ?? 0" :href="route('projects.index', ['view' => $view, 'status' => 'in_progress'])" />
        <x-ed.figure :label="__('بانتظار العميل')" :count="$counts['waiting_client'] ?? 0" :href="route('projects.index', ['view' => $view, 'status' => 'waiting_client'])" />
        <x-ed.figure :label="__('متأخرة عن التسليم')" :count="$delayed" :tone="$delayed ? 'bad' : null" :href="route('projects.index', ['view' => $view, 'delayed' => 1])" />
        <x-ed.figure :label="__('مكتملة')" :count="$counts['complete'] ?? 0" tone="good" :href="route('projects.index', ['view' => 'table', 'status' => 'complete'])" />
    </div>

    <section class="ed-panel">
        <form class="ed-filters" method="GET" data-autosubmit>
            <input type="hidden" name="view" value="{{ $view }}">
            <div class="ed-search">
                <i class="ti ti-search" aria-hidden="true"></i>
                <input class="ed-input" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('ابحث باسم المشروع') }}" aria-label="{{ __('ابحث باسم المشروع') }}">
            </div>
            <select class="ed-select" name="status" aria-label="{{ __('الحالة') }}">
                <option value="">{{ __('كل الحالات') }}</option>
                @foreach (Labels::PROJECT_STATUSES as $value => $pair)<option value="{{ $value }}" @selected(request('status') === $value)>{{ __($pair[0]) }}</option>@endforeach
            </select>
            <select class="ed-select" name="customer" aria-label="{{ __('العميل') }}">
                <option value="">{{ __('كل العملاء') }}</option>
                @foreach ($customers as $c)<option value="{{ $c->id }}" @selected((int) request('customer') === (int) $c->id)>{{ $c->name }}</option>@endforeach
            </select>
            <select class="ed-select" name="member" aria-label="{{ __('عضو الفريق') }}">
                <option value="">{{ __('كل أعضاء الفرق') }}</option>
                @foreach ($staff as $s)<option value="{{ $s->id }}" @selected((int) request('member') === (int) $s->id)>{{ $s->name }}</option>@endforeach
            </select>
            @if (request('delayed'))<input type="hidden" name="delayed" value="1">@endif
            @if (request()->hasAny(['q', 'status', 'customer', 'manager', 'member', 'delayed']))
                <a class="ed-btn ed-btn--ghost ed-btn--sm" href="{{ route('projects.index', ['view' => $view]) }}">{{ __('مسح الفلاتر') }}</a>
            @endif
        </form>

        @if ($projects->isEmpty())
            <x-ed.empty icon="ti-briefcase" :title="__('لا توجد مشاريع تطابق هذا البحث.')">
                @if ($canCreate)<a class="ed-btn ed-btn--primary" href="{{ route('projects.create') }}">{{ __('مشروع جديد') }}</a>@endif
            </x-ed.empty>

        @elseif ($view === 'cards')
            <div class="ed-panel__body">
                <div class="ed-pstage" data-pstage>
                    <div class="ed-pcards">
                        @foreach ($projects as $project)
                            @php
                                $s = $stats[$project->id] ?? [];
                                $late = ProjectStats::isDelayed($project);
                                $pair = Labels::project($project->status);
                                $pct = max(0, min(100, (int) ProjectStats::progress($project, $s)));
                                $left = ($project->end_date && !$late && in_array($project->status, Labels::PROJECT_OPEN, true)) ? (int) \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($project->end_date), false) : null;
                            @endphp
                            <article class="ed-pcard {{ $late ? 'is-delayed' : '' }} {{ $pct >= 100 ? 'is-full' : '' }}" data-tone="{{ $late ? 'bad' : $pair[1] }}" data-tilt style="--p:{{ $pct }};--i:{{ $loop->index }}">
                                <div class="ed-tank" aria-hidden="true">
                                    <div class="ed-tank__fill">
                                        <svg class="ed-tank__wave is-back" viewBox="0 0 240 12" preserveAspectRatio="none"><path d="M0 6 Q30 0 60 6 T120 6 T180 6 T240 6 V12 H0Z" /></svg>
                                        <svg class="ed-tank__wave" viewBox="0 0 240 12" preserveAspectRatio="none"><path d="M0 6 Q30 12 60 6 T120 6 T180 6 T240 6 V12 H0Z" /></svg>
                                    </div>
                                    <i style="--x:18%;--d:0s"></i><i style="--x:52%;--d:1.6s"></i><i style="--x:80%;--d:3.1s"></i>
                                </div>
                                <span class="ed-pcard__glare" aria-hidden="true"></span>
                                @if ($canEdit)
                                    <label class="ed-pick" title="{{ __('تحديد') }}"><input type="checkbox" name="ids[]" value="{{ $project->id }}" form="edBulk" data-bulk-item aria-label="{{ __('تحديد') }} {{ $project->project_name }}"><span></span></label>
                                @endif
                                <div class="ed-pcard__top">
                                    <div style="min-width:0">
                                        <a class="ed-pcard__name" href="{{ route('projects.show', $project->id) }}">{{ $project->project_name }}</a>
                                        <span class="ed-pcard__client"><i class="ti ti-building"></i>{{ $project->customer->name ?? __('بدون عميل') }}</span>
                                    </div>
                                    <x-ed.badge :pair="$pair" />
                                </div>
                                <div class="ed-pcard__mid">
                                    <div class="ed-pcount" role="img" aria-label="{{ __('الإنجاز') }} {{ $pct }}%">
                                        <b class="ed-num"><span data-pct="{{ $pct }}">{{ $pct }}</span><small>%</small></b>
                                        <span>{{ __('الإنجاز') }}</span>
                                    </div>
                                    <div class="ed-pcard__facts">
                                        <span><i class="ti ti-checklist"></i><b class="ed-num">{{ $s['done'] ?? 0 }}/{{ $s['total'] ?? 0 }}</b> {{ __('مهمة') }}</span>
                                        @if (($s['overdue'] ?? 0) > 0)<span class="tone-text-bad"><i class="ti ti-alert-triangle"></i><b class="ed-num">{{ $s['overdue'] }}</b> {{ __('متأخرة') }}</span>@endif
                                        <span class="ed-due {{ $late ? 'is-late' : '' }}">
                                            <i class="ti ti-calendar"></i>
                                            @if ($late) {{ __('متأخر') }} <b class="ed-num">{{ ProjectStats::daysLate($project) }}</b> {{ __('يوم') }}
                                            @elseif ($left !== null && $left >= 0 && $left <= 30) {{ __('باقي') }} <b class="ed-num">{{ $left }}</b> {{ __('يوم') }}
                                            @else {{ Labels::date($project->end_date, 'j M Y') }} @endif
                                        </span>
                                    </div>
                                    @if ($project->status === 'complete')
                                        @include('edata.projects._figure', ['kind' => 'done'])
                                    @elseif (in_array($project->status, ['in_progress', 'planning', 'new'], true))
                                        @include('edata.projects._figure', ['kind' => 'work', 'late' => $late])
                                    @endif
                                </div>
                                <div class="ed-pcard__foot">
                                    <x-ed.team :users="$project->users" :exclude="$company" />
                                    <a class="ed-pcard__open" href="{{ route('projects.show', $project->id) }}" aria-label="{{ __('فتح') }} {{ $project->project_name }}"><i class="ti ti-arrow-up-left"></i></a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </div>
            <x-ed.pager :items="$paginator" />

        @elseif ($view === 'table')
            <div class="ed-table-wrap">
                <table class="ed-table">
                    <thead><tr>@if ($canEdit)<th class="is-tight"><label class="ed-pick ed-pick--inline" title="{{ __('تحديد الكل') }}"><input type="checkbox" data-bulk-all aria-label="{{ __('تحديد كل المشاريع الظاهرة') }}"><span></span></label></th>@endif<th>{{ __('المشروع') }}</th><th>{{ __('الفريق') }}</th><th>{{ __('المهام') }}</th><th>{{ __('التسليم') }}</th><th>{{ __('الإنجاز') }}</th><th>{{ __('الحالة') }}</th></tr></thead>
                    <tbody>
                        @foreach ($projects as $project)
                            @php
                                $s = $stats[$project->id] ?? [];
                                $late = ProjectStats::isDelayed($project);
                            @endphp
                            <tr>
                                @if ($canEdit)<td class="is-tight"><label class="ed-pick ed-pick--inline"><input type="checkbox" name="ids[]" value="{{ $project->id }}" form="edBulk" data-bulk-item aria-label="{{ __('تحديد') }} {{ $project->project_name }}"><span></span></label></td>@endif
                                <td>
                                    <a class="ed-table__title" href="{{ route('projects.show', $project->id) }}">{{ $project->project_name }}</a>
                                    <span class="ed-table__sub">{{ $project->customer->name ?? __('بدون عميل') }}</span>
                                </td>
                                <td><x-ed.team :users="$project->users" :exclude="$company" :max="4" /></td>
                                <td class="ed-num">{{ $s['done'] ?? 0 }}/{{ $s['total'] ?? 0 }}</td>
                                <td class="is-tight">
                                    <span class="ed-due {{ $late ? 'is-late' : '' }}">{{ Labels::date($project->end_date) }}</span>
                                    @if ($late)<span class="ed-table__sub tone-text-bad">{{ __('متأخر') }} {{ ProjectStats::daysLate($project) }} {{ __('يوم') }}</span>@endif
                                </td>
                                <td style="min-width:150px"><x-ed.progress :value="ProjectStats::progress($project, $s)" :late="$late" /></td>
                                <td><x-ed.badge :pair="Labels::project($project->status)" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-ed.pager :items="$paginator" />

        @elseif ($view === 'board')
            <div class="ed-panel__body">
                <div class="ed-board">
                    @foreach (Labels::PROJECT_OPEN as $status)
                        @php $inColumn = $projects->where('status', $status); @endphp
                        <div class="ed-col" @if ($canEdit) data-col="{{ $status }}" data-col-field="status" @endif>
                            <div class="ed-col__head"><span>{{ __(Labels::project($status)[0]) }}</span><small class="ed-num" data-col-count>{{ $inColumn->count() }}</small></div>
                            <div class="ed-col__list" data-col-list>
                                @foreach ($inColumn as $project)
                                    @php
                                        $s = $stats[$project->id] ?? [];
                                        $late = ProjectStats::isDelayed($project);
                                    @endphp
                                    <div class="ed-card" @if ($canEdit) draggable="true" data-id="{{ $project->id }}" data-move-url="{{ route('edata.projects.status', $project->id) }}" @endif>
                                        <a class="ed-card__title" href="{{ route('projects.show', $project->id) }}">{{ $project->project_name }}</a>
                                        <span class="ed-card__sub">{{ $project->customer->name ?? __('بدون عميل') }}</span>
                                        <div style="margin-top:8px"><x-ed.progress :value="ProjectStats::progress($project, $s)" :late="$late" /></div>
                                        <div class="ed-card__meta">
                                            <x-ed.team :users="$project->users" :exclude="$company" :max="3" />
                                            <span class="ed-due {{ $late ? 'is-late' : '' }}"><i class="ti ti-calendar"></i>{{ Labels::date($project->end_date, 'j M') }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        @else
            @php
                $dated = $projects->filter(fn ($p) => $p->start_date && $p->end_date);
                $undated = $projects->count() - $dated->count();
                $min = $dated->isNotEmpty() ? \Carbon\Carbon::parse($dated->min('start_date'))->startOfMonth() : null;
                $max = $dated->isNotEmpty() ? \Carbon\Carbon::parse($dated->max('end_date'))->endOfMonth() : null;
                if ($max && $max->lt(now())) { $max = now()->endOfMonth(); }
                $span = $min ? max(1, $min->diffInDays($max, true)) : 1;
                $months = [];
                if ($min) { for ($c = $min->copy(); $c->lte($max); $c->addMonth()) { $months[] = $c->copy(); } }
                $todayPos = $min ? min(100, max(0, $min->diffInDays(now(), false) / $span * 100)) : 0;
            @endphp
            @if ($dated->isEmpty())
                <x-ed.empty icon="ti-calendar-stats" :title="__('لا توجد مشاريع بتواريخ بداية وتسليم.')" />
            @else
                <div class="ed-table-wrap">
                    <div class="ed-gantt">
                        <div class="ed-gantt__scale">
                            <span></span>
                            <div class="ed-gantt__months">
                                @foreach ($months as $m)<span>{{ $m->copy()->locale(app()->getLocale())->translatedFormat('M Y') }}</span>@endforeach
                            </div>
                        </div>
                        @foreach ($dated as $project)
                            @php
                                $start = \Carbon\Carbon::parse($project->start_date);
                                $end = \Carbon\Carbon::parse($project->end_date);
                                $offset = max(0, $min->diffInDays($start, false) / $span * 100);
                                $width = max(0.8, $start->diffInDays($end, true) / $span * 100);
                                $progress = ProjectStats::progress($project, $stats[$project->id] ?? []);
                                $late = ProjectStats::isDelayed($project);
                            @endphp
                            <div class="ed-gantt__row">
                                <a class="ed-gantt__name" href="{{ route('projects.show', $project->id) }}" title="{{ $project->project_name }}">{{ $project->project_name }}</a>
                                <div class="ed-gantt__track">
                                    <div class="ed-gantt__today" style="inset-inline-start:{{ $todayPos }}%"></div>
                                    <div class="ed-gantt__bar {{ $late ? 'is-late' : '' }}" style="inset-inline-start:{{ $offset }}%;width:{{ $width }}%" title="{{ Labels::date($start) }} - {{ Labels::date($end) }}, {{ $progress }}%"><i style="width:{{ $progress }}%"></i></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @if ($undated > 0)<p class="ed-hint" style="padding:0 18px 14px">{{ $undated }} {{ __('مشروع بلا تواريخ لا يظهر هنا.') }}</p>@endif
            @endif
        @endif
    </section>
</div>

@if ($canEdit && in_array($view, ['cards', 'table'], true) && $projects->isNotEmpty())
    <form id="edBulk" method="POST" action="{{ route('edata.projects.bulk') }}" class="ed-bulk" data-bulk hidden>
        @csrf
        <span class="ed-bulk__count"><b class="ed-num" data-bulk-count>0</b> {{ __('مشروع محدد') }}</span>
        <button type="button" class="ed-btn ed-btn--ghost ed-btn--sm" data-bulk-toggle>{{ __('تحديد كل الظاهر') }}</button>
        <label class="ed-bulk__to">{{ __('غيّر الحالة إلى') }}
            <select class="ed-select" name="status" required aria-label="{{ __('الحالة الجديدة') }}">
                @foreach (Labels::PROJECT_STATUSES as $value => $pair)<option value="{{ $value }}" @selected($value === 'complete')>{{ __($pair[0]) }}</option>@endforeach
            </select>
        </label>
        <button type="submit" class="ed-btn ed-btn--primary ed-btn--sm"><i class="ti ti-check"></i>{{ __('تطبيق') }}</button>
        <button type="button" class="ed-btn ed-btn--ghost ed-btn--sm" data-bulk-clear aria-label="{{ __('إلغاء التحديد') }}"><i class="ti ti-x"></i></button>
    </form>
@endif
@endsection

@push('edata-scripts')
<script>
(function () {
    // Several projects at once: tick cards or rows, pick a status, apply.
    var form = document.querySelector('[data-bulk]');
    if (form) {
        var items = function () { return Array.prototype.slice.call(document.querySelectorAll('[data-bulk-item]')); };
        var all = document.querySelector('[data-bulk-all]');
        var sync = function () {
            var on = items().filter(function (c) { return c.checked; }).length;
            form.hidden = on === 0;
            form.querySelector('[data-bulk-count]').textContent = on;
            form.querySelector('[data-bulk-toggle]').textContent = on === items().length ? @json(__('إلغاء تحديد الكل')) : @json(__('تحديد كل الظاهر'));
            if (all) { all.checked = on > 0 && on === items().length; all.indeterminate = on > 0 && on < items().length; }
            items().forEach(function (c) { var card = c.closest('.ed-pcard, tr'); if (card) { card.classList.toggle('is-picked', c.checked); } });
        };
        var setAll = function (value) { items().forEach(function (c) { c.checked = value; }); sync(); };
        document.addEventListener('change', function (e) {
            if (e.target.matches('[data-bulk-item]')) { sync(); }
            if (e.target.matches('[data-bulk-all]')) { setAll(e.target.checked); }
        });
        form.querySelector('[data-bulk-toggle]').addEventListener('click', function () { setAll(!items().every(function (c) { return c.checked; })); });
        form.querySelector('[data-bulk-clear]').addEventListener('click', function () { setAll(false); });
        sync();
    }

    // Each card is a small glass tank: the liquid rises to the project's progress,
    // the number counts up with it, and the glass catches the light under the pointer.
    var stage = document.querySelector('[data-pstage]');
    if (!stage) { return; }
    var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var cards = Array.prototype.slice.call(stage.querySelectorAll('.ed-pcard'));
    function countUp(el) {
        var target = parseInt(el.dataset.pct, 10) || 0;
        if (still || target === 0) { el.textContent = target; return; }
        var start = null, ms = 1100;
        function step(t) {
            if (start === null) { start = t; }
            var k = Math.min(1, (t - start) / ms);
            el.textContent = Math.round(target * (1 - Math.pow(1 - k, 3)));
            if (k < 1) { requestAnimationFrame(step); }
        }
        el.textContent = 0;
        requestAnimationFrame(step);
        // A background tab pauses animation frames; never leave the number short.
        setTimeout(function () { el.textContent = target; }, ms + 400);
    }
    var seen = function (card) {
        card.classList.add('is-in');
        var n = card.querySelector("[data-pct]");
        if (n) { setTimeout(function () { countUp(n); }, (parseInt(card.style.getPropertyValue('--i'), 10) || 0) * 45 + 150); }
    };
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) { if (e.isIntersecting) { seen(e.target); io.unobserve(e.target); } });
        }, { threshold: .25 });
        cards.forEach(function (c) { io.observe(c); });
    } else {
        cards.forEach(seen);
    }
    if (still || !window.matchMedia('(hover: hover)').matches) { return; }
    cards.forEach(function (card) {
        card.addEventListener('pointermove', function (e) {
            var r = card.getBoundingClientRect();
            var x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
            card.style.setProperty('--mx', (x * 100) + '%');
            card.style.setProperty('--my', (y * 100) + '%');
            card.style.setProperty('--rx', ((0.5 - y) * 6).toFixed(2) + 'deg');
            card.style.setProperty('--ry', ((x - 0.5) * 8).toFixed(2) + 'deg');
            card.style.setProperty('--tilt', ((x - 0.5) * -10).toFixed(2) + 'deg');
        });
        card.addEventListener('pointerleave', function () {
            ['--rx', '--ry', '--tilt'].forEach(function (k) { card.style.setProperty(k, '0deg'); });
        });
    });
})();
</script>
@endpush
