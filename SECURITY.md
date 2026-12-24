# Security and privacy

Please do not put credentials, real member records, database dumps or private URLs in issues or pull requests. Report sensitive concerns privately through the contact channel at https://appsvalle.com rather than a public issue.

This is a sanitised reference implementation, not a production backup or a security certification. WordPress roles control management access. Personal leader fields remain in private member metadata; public views suppress those fields. Source code cannot remove personal details from newly uploaded PDFs: review every public document separately.

Use local disposable data for tests. Do not enable outbound mail, payments or imports against a production database for a demonstration. Payment integrations require a separate deployment/security review and private credentials; no live payment setup is bundled.

No Actions workflows, Codespaces configuration or deployment automation are enabled in this initial source release. Publication does not deploy anything to the live site.
