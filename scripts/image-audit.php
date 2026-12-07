<?php

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "== categories ==\n";
foreach (\App\Models\Category::query()->get(['id', 'name', 'image', 'updated_at']) as $c) {
    echo "{$c->id} {$c->name} | {$c->image} | {$c->updated_at}\n";
}

echo "== wine_images ==\n";
foreach (\App\Models\WineImage::query()->orderBy('wine_id')->get(['id', 'wine_id', 'image_path', 'is_primary', 'updated_at']) as $i) {
    echo "{$i->id} wine={$i->wine_id} primary=".(int) $i->is_primary." | {$i->image_path} | {$i->updated_at}\n";
}

echo "== packages ==\n";
foreach (\App\Models\Package::query()->get(['id', 'name', 'cover_image', 'updated_at']) as $p) {
    echo "{$p->id} {$p->name} | {$p->cover_image} | {$p->updated_at}\n";
}