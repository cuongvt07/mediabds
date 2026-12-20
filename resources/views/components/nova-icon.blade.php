@props(['name'])

@php($iconPath = 'nova/thuong_hieu_ui/icons_svg/' . $name . '.svg')

@if (is_file(public_path($iconPath)))
    <img src="{{ asset($iconPath) }}" alt="" {{ $attributes->merge(['class' => 'h-5 w-5 shrink-0 object-contain']) }}>
@else
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->merge(['class' => 'h-5 w-5 shrink-0']) }}>
        @switch($name)
            @case('icon-tong-quan')
                <rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>
                @break
            @case('icon-nhan-su')
                <circle cx="9" cy="8" r="3.2"/><path d="M3.5 20c.5-3.4 2.3-5.2 5.5-5.2s5 1.8 5.5 5.2"/><path d="M15.5 5.2a3.2 3.2 0 0 1 0 5.7M17 14.8c2.1.7 3.2 2.4 3.5 5.2"/>
                @break
            @case('icon-nguon-hang')
            @case('icon-them-moi')
                <circle cx="12" cy="12" r="8.5"/><path d="M12 8v8M8 12h8"/>
                @break
            @case('icon-kho-bds')
                <path d="m3 10 9-7 9 7v10.5H3z"/><path d="M9 20.5v-7h6v7M8 9h.01M12 9h.01M16 9h.01"/>
                @break
            @case('icon-dinh-gia')
                <path d="M12 3v17M5 7h14M7 7l-4 8h8L7 7ZM17 7l-4 8h8l-4-8ZM8 21h8"/>
                @break
            @case('icon-crm-khach-hang')
                <circle cx="9" cy="8" r="3.2"/><path d="M3.5 20c.5-3.5 2.3-5.3 5.5-5.3 1.5 0 2.7.4 3.7 1.2"/><circle cx="17.2" cy="16.8" r="2.2"/><path d="m18.8 18.4 2 2"/>
                @break
            @case('icon-ghep-khach')
                <path d="M9.5 14.5 7 17a3.5 3.5 0 0 1-5-5l4-4a3.5 3.5 0 0 1 5 0M14.5 9.5 17 7a3.5 3.5 0 0 1 5 5l-4 4a3.5 3.5 0 0 1-5 0M8.5 15.5l7-7"/>
                @break
            @case('icon-cong-viec-lich')
                <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18M7.5 14h.01M12 14h.01M16.5 14h.01M7.5 17.5h.01M12 17.5h.01"/>
                @break
            @case('icon-hoa-hong-tai-chinh')
                <circle cx="12" cy="12" r="9"/><path d="M16 8.5c-.7-.7-1.7-1-3-1-1.6 0-2.7.8-2.7 2s1.1 1.8 2.7 2.2 2.7 1 2.7 2.3-1.1 2.2-2.8 2.2c-1.3 0-2.4-.4-3.2-1.2M12.7 5.8v1.7m0 9.7v1.2"/>
                @break
            @case('icon-bao-cao')
                <path d="M4 20V11M10 20V5M16 20v-8M22 20V8M2 20h21"/>
                @break
            @case('icon-bao-mat')
                <path d="M12 3.2 5 6v5.6c0 4.4 2.9 8 7 9.2 4.1-1.2 7-4.8 7-9.2V6l-7-2.8Z"/><path d="m9 12.2 2.1 2.1 3.9-4.2"/>
                @break
            @case('icon-thong-bao')
                <path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 2H4.5l1.5-2ZM10 20.5a2.2 2.2 0 0 0 4 0"/>
                @break
            @case('icon-dang-xuat')
                <path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5M14 16l4-4-4-4M18 12H8"/>
                @break
            @case('icon-tim-kiem')
                <circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/>
                @break
            @case('icon-to-chuc-mang-luoi')
                <circle cx="12" cy="5" r="2.3"/><circle cx="5" cy="19" r="2.3"/><circle cx="19" cy="19" r="2.3"/><path d="M12 7.5v5m0 0H5v4.2m7-4.2h7v4.2"/>
                @break
            @default
                <circle cx="12" cy="12" r="8.5"/><path d="M12 8v8m-4-4h8"/>
        @endswitch
    </svg>
@endif
