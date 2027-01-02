# VediSMM for WordPress 1.7.0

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

## Audience

Choose “View audience report” in the VediSMM panel and sign in to your [workspace](https://vedismm.ru/app/audience). Review followers or members by network and account, 1/7/30-day changes, history and Excel export. Opening the link requires no token changes.

For server integrations, use `getAudienceReport` with `days` (7, 30 or 90), optional `accountId` and `page` (starting at 1). `GET /api/v1/analytics/audience-report` requires `analytics:read`. Keep the token on the server and restrict report access to the workspace owner. Request the next page when `has_more` is true. `null` means a measurement is unavailable.

<!-- vedismm:begin -->
## Agency client sites

Ask the owner to enable ChatGPT and API under agency access. In the agency client list choose Site token. Use it as the server-side Bearer token for this site only. Isolate configuration per client. Check destinations and start with a draft. Reset stored destination, project and post IDs when switching clients. Stop queued retries after revocation and obtain a new token after renewed consent. Never send credentials to chat or browser code.

## Drafts for one VK community

Create a community-scoped VediSMM token in [API settings](https://vedismm.ru/app/api). Set `VEDISMM_VK_ACCOUNT_ID` on the CMS server to the VediSMM connection ID shown there, for example `42`. Restart the CMS process. Keep the VK community key in VediSMM. Use only the VediSMM token in this plugin.

Create a draft and check its destination in VediSMM. This setting fills an empty selection for drafts only. A conflicting account, an account group or an invalid ID stops the request. Change both the ID and the token when switching communities. For multiple networks, remove the setting and use a suitable workspace token. A community token cannot read analytics.

All integration sessions and tokens in a workspace share 120 requests per minute and 3000 per hour. On HTTP 429, wait for `Retry-After`. [Access rules and examples](https://vedismm.ru/docs/api#vk-community-token)

For Threads, check the individual destination in VediSMM. If sign-in has expired, reconnect through OAuth. Verify uncertain delivery in the profile before retrying.

## RSS and Atom

Open RSS setup in the plugin and sign in as the workspace owner. Verify the public HTTPS feed URL, destinations and examples. Start in draft mode. Disable automatic plugin submissions for the same content to prevent duplicates. Manage feeds at https://vedismm.ru/app/rss.
<!-- vedismm:end -->
