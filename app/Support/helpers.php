<?php

use Illuminate\Support\Facades\Auth;

if (!function_exists('current_company_id')) {
    /**
     * 当前租户ID。登录成功时写入 session('current_company_id')。
     * 平台超管 company_id=0 表示"平台上下文"，视为 null（不按租户过滤）。
     */
    function current_company_id(): ?int
    {
        $id = session('current_company_id');
        if ($id === null || $id === '' || (int) $id === 0) {
            return null;
        }
        return (int) $id;
    }
}

if (!function_exists('set_current_company')) {
    function set_current_company(?int $companyId): void
    {
        if ($companyId === null || $companyId === 0) {
            session(['current_company_id' => 0]);
        } else {
            session(['current_company_id' => $companyId]);
        }
    }
}

if (!function_exists('acting_company_id')) {
    /** 当前应管理的租户：平台超管=已进入的公司(上下文)，普通用户=自身公司。 */
    function acting_company_id(): ?int
    {
        $u = Auth::user();
        if (!$u) {
            return null;
        }
        return $u->is_super_admin ? current_company_id() : ($u->company_id ?: null);
    }
}

if (!function_exists('oa_icon')) {
    /** 统一线性图标（feather 风格，stroke=currentColor）。返回内联 SVG。 */
    function oa_icon(string $name, int $size = 18, float $stroke = 1.8): string
    {
        static $paths = [
            'home' => '<path d="M3 9.5 12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
            'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 20a2 2 0 0 1-3.4 0"/>',
            'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'clipboard' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2H9z"/><path d="M9 12h6M9 16h4"/>',
            'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9.5" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/>',
            'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a8 8 0 0 1 16 0v1"/>',
            'user-plus' => '<circle cx="9" cy="8" r="4"/><path d="M2 21v-1a7 7 0 0 1 12-4"/><path d="M17 11h6M20 8v6"/>',
            'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
            'map-pin' => '<path d="M21 10c0 6-9 13-9 13s-9-7-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
            'leaf' => '<path d="M11 20A7 7 0 0 1 4 13C4 8 8 4 20 4c0 12-4 16-9 16z"/><path d="M4 20C8 14 12 12 18 10"/>',
            'moon' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
            'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
            'check-square' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
            'dollar' => '<path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
            'receipt' => '<path d="M5 3v18l2-1 2 1 2-1 2 1 2-1 2 1V3z"/><path d="M8 8h8M8 12h8M8 16h5"/>',
            'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M3 12h18"/>',
            'link' => '<path d="M10 13a5 5 0 0 0 7 0l2-2a5 5 0 0 0-7-7l-1 1"/><path d="M14 11a5 5 0 0 0-7 0l-2 2a5 5 0 0 0 7 7l1-1"/>',
            'file-text' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h6"/>',
            'database' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
            'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
            'settings' => '<circle cx="12" cy="12" r="3.2"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.6 4.6 6.7 6.7M17.3 17.3l2.1 2.1M19.4 4.6 17.3 6.7M6.7 17.3 4.6 19.4"/>',
            'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
            'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
            'list' => '<path d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01"/>',
            'sliders' => '<path d="M4 21v-6M4 11V3M12 21v-8M12 9V3M20 21v-4M20 13V3M1.5 15h5M9.5 9h5M17.5 17h5"/>',
            'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18 15 15 0 0 1 0-18z"/>',
            'megaphone' => '<path d="M3 11v2a1 1 0 0 0 1 1h2l7 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M17 8a4 4 0 0 1 0 8"/>',
            'layers' => '<path d="M12 3 3 8l9 5 9-5z"/><path d="M3 13l9 5 9-5"/>',
            'building' => '<rect x="4" y="3" width="16" height="18" rx="1.5"/><path d="M9 21v-4h6v4M8 7h.01M12 7h.01M16 7h.01M8 11h.01M12 11h.01M16 11h.01"/>',
            'heart' => '<path d="M20.8 5.6a5 5 0 0 0-7.1 0L12 7.3l-1.7-1.7a5 5 0 0 0-7.1 7.1L12 21l8.8-8.3a5 5 0 0 0 0-7.1z"/>',
            'zap' => '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
            'code' => '<path d="m16 18 4-6-4-6M8 6l-4 6 4 6"/>',
            'rocket' => '<path d="M5 15c-1.5 1.3-2 5-2 5s3.7-.5 5-2"/><path d="M14 4c3 0 6 3 6 6 0 3-3 6-6 9-1-1-2-2-3-3-3-3-6-6-6-6 3-3 6-6 9-6z"/><circle cx="14.5" cy="9.5" r="1.5"/>',
            'credit' => '<rect x="2.5" y="5.5" width="19" height="14" rx="2"/><path d="M2.5 10.5h19M6 15h4"/>',
        ];
        $inner = $paths[$name] ?? $paths['layers'];
        $va = round($size * 0.15, 1);
        $style = "width:{$size}px;height:{$size}px;display:inline-block;vertical-align:-{$va}px;flex:none";
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $stroke . '" stroke-linecap="round" stroke-linejoin="round" style="' . $style . '">' . $inner . '</svg>';
    }
}
