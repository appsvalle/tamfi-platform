# Architecture and boundaries

The WordPress theme renders public pages. MemberOS defines institution records, capabilities, taxonomies, applications, review and optional resource/event modules. The separate Member Care must-use module suppresses legacy personal contact output and provides previewed bulk changes with transactional rollback and conditional undo.

Bulk editing accepts only status, headquarters region, public-listing visibility and hiding the legacy contact block. It cannot edit balances, account links, private contacts, source identifiers or article dates. Private before/after history lives in WordPress options and audit entries, never in Git.

The Android app shares the configured website's server permissions. It validates HTTPS origin boundaries for in-app navigation and downloads, cancels certificate errors, disables file access and uses the platform file picker/document saver. A separate demo application ID prevents collision with the customer app. Build credentials and signing are intentionally absent.

This public edition removes customer media, personal contact defaults and internal references. Its demo settings/data are not live-site facts. Publication and testing do not connect to the live database or deployment server.
