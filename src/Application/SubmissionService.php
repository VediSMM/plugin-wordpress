<?php

declare(strict_types=1);

namespace VediSMM\WordPress\Application;

use RuntimeException;
use VediSMM\WordPress\Api\VediSMMGateway;
use VediSMM\WordPress\Domain\Idempotency;
use VediSMM\WordPress\WordPress\ContentMapper;

final class SubmissionService
{
    public function __construct(
        private readonly VediSMMGateway $gateway,
        private readonly string $installationId
    ) {
    }

    /** @param array<string,mixed> $post @param array<string,array<int,mixed>> $targets @param array<string,mixed> $context */
    public function submit(array $post, array $targets, array $context): SubmissionResult
    {
        if (($context['can_publish'] ?? false) !== true) {
            throw new RuntimeException('vedismm_permission_denied');
        }
        if (($context['nonce_valid'] ?? false) !== true) {
            throw new RuntimeException('vedismm_invalid_nonce');
        }

        $action = (string) ($context['action'] ?? 'draft');
        $entityId = (int) ($post['ID'] ?? 0);
        $revision = (int) ($context['revision'] ?? 1);
        $tracking = is_array($context['tracking'] ?? null) ? $context['tracking'] : [];
        // Only a draft may acquire a destination without an explicit selection.
        $account = getenv('VEDISMM_VK_ACCOUNT_ID');
        if ($account !== false && $account !== '') {
            $ids = $targets['account_ids'] ?? [];
            if (!preg_match('/^[1-9][0-9]{0,9}$/D', $account) || (string) (int) $account !== $account || (int) $account > 4294967295
                || !empty($targets['group_ids'])
                || ($ids !== [(int) $account] && $ids !== [$account]
                    && ($ids !== [] || ($context['action'] ?? 'draft') !== 'draft'))) {
                throw new RuntimeException('community_token_restricted', 403);
            }
            $targets['account_ids'] = [(int) $account];
        }
        $draft = ContentMapper::fromPost($post, $targets, $tracking);
        $draftKey = Idempotency::forAction($this->installationId, 'post', $entityId, $revision, 'draft');
        // Two different unsaved editor states can share the same WordPress modification time.
        $draftKey .= ':' . substr(hash('sha256', json_encode($draft->toArray(), JSON_THROW_ON_ERROR)), 0, 16);
        $draftResponse = $this->gateway->createDraft($draft, $draftKey);
        $draftData = is_array($draftResponse['body']['data'] ?? null) ? $draftResponse['body']['data'] : [];
        $draftId = (int) ($draftData['id'] ?? 0);
        $version = (int) ($draftData['version'] ?? 1);
        $etag = $draftResponse['headers']['ETag'] ?? null;

        if ($action === 'draft') {
            return $this->result($entityId, $revision, 'draft', $draftResponse, $draftId, null, $draftKey, $etag, $version);
        }

        if ($action === 'schedule') {
            $scheduleResponse = $this->gateway->schedule(
                $draftId,
                (string) $etag,
                (string) ($context['scheduled_at'] ?? '')
            );

            return $this->result($entityId, $revision, 'schedule', $scheduleResponse, $draftId, null, $draftKey, $scheduleResponse['headers']['ETag'] ?? null, $version + 1);
        }

        if ($action === 'publish') {
            $publishKey = Idempotency::forAction($this->installationId, 'post', $entityId, $revision, 'publish');
            if ($account !== false && $account !== '') {
                $publishKey .= ':vk-' . $account;
            }
            $publishResponse = $this->gateway->publish($draftId, $version, $publishKey);
            $publishData = is_array($publishResponse['body']['data'] ?? null) ? $publishResponse['body']['data'] : [];

            return $this->result(
                $entityId,
                $revision,
                'publish',
                $publishResponse,
                $draftId,
                (int) ($publishData['id'] ?? 0),
                $publishKey,
                null,
                $version
            );
        }

        throw new RuntimeException('vedismm_unknown_action');
    }

    /** @param array{headers:array<string,string>,body:array<string,mixed>} $response */
    private function result(
        int $entityId,
        int $revision,
        string $action,
        array $response,
        int $postId,
        ?int $jobId,
        ?string $idempotencyKey,
        ?string $etag,
        int $version
    ): SubmissionResult {
        $data = is_array($response['body']['data'] ?? null) ? $response['body']['data'] : [];
        $requestId = $response['headers']['Request-Id'] ?? null;

        return new SubmissionResult(
            $postId,
            (string) ($data['status'] ?? 'unknown'),
            $jobId,
            $requestId,
            $idempotencyKey,
            [
                'entity_type' => 'post',
                'entity_id' => $entityId,
                'revision' => $revision,
                'action' => $action,
                'request_id' => $requestId,
            ],
            $etag,
            $version
        );
    }
}
