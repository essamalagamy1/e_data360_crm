{{-- Small animated scene on a project card.
     done: three people facing you and waving goodbye: a man in a suit, a woman, and a
     Saudi man in thobe, shemagh and agal.
     work: someone at their desk typing, a live bar chart on the laptop (a sweat drop when late). --}}
@if ($kind === 'done')
    <svg class="ed-pfig ed-pfig--done" viewBox="0 0 84 66" role="img" aria-label="{{ __('تم التسليم') }}">
        <ellipse class="ed-pfig__shadow" cx="42" cy="61" rx="38" ry="3" />
        <g class="ed-pfig__spark">
            <path d="M28 3 l1.1 2.5 2.5 1.1 -2.5 1.1 -1.1 2.5 -1.1 -2.5 -2.5 -1.1 2.5 -1.1z" />
            <path class="s2" d="M56 4 l.9 2 2 .9 -2 .9 -.9 2 -.9 -2 -2 -.9 2 -.9z" />
        </g>
        {{-- man in a suit, thumbs up --}}
        <g class="ed-pfig__p1">
            <path class="pants" d="M9 44 H19 L18.6 59 H14.6 L14 50 L13.4 59 H9.4 Z" />
            <path class="suit-a" d="M6.6 26 Q14 22.6 21.4 26 L22.4 45 H5.6 Z" />
            <path class="shirt" d="M12 24.6 L14 30.2 L16 24.6 Z" />
            <path class="tie" d="M14 25.8 l1.1 1.4 -1.1 5.4 -1.1 -5.4z" />
            <circle class="skin" cx="14" cy="16.4" r="5.5" />
            <path class="hair" d="M8.6 15.6 a5.5 5.5 0 0 1 10.8 0 q-2.6 -2.4 -5.4 -2 q-3 -.2 -5.4 2z" />
            <circle class="eye" cx="12" cy="16.8" r=".8" /><circle class="eye" cx="16" cy="16.8" r=".8" />
            <path class="smile" d="M12.3 18.9 Q14 20.3 15.7 18.9" />
            <g class="ed-pfig__wave is-late-start">
                <path class="arm-suit" d="M20.4 27.6 Q24 25.6 25.6 20.8" />
                <circle class="skin" cx="25.8" cy="19.4" r="2.3" />
            </g>
        </g>
        {{-- woman in a hijab, waving --}}
        <g class="ed-pfig__p2">
            <path class="abaya" d="M34.6 26 Q42 22.4 49.4 26 L51.6 59 H32.4 Z" />
            <circle class="hijab" cx="42" cy="16.2" r="7" />
            <circle class="skin" cx="42" cy="16.8" r="4.8" />
            <path class="hijab" d="M36.4 20 Q42 26 47.6 20 L48.8 24.6 Q42 29.4 35.2 24.6 Z" />
            <circle class="eye" cx="40.2" cy="16.8" r=".8" /><circle class="eye" cx="43.8" cy="16.8" r=".8" />
            <path class="smile" d="M40.5 18.9 Q42 20.1 43.5 18.9" />
            <g class="ed-pfig__wave">
                <path class="arm-abaya" d="M48.4 27.6 Q52 25.6 53.6 20.8" />
                <circle class="skin" cx="53.8" cy="19.4" r="2.3" />
            </g>
        </g>
        {{-- Saudi man in thobe, shemagh and agal, waving goodbye --}}
        <g class="ed-pfig__p3">
            <path class="shemagh" d="M63.6 15 Q63.4 8 70 7.6 Q76.6 8 76.4 15 L78.6 28 Q75 26 74.4 21.6 H65.6 Q65 26 61.4 28 Z" />
            <path class="thobe" d="M62.8 26 Q70 22.6 77.2 26 L79.2 59 H60.8 Z" />
            <path class="thobe-line" d="M70 26.4 V38" />
            <circle class="skin" cx="70" cy="16.6" r="5.3" />
            <path class="beard" d="M65.2 18 Q70 24.6 74.8 18 Q74 21.8 70 22.2 Q66 21.8 65.2 18z" />
            <path class="shemagh" d="M63.6 15.2 a6.4 6.4 0 0 1 12.8 0 Z" />
            <path class="shemagh-check" d="M65.6 13.2 H74.4 M66.8 11.2 H73.2 M68 9.4 V15 M72 9.4 V15" />
            <ellipse class="agal" cx="70" cy="10.3" rx="6.2" ry="1.6" />
            <circle class="eye" cx="68" cy="16.9" r=".8" /><circle class="eye" cx="72" cy="16.9" r=".8" />
            <path class="smile" d="M68.4 19 Q70 20.2 71.6 19" />
            <g class="ed-pfig__wave is-mirror">
                <path class="arm-thobe-o" d="M63.6 27.6 Q60 25.6 58.4 20.8" />
                <path class="arm-thobe" d="M63.6 27.6 Q60 25.6 58.4 20.8" />
                <circle class="skin" cx="58.2" cy="19.4" r="2.3" />
            </g>
        </g>
    </svg>
@else
    <svg class="ed-pfig ed-pfig--work {{ !empty($late) ? 'is-late' : '' }}" viewBox="0 0 84 66" role="img" aria-label="{{ __('قيد التنفيذ') }}">
        <ellipse class="ed-pfig__shadow" cx="42" cy="62" rx="36" ry="2.6" />
        <rect class="chair" x="7" y="27" width="5" height="20" rx="2" />
        <rect class="chair" x="7" y="43" width="22" height="4" rx="2" />
        <rect class="chair" x="16" y="47" width="3" height="13" />
        <g class="ed-pfig__body">
            <path class="robe-a" d="M13 27 Q20 22 28 27 L31 45 H11 Z" />
            <path class="leg" d="M20 45 H36 V59" />
            <circle class="skin" cx="21" cy="17" r="6.3" />
            <path class="hair" d="M14.8 16 a6.3 6.3 0 0 1 12.4 -.6 q-4 -2.6 -8.4 -1.4 q-2.4 .6 -4 2z" />
            <circle class="eye" cx="24.3" cy="17.6" r=".9" />
            <path class="ed-pfig__arm arm-a" d="M24 30 Q31 36 42 37" />
        </g>
        <rect class="desk" x="31" y="40" width="48" height="3.2" rx="1.2" />
        <rect class="desk" x="35" y="43" width="2.6" height="17" />
        <rect class="desk" x="72" y="43" width="2.6" height="17" />
        <rect class="laptop" x="45" y="22" width="22" height="16" rx="1.8" />
        <rect class="laptop-base" x="40" y="38" width="30" height="2.2" rx="1" />
        <g class="ed-pfig__bars">
            <rect x="49" y="28" width="3" height="7" /><rect class="b2" x="54" y="28" width="3" height="7" /><rect class="b3" x="59" y="28" width="3" height="7" />
        </g>
        <rect class="cup" x="71" y="34" width="5" height="6" rx="1" />
        <path class="ed-pfig__steam" d="M73.5 32 q-1.6 -2 0 -4 q1.6 -2 0 -4" />
        <path class="ed-pfig__drop" d="M28.4 8 q1.6 2.6 0 3.6 q-1.6 -1 0 -3.6z" />
    </svg>
@endif
