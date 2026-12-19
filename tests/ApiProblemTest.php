<?php

declare(strict_types=1);

use VediSMM\WordPress\Api\VediSMMGateway;

require dirname(__DIR__) . '/src/Api/VediSMMGateway.php';

function vedi_submission_result(array $fixture): array
{
    $transport = static fn (array $request): array => $fixture;
    $gateway = new VediSMMGateway('token-for-tests', $transport);

    return $gateway->publish(17, 2, 'test-key');
}

foreach ([
    [422, 'inactive_account', 'https://vedismm.ru/app/accounts'],
    [401, 'invalid_token', 'API token'],
    [403, 'insufficient_scope', 'permissions'],
    [429, 'rate_limit_exceeded', 'request limit'],
    [503, 'provider_unavailable', 'temporarily unavailable'],
    [422, 'unrecognized_code', 'HTTP 422'],
] as [$status, $code, $expected]) {
    try {
        vedi_submission_result([
            'status' => $status,
            'body' => ['status' => $status, 'code' => $code, 'detail' => 'private detail token-for-tests'],
        ]);
        fwrite(STDERR, "The integration accepted rejected HTTP $status.\n");
        exit(1);
    } catch (RuntimeException $error) {
        if (!str_contains($error->getMessage(), $expected) || str_contains($error->getMessage(), 'private detail')) {
            fwrite(STDERR, "The integration did not report a safe next action for HTTP $status.\n");
            exit(1);
        }
    }
}

$accepted = vedi_submission_result([
    'status' => 202,
    'headers' => ['Request-Id' => 'ok'],
    'body' => ['data' => ['id' => 5, 'status' => 'queued']],
]);
if (($accepted['body']['data']['id'] ?? null) !== 5) {
    exit(1);
}
echo "VediSMM API problem compatibility passed.\n";

foreach ([[200, ['data' => []], true], [200, [], false], [401, [], false], [403, [], false], [503, [], false]] as [$status, $body, $expected]) {
    $seen = [];
    $gateway = new VediSMMGateway('fixture', static function ($request) use (&$seen, $status, $body) {
        $seen[] = [$request['method'], $request['path']];
        return compact('status', 'body');
    });
    try {
        $gateway->verify();
        $ok = true;
    } catch (RuntimeException) {
        $ok = false;
    }
    if ($expected !== $ok || $seen !== [['GET', '/posts?limit=1']]) {
        throw new RuntimeException('Token verification must only read a valid posts response.');
    }
}
echo "Token verification passed.\n";
