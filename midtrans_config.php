<?php

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/midtrans_secret.php';

\Midtrans\Config::$serverKey = $midtransServerKey;
\Midtrans\Config::$clientKey = $midtransClientKey;

\Midtrans\Config::$isProduction = false;
\Midtrans\Config::$isSanitized = true;
\Midtrans\Config::$is3ds = true;
