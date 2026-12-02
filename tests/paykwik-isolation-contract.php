<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$admin=file_get_contents($root.'/app/admin.php');
$view=file_get_contents($root.'/app/views/admin/manage.php');
$category=file_get_contents($root.'/app/views/store/category.php');
$index=file_get_contents($root.'/index.php');
foreach ([
 [$admin, "WHERE id=? AND paykwik_enabled=1"],
 [$admin, "paykwik_enabled=0"],
 [$admin, "action==='save_product'"],
 [$view, "admin?section=paykwik&edit="],
 [$category, 'class="paykwik-list-row"'],
 [$index, "category_route_slug_from_path(\$path)==='paykwik-kodlari'"],
] as [$source,$needle]) {
 if (!str_contains($source,$needle)) throw new RuntimeException('Paykwik isolation missing: '.$needle);
}
