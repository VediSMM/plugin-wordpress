<?php

declare(strict_types=1);

namespace VediSMM\WordPress\WordPress;

use Throwable;
use VediSMM\WordPress\Application\SubmissionService;

final class PostSubmissionHandler
{
    public function __construct(private readonly ?SubmissionService $submissionService = null)
    {
    }

    public function register(): void
    {
        if (function_exists('add_action')) {
            add_action('wp_ajax_vedismm_draft', [$this, 'ajax']);
            add_action('save_post', [$this, 'handle'], 10, 3);
        }
    }

    public function ajax(): void
    {
        $postId = absint($_POST['post_id'] ?? 0);
        $post = $postId ? get_post($postId) : null;
        if (!$this->isExplicitSubmission($postId, $post)) {
            wp_send_json_error(['message' => __('You cannot edit this post or your session expired. Reload the page.', 'vedismm')], 403);
        }
        $post = clone $post;
        foreach (['editor_title' => 'post_title', 'editor_content' => 'post_content'] as $input => $field) {
            if (is_string($_POST[$input] ?? null)) {
                $post->$field = wp_unslash($_POST[$input]);
            }
        }
        if (trim($post->post_title . wp_strip_all_tags($post->post_content)) === '') {
            wp_send_json_error(['message' => __('Add a title or text before creating a draft.', 'vedismm')], 422);
        }
        try {
            $id = $this->send($postId, $post);
        } catch (Throwable $error) {
            wp_send_json_error(['message' => $this->message($error)], 400);
        }
        wp_send_json_success([
            'message' => __('Draft created. Nothing was published to social networks.', 'vedismm'),
            'url' => 'https://vedismm.ru/app/posts/' . $id . '/edit',
        ]);
    }

    public function handle(int $postId, mixed $post, mixed $update): void
    {
        if (!$this->isExplicitSubmission($postId, $post)) {
            return;
        }
        try {
            $this->send($postId, $post);
            $message = __('Draft created. Nothing was published to social networks.', 'vedismm');
        } catch (Throwable $error) {
            $message = $this->message($error);
        }
        if (function_exists('set_transient')) {
            set_transient(self::noticeKey(get_current_user_id(), $postId), $message, 120);
        }
    }

    private function message(Throwable $error): string
    {
        if ($error->getCode() === 401) {
            delete_option('vedismm_verified');
        }
        return SettingsPage::problem((int) $error->getCode());
    }

    private function send(int $postId, object $post): int
    {
        $tracking = self::normalizeTracking(is_array($_POST['vedismm_tracking'] ?? null) ? $_POST['vedismm_tracking'] : []);
        $service = $this->submissionService ?? $this->createSubmissionService();
        if (!$service) {
            throw new \RuntimeException('Missing token', 401);
        }
        $item = [
            'ID' => $postId,
            'post_title' => (string) ($post->post_title ?? ''),
            'post_content' => (string) ($post->post_content ?? ''),
            'permalink' => get_permalink($postId) ?: null,
        ];
        $result = $service->submit($item, [], [
            'can_publish' => true,
            'nonce_valid' => true,
            'revision' => self::revision($post),
            'action' => 'draft',
            'tracking' => $tracking,
        ]);
        if ($result->postId <= 0 || $result->status !== 'draft') {
            throw new \RuntimeException('Invalid draft response');
        }
        update_post_meta($postId, '_vedismm_tracking', $tracking);
        return $result->postId;
    }

    public static function noticeKey(int $userId, int $postId): string
    {
        return 'vedismm_notice_' . $userId . '_' . $postId;
    }

    /** @return array{shorten_links: bool, add_source: bool, vk_message_button?: bool} */
    public static function normalizeTracking(array $tracking): array
    {
        $shortenLinks = self::checked($tracking['shorten_links'] ?? false);

        return [
            ...(self::checked($tracking['vk_message_button'] ?? false) ? ['vk_message_button' => true] : []),
            'shorten_links' => $shortenLinks,
            'add_source' => $shortenLinks && self::checked($tracking['add_source'] ?? false),
        ];
    }

    private function isExplicitSubmission(int $postId, mixed $post): bool
    {
        if (!is_object($post) || !in_array((string) ($post->post_type ?? ''), ['post', 'page'], true)) {
            return false;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return false;
        }
        if ((function_exists('wp_is_post_autosave') && wp_is_post_autosave($postId))
            || (function_exists('wp_is_post_revision') && wp_is_post_revision($postId))) {
            return false;
        }
        if (($_POST['vedismm_submit_action'] ?? null) !== 'draft') {
            return false;
        }
        if (!function_exists('wp_verify_nonce')
            || wp_verify_nonce($_POST['vedismm_nonce'] ?? '', MetaBox::NONCE_ACTION . '_' . $postId) === false) {
            return false;
        }

        return function_exists('current_user_can') && current_user_can('edit_post', $postId);
    }

    private function createSubmissionService(): ?SubmissionService
    {
        if (!function_exists('get_option')) {
            return null;
        }

        $token = trim((string) get_option('vedismm_token', ''));
        if ($token === '') {
            return null;
        }

        $installationId = trim((string) get_option('vedismm_installation_id', ''));
        if ($installationId === '') {
            $installationId = substr(hash('sha256', (string) get_option('siteurl', 'wordpress')), 0, 24);
        }
        return new SubmissionService(SettingsPage::gateway($token), $installationId);
    }

    private static function checked(mixed $value): bool
    {
        return $value === true || $value === 1 || $value === '1';
    }

    private static function revision(mixed $post): int
    {
        $modified = is_object($post) ? trim((string) ($post->post_modified_gmt ?? '')) : '';
        $timestamp = $modified === '' ? false : strtotime($modified . ' UTC');

        return $timestamp === false ? 1 : max(1, $timestamp);
    }
}
