<svg xmlns="http://www.w3.org/2000/svg" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('arrow-right')
            <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
            @break
        @case('arrow-up-right')
            <path d="M7 17 17 7"/><path d="M7 7h10v10"/>
            @break
        @case('arrow-left')
            <path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>
            @break
        @case('search')
            <circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/>
            @break
        @case('home')
            <path d="m3 10 9-7 9 7"/><path d="M5 9.5V21h14V9.5"/><path d="M9 21v-7h6v7"/>
            @break
        @case('plus')
            <path d="M12 5v14"/><path d="M5 12h14"/>
            @break
        @case('x')
            <path d="m18 6-12 12"/><path d="m6 6 12 12"/>
            @break
        @case('grip')
            <circle cx="8" cy="6" r="1" fill="currentColor"/><circle cx="16" cy="6" r="1" fill="currentColor"/>
            <circle cx="8" cy="12" r="1" fill="currentColor"/><circle cx="16" cy="12" r="1" fill="currentColor"/>
            <circle cx="8" cy="18" r="1" fill="currentColor"/><circle cx="16" cy="18" r="1" fill="currentColor"/>
            @break
        @case('star')
            <path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"/>
            @break
        @case('rotate-ccw')
            <path d="M3 12a9 9 0 1 0 2.64-6.36L3 8"/>
            <path d="M3 3v5h5"/>
            @break
        @case('lock')
            <rect x="3" y="11" width="18" height="10" rx="2"/>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            @break
        @case('clock')
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 7v5l3 2"/>
            @break
        @case('image')
            <rect x="3" y="3" width="18" height="18" rx="2"/>
            <circle cx="8.5" cy="8.5" r="1.5"/>
            <path d="m21 15-5-5L5 21"/>
            @break
        @case('share')
            <circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/>
            <path d="m8.2 10.8 7.6-4.5"/><path d="m8.2 13.2 7.6 4.5"/>
            @break
        @case('copy')
            <rect x="8" y="8" width="12" height="12" rx="2"/>
            <path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/>
            @break
        @case('send')
            <path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>
            @break
        @case('download')
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
            <path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>
            @break
        @case('users')
            <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
            <circle cx="10" cy="7" r="4"/>
            <path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
            @break
        @case('eye')
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/>
            <circle cx="12" cy="12" r="3"/>
            @break
        @case('eye-off')
            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.4 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
            <path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3.6 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
            <path d="m2 2 20 20"/>
            @break
        @case('maximize')
            <path d="M15 3h6v6"/><path d="M9 21H3v-6"/><path d="m21 3-7 7"/><path d="m3 21 7-7"/>
            @break
        @case('minimize')
            <path d="M4 14h6v6"/><path d="M20 10h-6V4"/><path d="m14 10 7-7"/><path d="m3 21 7-7"/>
            @break
        @case('instagram')
            <rect x="3" y="3" width="18" height="18" rx="5"/>
            <circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".75" fill="currentColor" stroke="none"/>
            @break
        @case('facebook')
            <path d="M14 8h3V4h-3a5 5 0 0 0-5 5v3H6v4h3v5h4v-5h3l1-4h-4V9a1 1 0 0 1 1-1Z"/>
            @break
        @case('youtube')
            <rect x="2.5" y="5" width="19" height="14" rx="4"/>
            <path d="m10 9 5 3-5 3z" fill="currentColor" stroke="none"/>
            @break
        @case('tiktok')
            <path d="M15 4v10.5a4.5 4.5 0 1 1-4-4.47"/><path d="M15 4c.6 3.2 2.3 5.1 5 5.5"/>
            @break
        @case('x')
            <path d="M4 4 20 20"/><path d="M20 4 4 20"/>
            @break
        @case('whatsapp')
            <path d="M20.2 11.6a8.2 8.2 0 0 1-12.1 7.1L3 20l1.4-4.8a8.2 8.2 0 1 1 15.8-3.6Z"/>
            <path d="M9 8.6c.3-.5.6-.5.9-.5.2 0 .4 0 .6.5l.8 1.8c.1.3.1.5-.1.7l-.6.7c-.2.2-.1.4 0 .6.4.7 1.2 1.5 2 1.9.2.1.4.1.6-.1l.8-1c.2-.2.4-.2.7-.1l1.7.8c.3.1.4.3.4.5 0 .2-.2 1.1-.7 1.6-.5.5-1.3.7-2 .5a9.9 9.9 0 0 1-3.7-2.1 10.8 10.8 0 0 1-2.4-3c-.7-1.4 0-2.3.4-2.8Z"/>
            @break
        @default
            <circle cx="12" cy="12" r="9"/>
    @endswitch
</svg>
