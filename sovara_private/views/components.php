<?php
function icon(string $name, int $size=18): string {
 $p=[
 'globe'=>'<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a16 16 0 0 1 0 18M12 3a16 16 0 0 0 0 18"/>',
 'crown'=>'<path d="m2 8 5 4 5-8 5 8 5-4-2 11H4L2 8Z"/><path d="M4 21h16"/>',
 'landmark'=>'<path d="m3 10 9-7 9 7H3ZM5 10v9M10 10v9M14 10v9M19 10v9M3 21h18"/>',
 'chart'=>'<path d="M3 21V3M3 21h18M7 17v-5M12 17V8M17 17V5"/>',
 'shield'=>'<path d="m12 2 9 4v6c0 6-4 9-9 10-5-1-9-4-9-10V6l9-4Z"/>',
 'users'=>'<circle cx="8" cy="8" r="3"/><path d="M2 21v-2a6 6 0 0 1 12 0v2M16 5a3 3 0 0 1 0 6M16 15a5 5 0 0 1 6 5"/>',
 'flag'=>'<path d="M4 22V3m0 1c5-3 8 3 14 0v11c-6 3-9-3-14 0"/>',
 'briefcase'=>'<rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12c6 4 12 4 18 0"/>',
 'scroll'=>'<path d="M7 3h13v15a3 3 0 0 1-6 0V6H4v13a3 3 0 0 0 3 3h10M4 6a3 3 0 0 1 6 0"/>',
 'mail'=>'<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 6 10 8 10-8"/>',
 'compass'=>'<circle cx="12" cy="12" r="10"/><path d="m15.5 8.5-3 7-4 1 3-7 4-1Z"/>',
 'file'=>'<path d="M6 2h9l5 5v15H6zM15 2v5h5M9 12h7M9 16h7"/>',
 'settings'=>'<circle cx="12" cy="12" r="3"/><path d="M19 13a7 7 0 0 0 0-2l2-2-2-4-3 1a7 7 0 0 0-2-1l-1-3h-4L8 5a7 7 0 0 0-2 1L3 5 1 9l2 2a7 7 0 0 0 0 2l-2 2 2 4 3-1a7 7 0 0 0 2 1l1 3h4l1-3a7 7 0 0 0 2-1l3 1 2-4-2-2Z"/>',
 'swords'=>'<path d="m3 3 7 7M2 2l10 10M10 10l11 11M21 3l-7 7M22 2 12 12M14 14 3 21"/>',
 'book'=>'<path d="M12 7c-4-3-8-3-10-2v14c3-1 7-1 10 2 3-3 7-3 10-2V5c-2-1-6-1-10 2ZM12 7v14"/>',
 'home'=>'<path d="m3 11 9-8 9 8v10H3V11ZM9 21v-7h6v7"/>',
 'arrow'=>'<path d="M4 12h16m-6-6 6 6-6 6"/>',
 'plus'=>'<path d="M12 5v14M5 12h14"/>',
 'search'=>'<circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/>',
 'check'=>'<path d="m4 12 5 5L20 6"/>',
 'spark'=>'<path d="m12 2 2.5 7.5L22 12l-7.5 2.5L12 22l-2.5-7.5L2 12l7.5-2.5L12 2Z"/>',
 ];
 return '<svg class="icon" aria-hidden="true" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'.($p[$name]??$p['globe']).'</svg>';
}
