<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use CreditLens\App;
use CreditLens\Config;
use CreditLens\Http\Request;

$config = new Config();
$app = new App($config);
$request = Request::fromGlobals();
$response = $app->handle($request);
$response->send($app->corsHeaders($request));
