# Production deployment

Public site: https://mlt-maschinen.de/ · CMS: /admin · read-only previous site: /previous/.

The repository contains source code and initial public catalogue media. It never contains production SQLite data, enquiry records, users/password hashes, environment configuration, sessions, backups or SSH private keys.

## Deployments

Push a commit to `main`. GitHub Actions validates PHP syntax, security/logic, isolated HTTP workflows and notification behaviour. Only after these pass does the production job send a deterministic release to the hosting account over SSH. Pull requests run validation only and receive no deployment secret.

Required GitHub repository secret: `MLT_SSH_PRIVATE_KEY`. It must be the dedicated deployment key, never the developer's personal key. The server authorizes this key only for `deploy SHA256...` through a fixed PHP receiver, with forwarding and PTY disabled. The workflow pins the ALL-INKL ED25519 host key and the official checkout action's full commit SHA. SSH certificate validation is never disabled.

Server layout (under the site's directory): `releases/<commit>/`, `current` (atomic symlink), `shared/config.php`, `shared/storage/`, `shared/previous/`, `shared/backups/`. KAS document root is `/mlt-maschinen.de/current/public/`, PHP 8.3. Only `public/` is web-accessible. Repeated deployments preserve all CMS changes, media and incoming enquiries. They do not reinstall or replace the database.

The receiver takes a consistent SQLite snapshot before an additive migration, validates the application and atomically activates the new code. Later deployments verify the public `/healthz` response against the expected commit; failure restores the prior code symlink. The snapshot is retained privately. Automatic schema rollback is deliberately not attempted; migrations must remain additive and compatible with the previous release. Deployment concurrency is serialized both by Actions and by a server lock.

No automatic deletion of past releases/backups is performed. Review disk usage and add a retention policy once operation is established. The first release is staged while the domain still points to Joomla; changing the KAS document root is a separate first-launch step.

## Mail and data

The workflow normalizes Windows line endings and verifies the key matches the dedicated deployment identity before connecting. A repeat run for the already active, healthy commit succeeds without overwriting runtime data.

The local mail transport on this ALL-INKL account was verified from the HTTPS application. The SSH jail does not provide the same mail execution environment; use the owner's Security page to run the mail check. Do not treat a CLI mail failure as proof that web notifications fail. The recipient still needs to confirm inbox delivery.

Website contact: info@mlt-lifestyle.com. Production notifications use the host's local mail transport with this sender and recipient; the visitor address is a validated Reply-To. Every enquiry is saved in SQLite first. Mail failure is shown in the CMS and never removes the enquiry. `php cli.php mail:retry` retries failed notifications (maximum five attempts). A successful local mail submission means the hosting mail server accepted the message, not proof it reached an external inbox. Real delivery must be checked separately.

The previous website is a static archive of its public pages/assets. Forms and PHP execution are disabled, robots indexing is disallowed. Its original Joomla files and SQL dump remain in a private server backup for restoration. The archive is separate from application code, so future commits cannot overwrite it.

## First launch checks

Verify root and www redirects, HTTPS, health commit, every public route, catalogue media/video, CMS sign-in, contact processing, mail transport and denied access to environment/database/backup paths. Confirm legal/company content with the owner. Change production access credentials after handoff and keep them outside Git. Configure off-server backups and periodic monitoring.
