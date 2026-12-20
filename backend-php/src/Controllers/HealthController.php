<?php

declare(strict_types=1);

namespace CreditLens\Controllers;

use CreditLens\Http\Response;

final class HealthController
{
    public function health(): Response
    {
        return Response::json([
            'status' => 'ok',
            'service' => 'creditlens-api',
        ]);
    }
}
