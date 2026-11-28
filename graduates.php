<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$file = __DIR__ . '/data/graduates.json';
echo file_exists($file) ? file_get_contents($file) : '[]';