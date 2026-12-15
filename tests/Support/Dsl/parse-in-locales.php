<?php

declare(strict_types=1);

use OpenFGA\Models\AuthorizationModelInterface;
use OpenFGA\Tests\Support\Http\RecordingHttpClient;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$documents = array_map(
    static fn (string $document): string => base64_decode($document, true) ?: '',
    json_decode($argv[1] ?? '[]', true, 512, JSON_THROW_ON_ERROR),
);

$parse = static function (string $dsl): array | string {
    $http = new RecordingHttpClient(static fn () => throw new RuntimeException('the DSL parser sent a request'));
    $result = $http->client()->dsl($dsl);

    if ($result->failed()) {
        return $result->err()->context()['message'];
    }

    $model = $result->unwrap();

    if (! $model instanceof AuthorizationModelInterface) {
        throw new RuntimeException('the DSL parser returned no model');
    }

    $serialized = $model->jsonSerialize();
    unset($serialized['id']);

    return $serialized;
};

setlocale(LC_CTYPE, 'C');
$inC = array_map($parse, $documents);
$available = false !== setlocale(LC_CTYPE, 'en_US.UTF-8');
$inUtf8 = $available ? array_map($parse, $documents) : [];

echo json_encode(
    ['available' => $available, 'c' => $inC, 'utf8' => $inUtf8],
    JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE,
);
