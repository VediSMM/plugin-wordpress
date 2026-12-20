<?php

declare(strict_types=1);

namespace VediSMM\WordPress\WordPress;

final class MetaBox
{
    public const NONCE_ACTION = 'vedismm_submit_post';

    public function register(): void
    {
        $title = '<span>' . Plugin::logo() . esc_html__('VediSMM', 'vedismm') . '</span>';
        add_meta_box('vedismm', $title, [$this, 'render'], ['post', 'page'], 'side');
    }

    public function render(mixed $post = null): void
    {
        $id = (int) ($post->ID ?? 0);
        $token = (string) get_option('vedismm_token', '');
        $admin = current_user_can('manage_options');
        if ($token === '') { ?>
            <div class="vedismm-panel">
                <?php if ($admin): ?>
                    <p><?= esc_html__('To create drafts from WordPress posts, enter an API token in VediSMM settings.', 'vedismm') ?></p>
                    <a class="button button-primary" href="<?= esc_url(SettingsPage::url()) ?>"><?= esc_html__('Open settings', 'vedismm') ?></a>
                    <a href="<?= esc_url(SettingsPage::TOKENS) ?>" target="_blank" rel="noopener noreferrer"><?= esc_html__('Where can I get a token?', 'vedismm') ?></a>
                <?php else: ?>
                    <p><?= esc_html__('Ask a site administrator to connect VediSMM.', 'vedismm') ?></p>
                <?php endif; ?>
            </div>
            <?php return;
        }
        $saved = get_post_meta($id, '_vedismm_tracking', true);
        $tracking = PostSubmissionHandler::normalizeTracking(is_array($saved) ? $saved : []);
        $verified = SettingsPage::verified($token);
        $key = PostSubmissionHandler::noticeKey(get_current_user_id(), $id);
        $notice = get_transient($key);
        if ($notice !== false) {
            delete_transient($key);
        }
        ?>
        <div class="vedismm-panel" data-vedismm-post="<?= $id ?>"
             data-busy="<?= esc_attr__('Creating draft…', 'vedismm') ?>"
             data-failed="<?= esc_attr(SettingsPage::problem(0)) ?>">
            <?php wp_nonce_field(self::NONCE_ACTION . '_' . $id, 'vedismm_nonce', false); ?>
            <?php if ($verified): ?>
                <p class="vedismm-ok"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?= esc_html__('VediSMM connected', 'vedismm') ?></p>
            <?php else: ?>
                <p><?= esc_html__('Token saved. Verify the connection.', 'vedismm') ?>
                    <?php if ($admin): ?><a href="<?= esc_url(SettingsPage::url()) ?>"><?= esc_html__('Settings', 'vedismm') ?></a><?php endif; ?></p>
            <?php endif; ?>
            <p><a href="https://vedismm.ru/app/audience" target="_blank" rel="noopener noreferrer"><?= esc_html__('View audience report', 'vedismm') ?></a></p>
            <p><?= esc_html__('The draft includes the title, text and post link. Choose networks and publishing time in VediSMM.', 'vedismm') ?></p>
            <label><input type="checkbox" name="vedismm_tracking[vk_message_button]" value="1"
                aria-describedby="vedismm-vk-help" <?= checked($tracking['vk_message_button'] ?? false, true, false) ?>>
                <?= esc_html__('VK “Message community” button', 'vedismm') ?></label>
            <p class="description" id="vedismm-vk-help"><?= esc_html__('Choose a VK ID community with messages enabled and add 1–10 photos to the draft in VediSMM.', 'vedismm') ?></p>
            <details <?= $tracking['shorten_links'] ? 'open' : '' ?>>
                <summary><?= esc_html__('Links and UTM tags', 'vedismm') ?></summary>
                <label><input type="checkbox" name="vedismm_tracking[shorten_links]" id="vedismm-shorten-links" value="1"
                    aria-describedby="vedismm-shorten-links-help" <?= checked($tracking['shorten_links'], true, false) ?>>
                    <?= esc_html__('Shorten links', 'vedismm') ?></label>
                <p class="description" id="vedismm-shorten-links-help"><?= esc_html__('Create a separate short link for each network.', 'vedismm') ?></p>
                <label><input type="checkbox" name="vedismm_tracking[add_source]" id="vedismm-add-source" value="1"
                    aria-describedby="vedismm-add-source-help" <?= checked($tracking['add_source'], true, false) ?>
                    <?= $tracking['shorten_links'] ? 'aria-disabled="false"' : 'aria-disabled="true" disabled' ?>>
                    <?= esc_html__('Add network source', 'vedismm') ?></label>
                <p class="description" id="vedismm-add-source-help"><?= esc_html__('Requires shortening. Add the network to utm_source or, if already set, to utm_term.', 'vedismm') ?></p>
            </details>
            <button type="button" class="button button-primary" name="vedismm_submit_action" value="draft"><?= esc_html__('Create draft in VediSMM', 'vedismm') ?></button>
            <div class="vedismm-result" role="status" aria-live="polite"><?php if (is_string($notice)) echo esc_html($notice); ?></div>
            <a class="vedismm-draft" hidden target="_blank" rel="noopener noreferrer"><?= esc_html__('Open draft', 'vedismm') ?></a>
            <noscript><?= esc_html__('Enable JavaScript to create a draft.', 'vedismm') ?></noscript>
            <div class="vedismm-links">
                <a href="https://vedismm.ru/app/accounts" target="_blank" rel="noopener noreferrer"><?= esc_html__('Accounts', 'vedismm') ?></a>
                <a href="https://vedismm.ru/app/calendar" target="_blank" rel="noopener noreferrer"><?= esc_html__('Calendar', 'vedismm') ?></a>
                <a href="https://vedismm.ru/app/calendar/import" target="_blank" rel="noopener noreferrer"><?= esc_html__('Import CSV', 'vedismm') ?></a>
            </div>
        </div>
        <?php
    }
}
