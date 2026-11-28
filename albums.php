<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$root = __DIR__;
$metaFile = $root . '/data/albums.json';
$meta = file_exists($metaFile) ? json_decode(file_get_contents($metaFile), true) : [];

function scanAlbums($dir, $type, $meta) {
    $out = [];
    if (!is_dir($dir)) return $out;
    foreach (scandir($dir) as $f) {
        if ($f === '.' || $f === '..' || !is_dir("$dir/$f")) continue;
        $m = $meta[$type][$f] ?? [];
        $out[] = [
            'folder' => $f,
            'title'  => $m['title'] ?? $f,
            'desc'   => $m['desc'] ?? '',
            'tag'    => $m['tag'] ?? '',
            'year'   => $m['year'] ?? '',
            'order'  => $m['order'] ?? 999,
            'count'  => count(glob("$dir/$f/photo*.{jpg,jpeg,png,JPG,JPEG,PNG}", GLOB_BRACE)),
            'fb'     => $m['fb'] ?? '',
            'from'   => $m['from'] ?? '',
            'amount' => $m['amount'] ?? '',
            'desc2'  => $m['desc2'] ?? '',
        ];
    }
    usort($out, fn($a, $b) => [$a['order'], strcasecmp($a['folder'], $b['folder'])]
                          <=> [$b['order'], 0] ?: strcasecmp($a['folder'], $b['folder']));
    return $out;
}

echo json_encode([
    'projects' => scanAlbums("$root/images/projects", 'projects', $meta),
    'gallery'  => scanAlbums("$root/images/gallery", 'gallery', $meta),
], JSON_UNESCAPED_UNICODE);