# VediSMM for WordPress 1.5.1

Create a VediSMM draft from a WordPress post or page. Requires WordPress 7.0+, PHP 8.1+ and a VediSMM account.

1. Upload the release ZIP under Plugins, install it and activate VediSMM.
2. As a site administrator open Settings → VediSMM. [Create an API token](https://vedismm.ru/app/api) with `posts:read` and `posts:write`.
3. Paste the token and select **Verify and save**. Verification reads one item from the posts list without retaining the result. The token stays in a server-side option. Leave the field empty to verify again. A failed replacement preserves the old token.
4. Open a post or page. In the VediSMM panel choose **Create draft in VediSMM** then **Open draft**. Select networks, attach images and schedule in VediSMM.

The plugin sends the current title, text, permalink and link options to https://vedismm.ru/api/v1 only on explicit request. Save changed permalinks first. Images are not uploaded. Disconnect removes the local token. To revoke access, delete that token in VediSMM too.

[Guide](docs/en/guide.md) · [По-русски](README.ru.md)

## Development

Run `composer test`, `php tests/ApiProblemTest.php`, `composer phpstan` and `bash tests/smoke.sh`. After editing translations rebuild the bundled catalog with `msgfmt -o languages/vedismm-ru_RU.mo languages/vedismm-ru_RU.po`.

## VK “Message community” button

Opt in when creating a draft. Choose a VK ID community with messages enabled and add 1–10 photos to the draft in VediSMM. The button opens the chat of the publishing community. The top-level `vk_message_button` flag is off by default and independent of link tracking. Check the VK preview before publishing.

## Request limits

Authenticated requests send `plugin-wordpress` in `X-VediSMM-Client`. API, MCP, SDK and plugin requests share a per-user quota. On HTTP 429, wait for the number of seconds in `Retry-After`. Check usage in the [dashboard](https://vedismm.ru/app/api).

## Audience

Choose “View audience report” in the VediSMM panel and sign in to your [workspace](https://vedismm.ru/app/audience). Review followers or members by network and account, 1/7/30-day changes, history and Excel export. Opening the link requires no token changes.

For server integrations, use `getAudienceReport` with `days` (7, 30 or 90), optional `accountId` and `page` (starting at 1). `GET /api/v1/analytics/audience-report` requires `analytics:read`. Keep the token on the server and restrict report access to the workspace owner. Request the next page when `has_more` is true. `null` means a measurement is unavailable.
