<?php
declare(strict_types=1);

// Fixed, trusted SVG paths; unknown categories receive a neutral catalog icon.
function home_category_visual(string $slug): array {
    $slug=strtolower($slug);
    $icons=[
        'payment'=>['tone'=>'teal','svg'=>'<rect x="2" y="5" width="20" height="14" rx="3"/><path d="M2 10h20M6 15h4m4 0h3"/>'],
        'pc'=>['tone'=>'blue','svg'=>'<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M12 17v4m-5 0h10"/>'],
        'mobile'=>['tone'=>'violet','svg'=>'<rect x="6" y="2" width="12" height="20" rx="3"/><path d="M10 18h4"/>'],
        'game'=>['tone'=>'indigo','svg'=>'<path d="M7 7h10c3 0 4 3 5 8s-3 5-5 2l-2-2H9l-2 2c-2 3-6 3-5-2s2-8 5-8Z"/><path d="M7 10v4m-2-2h4m7-1h.01m3 2h.01"/>'],
        'gift'=>['tone'=>'amber','svg'=>'<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v9h14v-9M12 8v13M12 8H8a3 3 0 1 1 3-3l1 3Zm0 0h4a3 3 0 1 0-3-3l-1 3Z"/>'],
        'catalog'=>['tone'=>'blue','svg'=>'<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>']
    ];
    foreach (['payment'=>'paykwik|odeme|payment|wallet|cuzdan','pc'=>'(^|-)pc(-|$)|steam|windows|epic','mobile'=>'mobil|mobile|android|ios|pubg','gift'=>'hediye|gift|abonelik|uyelik','game'=>'oyun|game|konsol|playstation|xbox|nintendo'] as $key=>$pattern) {
        if (preg_match('~'.$pattern.'~',$slug)) return $icons[$key];
    }
    return $icons['catalog'];
}
