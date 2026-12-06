{{-- The working-time chip in the top bar. Also sent on its own after clock-in or clock-out. --}}
@if ($edEmployee)
    @if ($edOpen)
        <a class="ed-clockchip is-on" href="{{ route('edata.me.attendance') }}" data-clockchip data-server-epoch="{{ now('UTC')->getTimestamp() }}" data-open-since="{{ $edService->moment($edOpen, 'in')->getTimestamp() }}">
            <i class="ed-pulse"></i><span class="t">{{ __('تعمل منذ') }}</span> <b class="ed-ltr">00:00:00</b>
        </a>
    @else
        <a class="ed-clockchip" href="{{ route('edata.me.attendance') }}"><i class="ed-pulse"></i><span>{{ __('سجّل حضورك') }}</span></a>
    @endif
@endif
