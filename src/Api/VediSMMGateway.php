<?php

declare(strict_types=1);

namespace VediSMM\WordPress\Api;

use Closure;
use RuntimeException;
use Throwable;
use VediSMM\WordPress\Domain\DraftInput;

final class VediSMMGateway
{
    private Closure $transport;

    public function verify(): void
    {
        $response = $this->request('GET', '/posts?limit=1', [], []);
        $posts = $response['body']['data'] ?? null;
        if ($response['status'] !== 200 || !is_array($posts) || !array_is_list($posts)) {
            throw new RuntimeException('Unexpected API response');
        }
    }

    /** @param callable(array<string,mixed>): array<string,mixed> $transport */
    public function __construct(
        private readonly string $token,
        callable $transport,
        private readonly string $baseUrl = 'https://vedismm.ru/api/v1'
    ) {
        $this->transport = Closure::fromCallable($transport);
    }

    /** @return array{status:int,headers:array<string,string>,body:array<string,mixed>} */
    public function createDraft(DraftInput $input, string $idempotencyKey): array
    {
        return $this->request('POST', '/posts', [
            'Idempotency-Key' => $idempotencyKey,
        ], $input->toArray());
    }

    /** @return array{status:int,headers:array<string,string>,body:array<string,mixed>} */
    public function schedule(int $postId, string $etag, string $scheduledAt): array
    {
        return $this->request('POST', "/posts/{$postId}/schedule", [
            'If-Match' => $etag,
        ], ['scheduled_at' => $scheduledAt]);
    }

    /** @return array{status:int,headers:array<string,string>,body:array<string,mixed>} */
    public function publish(int $postId, int $version, string $idempotencyKey): array
    {
        return $this->request('POST', "/posts/{$postId}/publish", [
            'Idempotency-Key' => $idempotencyKey,
        ], ['version' => $version]);
    }

    /**
     * @param array<string,string> $headers
     * @param array<string,mixed> $body
     * @return array{status:int,headers:array<string,string>,body:array<string,mixed>}
     */
    private function request(string $method, string $path, array $headers, array $body): array
    {
        $request = [
            'method' => $method,
            'base_url' => $this->baseUrl,
            'path' => $path,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->token,
                'Content-Type' => 'application/json',
                'X-VediSMM-Client' => 'plugin-wordpress',
            ] + $headers,
            'body' => $body,
        ];

        try {
            $response = ($this->transport)($request);
        } catch (Throwable $exception) {
            throw new RuntimeException('vedismm_api_error: ' . $this->redact($exception->getMessage()), 0, $exception);
        }

        self::requireSuccess($response);

        return [
            'status' => (int) ($response['status'] ?? 0),
            'headers' => is_array($response['headers'] ?? null) ? $response['headers'] : [],
            'body' => is_array($response['body'] ?? null) ? $response['body'] : [],
        ];
    }

    private function redact(string $message): string
    {
        $redacted = str_replace($this->token, '[redacted]', $message);

        return (string) preg_replace('/Bearer\s+\S+/i', 'Bearer [redacted]', $redacted);
    }

    /** @param array<string,mixed> $response */
    private static function requireSuccess(array $response): void
    {
        $body = is_array($response['body'] ?? null) ? $response['body'] : [];
        $status = (int) ($response['status'] ?? $body['status'] ?? 200);
        if ($status >= 200 && $status < 300) {
            return;
        }

        $message = match (true) {
            ($body['code'] ?? null) === 'inactive_account' =>
                'VediSMM requires attention for a connected social account. Check or reconnect it at https://vedismm.ru/app/accounts.',
            $status === 401 => 'VediSMM rejected the API token. Update it in the integration settings.',
            $status === 429 => 'VediSMM request limit reached. Pause requests and check https://vedismm.ru/app/api.',
            $status === 403 => 'VediSMM denied the operation. Check the API token permissions.',
            ($body['code'] ?? null) === 'provider_unavailable' =>
                'VediSMM could not reach the social network. It is temporarily unavailable.',
            default => "VediSMM rejected the request (HTTP {$status}).",
        };

        throw new RuntimeException($message, $status);
    }

    /** @return array<string,mixed> */
    public function getAudienceReport(int $days = 30, ?int $accountId = null, int $page = 1): array
    {
        if (!in_array($days, [7, 30, 90], true) || $page < 1 || $page > 1000000
            || ($accountId !== null && ($accountId < 1 || $accountId > 9999999999))) {
            throw new \InvalidArgumentException('invalid_audience_filter');
        }
        $path = '/analytics/audience-report?' . http_build_query(['days' => $days, 'page' => $page, 'account_id' => $accountId], '', '&');

        return $this->request('GET', $path, [], []);
    }
}
