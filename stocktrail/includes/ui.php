<?php
// Local SVG icons: no external scripts or fonts required.
function ui_icon(string $name, string $class = 'icon'): string {
    $paths = [
        'box'=>'<path d="m12 3 9 5-9 5-9-5 9-5Z M3 8v9l9 5 9-5V8 M12 13v9 M7.5 5.5l9 5"/>',
        'dashboard'=>'<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'users'=>'<circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2 M16 5a3 3 0 0 1 0 6 M21 20v-2a6 6 0 0 0-4-5.7"/>',
        'logout'=>'<path d="M10 17l5-5-5-5 M15 12H3 M15 3h5a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1h-5"/>',
        'menu'=>'<path d="M4 6h16 M4 12h16 M4 18h16"/>',
        'eye'=>'<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'eyeoff'=>'<path d="m3 3 18 18 M10 5a11 11 0 0 1 12 7 15 15 0 0 1-4 4 M6 6a16 16 0 0 0-4 6s3.6 7 10 7a10 10 0 0 0 4-.8"/>',
        'plus'=>'<path d="M12 5v14 M5 12h14"/>',
        'layers'=>'<path d="m12 3 10 5-10 5L2 8l10-5Z M2 12l10 5 10-5 M2 16l10 5 10-5"/>',
        'alert'=>'<path d="M12 3 2 20h20L12 3Z M12 9v4 M12 17h.01"/>',
        'empty'=>'<circle cx="12" cy="12" r="9"/><path d="m8 8 8 8 M16 8l-8 8"/>',
        'arrow'=>'<path d="M5 12h14 M13 6l6 6-6 6"/>',
        'check'=>'<path d="m5 12 4 4L19 6"/>',
        'history'=>'<path d="M3 12a9 9 0 1 1 3 6.7 M3 4v8h8 M12 7v5l3 2"/>',
        'stockin'=>'<path d="M12 3v12m-5-5 5 5 5-5M4 15v6h16v-6"/>',
        'stockout'=>'<path d="M12 15V3m-5 5 5-5 5 5M4 15v6h16v-6"/>',
        'report'=>'<path d="M4 3h16v18H4z M8 15v2 M12 11v6 M16 7v10"/>',
        'lock'=>'<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3 M12 14v3"/>',
    ];
    return '<svg class="'.htmlspecialchars($class, ENT_QUOTES, 'UTF-8').'" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name] ?? $paths['box']).'</svg>';
}
function stock_badge(int $quantity, int $reorder): string {
    if ($quantity === 0) return '<span class="badge out">Out of stock</span>';
    if ($quantity <= $reorder) return '<span class="badge low">Low stock</span>';
    return '<span class="badge okb">In stock</span>';
}
