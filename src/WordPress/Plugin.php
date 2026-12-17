<?php

declare(strict_types=1);

namespace VediSMM\WordPress\WordPress;

final class Plugin
{
    public static function boot(): void
    {
        add_action('init', static function (): void {
            load_plugin_textdomain('vedismm', false, dirname(plugin_basename(VEDISMM_FILE)) . '/languages');
        });
        (new SettingsPage())->register();
        add_action('add_meta_boxes', [new MetaBox(), 'register']);
        (new PostSubmissionHandler())->register();
        add_action('admin_enqueue_scripts', static function (string $screen): void {
            $editor = in_array($screen, ['post.php', 'post-new.php'], true)
                && in_array(get_current_screen()?->post_type, ['post', 'page'], true);
            if (!$editor && $screen !== 'settings_page_vedismm') {
                return;
            }
            wp_enqueue_style('vedismm', plugins_url('assets/admin.css', VEDISMM_FILE), [], VEDISMM_VERSION);
            if ($editor) {
                wp_enqueue_script('vedismm', plugins_url('assets/editor.js', VEDISMM_FILE), [], VEDISMM_VERSION, true);
            }
        });
    }

    public static function logo(): string
    {
        return '<img class="vedismm-logo" width="20" height="20" alt="" src="' .
            esc_url(plugins_url('assets/vedi.png', VEDISMM_FILE)) . '">';
    }
}
