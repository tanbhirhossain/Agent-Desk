# No-cost deployment design — Gate 0 draft

**Status:** proposed only; not applied to the host. This document deliberately leaves host-specific addresses, local paths, account names, and credentials out of the repository.

## Cost and safety constraints

- The deployment must use free DNS and certificate issuance; no paid plan, domain, proxy, or hosting service is approved.
- DuckDNS is the selected DNS route. Its account, hostname, and update token are not yet configured.
- The existing AMZ ERP site, IIS configuration, public bindings, ports, and services are out of scope for unreviewed changes. No standalone listener may take over the ERP's HTTP port.
- Docker/Compose remains an optional non-Windows development template, not the Windows host runtime.
- The temporary Quick Tunnel is suitable only for short-lived preview. It is not a production hostname, access-control layer, or uptime commitment.

## Proposed ingress (conditional on review and a maintenance window)

1. Create a DuckDNS hostname and point its A record to the current public address. Keep the DuckDNS token in an OS-protected credential store available only to the DNS updater identity; never place it in Git, application logs, or a public URL.
2. Use ACME DNS-01 validation through DuckDNS for a free Let's Encrypt certificate. Automate renewal and test renewal/deployment before relying on the certificate. DNS-01 avoids opening or taking over the ERP's HTTP-01 listener.
3. Keep IIS as the existing edge. If approved after review, add a separate host-name/SNI route for Agent Desk and proxy only that host to the application. Preserve the ERP site's current configuration and provide a tested rollback. If IIS cannot serve both hosts without changing the ERP site, stop and redesign rather than changing the ERP binding.
4. Run Laravel through an approved production-capable Windows/IIS PHP FastCGI configuration. Do not expose Laravel's development server. Keep PostgreSQL, object storage, Reverb, and workers private; expose only HTTPS and the explicitly routed WebSocket path.
5. Configure trusted forwarded headers only for the local IIS proxy. Set canonical HTTPS handling, secure cookies, and an explicit Reverb allowed-origin list. Do not trust arbitrary forwarded headers or wildcard WebSocket origins.
6. Keep the application behind an explicit access policy until authentication and tenant authorization are ready for external users. A public landing page or a successful health check is not an access-control design.

## Rollout and rollback

- Before changing host configuration, export/backup the relevant IIS configuration and record a rollback command/owner.
- Apply the new hostname route and certificate during an approved maintenance window. Do not reboot or modify the ERP as part of the application deploy.
- Verify the HTTPS page, health/readiness endpoints, login/access policy, and WSS connection from an external client. Confirm that the ERP's existing hostname and routes still behave normally.
- If any check fails, remove only the new Agent Desk route and restore the saved configuration; leave the ERP site untouched.

## Gate 0 items still required

- DuckDNS hostname and secure token provisioning, with no token pasted into chat or committed.
- Review/approval of the separate IIS host/SNI and reverse-proxy change, plus an approved maintenance window.
- A tested object-storage backup/restore target in a separate failure domain; same-host copies alone are not production backups.
- Cold-start validation and manual keyboard, screen-reader, and contrast review.

No production deployment is claimed by this draft. Phase 1 remains blocked until the Gate 0 evidence is complete.
