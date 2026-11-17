<?php
// Database settings. These defaults match a stock XAMPP install.
// To change them, copy this file to config.php (ignored by Git) and edit the copy.
// PAWRANK_DB lets tests point the site at a disposable database copy.
return [
    'host' => '127.0.0.1',
    'port' => 3306,
    'name' => getenv('PAWRANK_DB') ?: 'pawrank',
    'user' => 'root',
    'pass' => '',
];
