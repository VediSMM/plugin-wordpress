# VediSMM for WordPress 1.4.1

Create a VediSMM draft from a WordPress post or page. Requires WordPress 7.0+, PHP 8.1+ and a VediSMM account.

1. Upload the release ZIP under Plugins, install it and activate VediSMM.
2. As a site administrator open Settings → VediSMM. [Create an API token](https://vedismm.ru/app/api) with `posts:read` and `posts:write`.
3. Paste the token and select **Verify and save**. Verification reads one item from the posts list without retaining the result. The token stays in a server-side option. Leave the field empty to verify again. A failed replacement preserves the old token.
4. Open a post or page. In the VediSMM panel choose **Create draft in VediSMM** then **Open draft**. Select networks, attach images and schedule in VediSMM.

The plugin sends the current title, text, permalink and link options to https://vedismm.ru/api/v1 only on explicit request. Save changed permalinks first. Images are not uploaded. Disconnect removes the local token. To revoke access, delete that token in VediSMM too.

## Tracking and retries

Shortening creates one short link per network. Source tracking requires shortening and adds the network to utm_source, or to utm_term if utm_source is already set. Both options are off by default.

Retries of identical content and revision reuse the same idempotency key. If the service did not confirm a draft, check your workspace before retrying. Ask an administrator to check the token permissions if access was denied.

## VK “Message community” button

Opt in when creating a draft. Choose a VK ID community with messages enabled and add 1–10 photos to the draft in VediSMM. The button opens the chat of the publishing community. The top-level `vk_message_button` flag is off by default and independent of link tracking. Check the VK preview before publishing.
