=== VediSMM ===
Contributors: vedismm
Tags: social media, publishing, scheduling, autoposting, vedismm
Requires at least: 7.0
Tested up to: 7.0.2
Requires PHP: 8.1
Stable tag: 1.7.0
License: MIT
License URI: https://opensource.org/license/mit/

Create a VediSMM draft from a post or page. Finish editing and schedule it in your VediSMM account.

== Description ==

Connect to https://vedismm.ru/api/v1 using an API token. The connection check retrieves a single result from the post list without storing its contents. Only clicking Create draft sends the title, text, permalink and link settings. Saving in WordPress does not send your content. Images are not uploaded. The plugin stores the token in a server-side WordPress option and does not display it again.

== Installation ==

1. Upload the ZIP and activate VediSMM.
2. Go to Settings > VediSMM and create a token at https://vedismm.ru/app/api with posts:read and posts:write.
3. Paste the token and select Verify and save.
4. Open a post or page and select Create draft in VediSMM. Open the resulting draft to choose your networks and publishing time.

== Changelog ==

= 1.7.0 =
Open RSS and Atom setup in VediSMM.

= 1.6.0 =
* Agency site token setup.

= 1.5.1 =
* Set VEDISMM_VK_ACCOUNT_ID on the server to use a token for one VK community. Use the connection ID from VediSMM.

= 1.5.0 =
* Connection settings, Russian translations, draft confirmation and a compact editor panel.

= 1.2.0 =
* Added Calendar and CSV links and actionable errors for account reconnects and API credentials.

= 1.1.0 =

Initial development release package.
