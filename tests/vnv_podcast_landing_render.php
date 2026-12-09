<?php

$loader = require getenv('VNV_VENDOR_AUTOLOAD') ?: dirname(__DIR__) . '/vendor/autoload.php';
$loader->addPsr4('App\\', dirname(__DIR__) . '/src', true);
require dirname(__DIR__) . '/src/views/public/pages/podcast-live-streaming-south-florida/index.php';
