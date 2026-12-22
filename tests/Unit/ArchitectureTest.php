<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

arch('models do not depend on the client, the network layer, services, repositories, requests or responses')
    ->expect('OpenFGA\Models')
    ->not->toUse([
        'OpenFGA\Client',
        'OpenFGA\ClientInterface',
        'OpenFGA\Network',
        'OpenFGA\Repositories',
        'OpenFGA\Requests',
        'OpenFGA\Responses',
        'OpenFGA\Services',
    ])
    ->ignoring('OpenFGA\Network\ErrorText');
