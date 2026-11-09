<?php
declare(strict_types=1);

foreach (['dane/gra', 'src/Database', 'src/Nagrody'] as $file) {
    require_once __DIR__ . "/$file.php";
}
header('Content-Type: text/html; charset=utf-8');
require __DIR__ . '/src/widok.php';
