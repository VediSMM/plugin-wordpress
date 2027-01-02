# Changelog

## 1.7.0

Open RSS and Atom setup in the owner workspace and check for duplicate submissions.

## [1.6.0] - 2026-12-28

- Document client-bound agency credentials for server publishing.

## [1.5.1] - 2026-12-23

- Support draft creation with a VediSMM token scoped to one VK community. Reject conflicting selections before sending a request.

## [1.5.0] - 2026-12-20

- Open the VediSMM audience report and optionally read workspace audience data on the server with analytics:read.

## 1.4.1 - 2026-12-19

- The plugin identifies the CMS in authenticated requests and reports HTTP 429.

## 1.4.0 - 2026-12-17

- Add an optional VK community message button to new drafts.

## 1.3.0

- Verified administrator settings, bundled Russian catalog, native editor panel, draft link and explicit AJAX creation.

## [1.2.0] - 2026-12-03

- Link to the VediSMM calendar, CSV import and connected accounts in the CMS documentation.
- Explain inactive social connections, API token problems, and transient provider failures without exposing raw upstream error bodies.

## 1.1.0 - 2026-08-15

- Add accessible, dependent per-submission tracking controls and nested
  `options.tracking` request mapping with strict checkbox normalization.
- Wire the explicit submit button through the native nonce/capability-protected
  `save_post` path and persist its checkbox state.
- Document per-network attribution and exact `utm_source`/`utm_term`
  precedence in English and Russian.
- Initialize the independent WordPress plugin repository boundary.
- Add distribution, contribution, and security documents.
