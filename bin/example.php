#!/usr/bin/php
<?php

declare(strict_types = 1);

require __DIR__ . '/../vendor/autoload.php';

use LaminasDbCompanion\Model\Example;

try {
    $model = new Example([
        'id' => 1,
        'name' => 'foo',
        'created_at' => 'now',
        'updated' => '2026-08-06 12:11:22-03:00',
    ]);
} catch (Exception $e) {
    echo $e->getMessage() . PHP_EOL;
    exit(1);
}

var_dump($model);
var_dump($model->extract());
