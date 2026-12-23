@props(['name' => 'sparkles'])
<svg {{ $attributes->merge(['class' => 'icon', 'viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.7', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round', 'aria-hidden' => 'true']) }}>
@switch($name)
@case('trophy')<path d="M7 3h10v6a5 5 0 0 1-10 0Z M7 5H3v3a4 4 0 0 0 5 4 M17 5h4v3a4 4 0 0 1-5 4 M12 14v6 M8 21h8"/>@break
@case('android')<path d="M5 9h14v10H5Z M5 9a7 7 0 0 1 14 0 M8 3 6 1 M16 3l2-2 M2 10v7 M22 10v7 M8 19v3 M16 19v3"/><path d="M9 6h.01 M15 6h.01"/>@break
@case('apple')<path d="M16 2c-3 0-4 3-4 5 3 0 4-2 4-5Z M12 8C6 4 2 9 4 15c2 7 5 8 8 6 3 2 6 0 8-5-4-2-4-6-1-8-2-2-4-2-7 0Z"/>@break
@case('gift')<path d="M3 8h18v4H3Z M5 12v9h14v-9 M12 8v13 M12 8H8a3 3 0 1 1 3-3l1 3Zm0 0h4a3 3 0 1 0-3-3l-1 3Z"/>@break
@case('wallet')<path d="M21 8H5a3 3 0 0 1 0-6h13v6 M3 5v14a2 2 0 0 0 2 2h16V8 M21 12h-6v5h6 M17 14.5h.1"/>@break
@case('key')<circle cx="8" cy="8" r="5"/><path d="m12 12 9 9 M16 16l3-3 M19 19l3-3"/>@break
@case('exit')<path d="M10 3H3v18h7 M9 12h13 M18 8l4 4-4 4"/>@break
@case('history')<path d="M3 11a9 9 0 1 1 2 7 M3 4v7h7 M12 7v5l4 2"/>@break
@case('facebook')<path d="M14 22v-9h3l1-4h-4V7c0-1 1-2 2-2h2V1h-3c-4 0-6 2-6 6v2H6v4h3v9"/>@break
@case('telegram')<path d="m2 10 20-8-5 20-6-6-4 3v-6Z M7 13 19 5 M11 16l1-5"/>@break
@case('discord')<path d="m7 5 3-1 1 2h2l1-2 3 1c3 4 4 8 4 12l-5 3-2-3h-4l-2 3-5-3C3 13 4 9 7 5Z M8 13h.1 M16 13h.1 M9 16c2 1 4 1 6 0"/>@break
@case('compass')<circle cx="12" cy="12" r="9"/><path d="m16 8-2.5 5.5L8 16l2.5-5.5Z"/>@break
@case('sword')<path d="m14 3 7 0 0 7-11 11-7-7Z M5 12l7 7 M3 21l5-5 M17 7l-6 6"/>@break
@case('flame')<path d="M13 2c1 6-5 6-4 11-2-1-3-3-3-4-5 8 0 13 6 13 9 0 11-12 1-20Z M12 14c4 4 3 7 0 7s-4-3 0-7Z"/>@break
@case('target')<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><path d="M12 2v5 M12 17v5 M2 12h5 M17 12h5"/>@break
@case('grid')<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>@break
@case('help')<circle cx="12" cy="12" r="9"/><path d="M9 9a3 3 0 0 1 6 0c0 2-3 2-3 5 M12 17h.01"/>@break
@case('search')<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>@break
@case('download')<path d="M12 3v12 m-5-5 5 5 5-5 M4 16v5h16v-5"/>@break
@case('book')<path d="M12 5v16 M3 4c4-1 6 0 9 2 3-2 5-3 9-2v15c-4-1-6 0-9 2-3-2-5-3-9-2Z"/>@break
@case('chat')<path d="M21 11c0 5-5 8-10 8H5l-3 3V11C2 6 6 3 12 3s9 3 9 8Z M7 10h10 M7 14h6"/>@break
@case('bell')<path d="M18 8a6 6 0 0 0-12 0c0 7-3 8-3 9h18c0-1-3-2-3-9 M10 21h4"/>@break
@case('user')<circle cx="12" cy="7" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>@break
@case('menu')<path d="M4 6h16 M4 12h16 M4 18h16"/>@break
@case('close')<path d="m6 6 12 12 M6 18 18 6"/>@break
@case('clock')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@break
@case('pin')<path d="m9 3 10 10 M10 4l-4 7-3 2 8 8 2-3 7-4 M8 16l-6 6"/>@break
@case('check')<path d="m5 12 4 4L20 5"/>@break
@case('chevron')<path d="m9 5 7 7-7 7"/>@break
@case('copy')<rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V3H3v13h5"/>@break
@case('shield')<path d="m12 2 9 4v6c0 5-5 8-9 10-4-2-9-5-9-10V6Z M8 12l3 3 5-6"/>@break
@case('java')<path d="M3 10h14v5a5 5 0 0 1-5 5H8a5 5 0 0 1-5-5z M17 11h2a3 3 0 0 1 0 6h-2 M3 22h15 M7 7c-3-3 3-3 1-6 M12 7c-2-2 3-3 1-5"/>@break
@case('monitor')<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M12 17v4 M7 21h10"/>@break
@case('phone')<rect x="6" y="2" width="12" height="20" rx="3"/><path d="M10 18h4 M11 5h2"/>@break
@default<path d="m12 2 2.8 7.2L22 12l-7.2 2.8L12 22l-2.8-7.2L2 12l7.2-2.8Z M20 2v4 M18 4h4"/>
@endswitch
</svg>
