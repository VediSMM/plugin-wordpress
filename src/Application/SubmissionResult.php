<?php

declare(strict_types=1);

namespace VediSMM\WordPress\Application;

final class SubmissionResult
{
    /** @param array<string,mixed> $audit */
    public function __construct(
        public readonly int $postId,
        public readonly string $status,
        public readonly ?int $jobId,
        public readonly ?string $requestId,
        public readonly ?string $idempotencyKey,
        public readonly array $audit,
        public readonly ?string $etag = null,
        public readonly int $version = 1
    ) {
    }
}
