<?php
$fn = __DIR__ . '/assets/images/hero_banner.jpg';
echo "Path: $fn\n";
echo "Exists: " . (file_exists($fn) ? 'YES' : 'NO') . "\n";
echo "Is readable: " . (is_readable($fn) ? 'YES' : 'NO') . "\n";
