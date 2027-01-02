<?php

declare(strict_types=1);

namespace VediSMM\WordPress\WordPress;

use Throwable;
use VediSMM\WordPress\Api\VediSMMGateway;

final class SettingsPage
{
    public const TOKENS = 'https://vedismm.ru/app/api';

    public function register(): void
    {
        add_action('admin_menu', function (): void {
            $name = __('VediSMM', 'vedismm');
            add_options_page($name, $name, 'manage_options', 'vedismm', [$this, 'render']);
        });
        add_action('admin_post_vedismm_connect', [$this, 'save']);
        add_filter('plugin_action_links_' . plugin_basename(VEDISMM_FILE), static function (array $links): array {
            if (current_user_can('manage_options')) {
                array_unshift($links, '<a href="' . esc_url(self::url()) . '">' . esc_html__('Settings', 'vedismm') . '</a>');
            }
            return $links;
        });
    }

    public static function url(): string
    {
        return admin_url('options-general.php?page=vedismm');
    }

    public static function gateway(string $token): VediSMMGateway
    {
        $base = trim((string) getenv('VEDISMM_API_BASE_URL'));
        return new VediSMMGateway($token, new WordPressTransport(), $base ?: 'https://vedismm.ru/api/v1');
    }

    public static function sanitizeToken(string $submitted, ?string $existing, bool $remove = false): ?string
    {
        return $remove ? null : (trim($submitted) === '' ? $existing : trim($submitted));
    }

    public static function renderTokenValue(?string $savedToken): string
    {
        return '';
    }

    public static function verified(string $token): bool
    {
        return $token !== '' && hash_equals((string) get_option('vedismm_verified', ''), hash('sha256', $token));
    }

    public static function problem(int $status): string
    {
        return match ($status) {
            401 => __('Token rejected. Create a new API token and reconnect.', 'vedismm'),
            403 => __('Check that this token allows reading and creating posts.', 'vedismm'),
            422 => __('Check the text and link in your post and try again.', 'vedismm'),
            409 => __('This post has changed. Save it in WordPress and try again.', 'vedismm'),
            429 => __('Too many requests. Please try again later.', 'vedismm'),
            default => __('No confirmation from VediSMM. Check the connection and try again.', 'vedismm'),
        };
    }

    public function save(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Administrator access required.', 'vedismm'), '', ['response' => 403]);
        }
        check_admin_referer('vedismm_connect');
        $existing = (string) get_option('vedismm_token', '');
        $submitted = is_string($_POST['token'] ?? null) ? wp_unslash($_POST['token']) : '';
        $token = self::sanitizeToken($submitted, $existing, ($_POST['operation'] ?? '') === 'disconnect');
        $code = 'missing';
        if ($token === null) {
            delete_option('vedismm_token');
            delete_option('vedismm_verified');
            $code = 'disconnected';
        } elseif ($token !== '' && preg_match('/^[!-~]{1,1024}$/D', $token)) {
            try {
                self::gateway($token)->verify();
                update_option('vedismm_token', $token, false);
                if (get_option('vedismm_token') === $token) {
                    update_option('vedismm_verified', hash('sha256', $token), false);
                    $code = 'connected';
                } else {
                    $code = 'store_failed';
                }
            } catch (Throwable $error) {
                if ($token === $existing) {
                    delete_option('vedismm_verified');
                }
                $code = (string) $error->getCode();
            }
        }
        set_transient('vedismm_feedback_' . get_current_user_id(), $code, 90);
        wp_safe_redirect(self::url());
        exit;
    }

    private static function rssLink(): string
    {
        $url = 'https://vedismm.ru/app/rss?edit=1';
        $feed = get_feed_link('rss2');
        // Only offer a canonical, public site feed. Never pass a filtered or signed URL.
        if (is_string($feed) && get_option('blog_public') === '1'
            && $feed === home_url('/feed/')
            && preg_match('~^https://(?:[a-z0-9-]+\.)+[a-z]{2,63}/feed/$~iD', $feed)
            && filter_var($feed, FILTER_VALIDATE_URL)) {
            $url .= '&feed=' . rawurlencode($feed);
        }
        return $url;
    }

    public function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $saved = (string) get_option('vedismm_token', '');
        $key = 'vedismm_feedback_' . get_current_user_id();
        $code = get_transient($key);
        delete_transient($key);
        $verified = self::verified($saved);
        ?>
        <div class="wrap vedismm-settings">
            <h1><?= Plugin::logo() ?><?= esc_html__('VediSMM', 'vedismm') ?></h1>
            <?php if ($code !== false):
                $notice = match ($code) {
                    'connected' => __('Token verified and saved.', 'vedismm'),
                    'disconnected' => __('Disconnected. The token was removed from WordPress.', 'vedismm'),
                    'missing' => __('Enter a valid API token.', 'vedismm'),
                    'store_failed' => __('WordPress could not save your token.', 'vedismm'),
                    default => self::problem((int) $code),
                }; ?>
                <div role="status" class="notice <?= in_array($code, ['connected', 'disconnected'], true) ? 'notice-success' : 'notice-error' ?>">
                    <p><?= esc_html($notice) ?></p>
                </div>
            <?php endif; ?>
            <h2><?= esc_html__('Connection', 'vedismm') ?></h2>
            <p><?= esc_html($verified ? __('VediSMM connected', 'vedismm') : ($saved !== '' ? __('Token saved. Verify the connection.', 'vedismm') : __('VediSMM is not connected.', 'vedismm'))) ?></p>
            <p><?= esc_html__('Create a token in your VediSMM workspace with posts:read and posts:write permissions. Only the connection check reads the posts list. No posts will be created during setup.', 'vedismm') ?></p>
            <p><a href="<?= esc_url(self::TOKENS) ?>" target="_blank" rel="noopener noreferrer"><?= esc_html__('Get an API token', 'vedismm') ?></a></p>
            <form method="post" action="<?= esc_url(admin_url('admin-post.php')) ?>">
                <?php wp_nonce_field('vedismm_connect'); ?>
                <input type="hidden" name="action" value="vedismm_connect">
                <p><label for="vedismm-token"><strong><?= esc_html__('API token', 'vedismm') ?></strong></label></p>
                <input type="password" class="regular-text" id="vedismm-token" name="token" autocomplete="new-password"
                       maxlength="1024" aria-describedby="vedismm-token-help" value="<?= esc_attr(self::renderTokenValue($saved)) ?>" <?= $saved === '' ? 'required' : '' ?>>
                <p id="vedismm-token-help" class="description"><?= esc_html($saved !== ''
                    ? __('Leave blank to verify your saved token. A new token replaces it only after verification.', 'vedismm')
                    : __('Copy the token when you create it. It will not be shown again.', 'vedismm')) ?></p>
                <p class="submit"><button type="submit" class="button button-primary" name="operation" value="connect"><?= esc_html__('Verify and save', 'vedismm') ?></button>
                <?php if ($saved !== ''): ?>
                    <button class="button" type="submit" name="operation" value="disconnect" formnovalidate><?= esc_html__('Disconnect', 'vedismm') ?></button>
                <?php endif; ?></p>
            </form>
            <p><a href="<?= esc_url(self::rssLink()) ?>" target="_blank" rel="noopener noreferrer"><?= esc_html__('Connect an RSS feed', 'vedismm') ?></a></p>
            <p><?= esc_html__('Use your public WordPress posts feed, usually /feed/. To avoid duplicates, do not send the same posts through the plugin.', 'vedismm') ?></p>
            <h2><?= esc_html__('Create a draft', 'vedismm') ?></h2>
            <p><?= esc_html__('Open a post or page and choose Create draft in VediSMM in the editor panel. Saving in WordPress never sends anything to social networks.', 'vedismm') ?></p>
        </div>
        <?php
    }
}
