# SYSdc deployment preparation

Status (2026-10-13): PR #1 merged into main. Owner explicitly approved production activation and future automatic main deployments. GitHub environment mode is production and the server approval marker is present. Production activation succeeded in Actions run 38369441080. Static asset permissions were corrected, and run 38369791015 passed both deployment and live HTTP/footer checks.

## Verified hosting

- SYSdc order: EXAMPLE; account: example-deploy-user; IP: 192.0.2.10.
- Panel root: /www/dnorqobulov.uz.
- Absolute project/document root: /var/www/example-deploy-user/data/www/dnorqobulov.uz.
- Web handler: PHP LSAPI 8.4.25 (alt).
- Default CLI PHP is 7.2.24. Use /opt/alt/php84/usr/bin/php (verified 8.4.25).
- Panel Shell client works. git, rsync, sqlite3 and tar are installed.
- External SSH port 22 and the RSA host-key fingerprint were verified from GitHub Actions; authenticated SSH and package transfer were verified; SFTP sessions were rejected. A dedicated deployment key is installed.
- Existing application has bootstrap, src, database, data, storage, public and public/uploads.
- Existing site: about 4.5 MB. Live SQLite: 2,994,176 bytes at inspection.
- Production rewrites and .htaccess remain untouched.

## Backup already created

/var/www/example-deploy-user/data/deploy-backups/20261012T210525Z

Contains site-files.tar.gz, an online SQLite .backup database.sqlite, and SHA256SUMS.
Archive listing succeeded; SQLite PRAGMA integrity_check returned ok.
The archive excludes the actively changing SQLite database and journal companions; restore the separately consistent database snapshot.
Uploaded files can change while the filesystem archive is being made; this is not a transactional snapshot of concurrent uploads.

## Isolated server copy already created

/var/www/example-deploy-user/data/deploy-tests/preview-20261012

Restored from the backup, with its own database copy. No symlink to the production DB.
GitHub code from 14a18aa5a77084ad790cf8fa459f8e5a50c43b20 was uploaded automatically through the file input's associated label and applied to this independent copy. No owner file upload was needed.
73 PHP files passed lint. Boot, SQLite integrity and loopback HTTP checks passed.

## Package policy

Only tracked application code in src/, bootstrap/, public/css/, public/js/, public/assets/, and public/index.php is eligible.
Only listed code/static extensions are included. Dotfiles, config directories, config.php, settings.php, secrets.php, *.config.*, symlinks and all other roots are omitted.
Database files, database metadata/seed files, data/, public/data/, storage/, uploads, logs, secrets, .env, all .htaccess and unknown server-only files remain on the server.
The repository policy to keep demo/runtime files tracked is preserved; no .gitignore or untracking changes were made.
The code package uses an explicit deployment allowlist independent of Git tracking.
Review any future generated asset path or configuration added inside a code directory before approving a release.

## Workflow activation

Environment: sysdc
Secrets:
- SYSDC_SSH_PRIVATE_KEY: dedicated deployment key, never shared in chat or committed.
- SYSDC_KNOWN_HOSTS: verified SSH host key entry; do not accept an unverified ssh-keyscan result.

Variables:
- SYSDC_HOST: 192.0.2.10
- SYSDC_USER: example-deploy-user
- SYSDC_SSH_PORT: 22 (verified from GitHub Actions).
- SYSDC_DEPLOY_MODE: production (owner approved on 2026-10-13). Set stage to pause live code updates.

Each main push prepares a package and, after credentials are configured, creates a backup and an isolated release copy.
PHP lint, application boot/migrations and SQLite integrity run only on the isolated copy in stage mode.
No rsync --delete is used. Runtime/configuration is never sent.
The workflow is merged into main. Authenticated Actions stage deployment passed in run 38364777300 and merged main commit 2b1db7f70080a5fa0b9d07f7faf45d62e43d1e14 passed in run 38365652572. Both environment secrets are configured.

## Production activation procedure

1. Verify external SSH/SFTP and host-key fingerprint.
2. Configure a dedicated, narrowly scoped deploy identity and GitHub environment secrets through secure UI.
3. Execute staging using the exact reviewed main commit and inspect boot/migration output.
4. Verify isolated boot and SQLite integrity before code upload; the workflow also checks live public/admin pages and footer JavaScript after production deployment.
5. Review code-generated changes to schema/content/admin authentication: Database::boot() runs migrations on requests.
6. Obtain explicit owner approval for production activation.
7. Only after that approval, configure SYSDC_DEPLOY_MODE=production and create the server marker:
   /var/www/example-deploy-user/data/deploy-control/production-approved

Production mode performs the same isolated checks and a fresh backup, then copies code with delayed rsync updates.
It does not provide a fully atomic directory switch or automatically roll back a failed live HTTP check.
For code rollback, build the same allowed paths from site-files.tar.gz and restore code only.
Do not roll back the SQLite snapshot automatically: that would discard new user data.
For database recovery, stop writes and obtain owner approval for the specific restoration.

## Verified continuation results (2026-10-13)

- Upload is solved: use the file input's associated label, not its decorative button. The 91-file application archive and reviewed deploy script reached /deploy-tests automatically.
- Application code commit: 14a18aa5a77084ad790cf8fa459f8e5a50c43b20; archive SHA256: 4b1bd60776af0f0aa4a3ed57a8170eeadaca8c4654236bafd1fab0b869131605.
- 73 PHP files passed syntax checking; application file-based boot passed; SQLite integrity returned ok.
- PHP -r is blocked by hosting DISEVAL. remote-deploy.sh now boots through a regular PHP file and isolates test session storage. Existing oci8/pdo_oci startup warnings were observed; they did not prevent PHP lint or SQLite boot.
- Loopback-only HTTP tests on the preview returned 200 for /, /blog, /blog/erkinlik, /coding, /galereya, /admin/login, /css/main.css, /js/main.js and /assets/favicon.svg. An unknown route returned 404. The temporary HTTP server was stopped afterward.
- The actual reviewed remote-deploy.sh ran in stage mode for 24380cc5c134419df629714f1dd0100440bbdffb, created a fresh consistent backup and release, and printed STAGE_BOOT_OK and STAGE_OK. Its final log was inspected on 2026-10-13.
- Release: /var/www/example-deploy-user/data/deploy-tests/24380cc5c134419df629714f1dd0100440bbdffb.
- Log: /var/www/example-deploy-user/data/deploy-tests/automated-stage.log.
- GitHub Actions run 38310906295 passed package checks and an external SSH port-22 probe matching the panel-observed RSA fingerprint SHA256:EXAMPLE_FINGERPRINT. Its deploy job was skipped for the PR event.
- GitHub environment sysdc was created. Variables SYSDC_HOST=192.0.2.10, SYSDC_USER=example-deploy-user, SYSDC_SSH_PORT=22 and SYSDC_DEPLOY_MODE=stage were saved.
- Owner approved new access. Dedicated Ed25519 public key was installed with no-agent-forwarding,no-port-forwarding,no-X11-forwarding,no-pty restrictions. SYSDC_SSH_PRIVATE_KEY and SYSDC_KNOWN_HOSTS were saved in the sysdc environment.
- Authenticated SSH and file transfer from Actions passed. SFTP sessions were rejected and repeated connections were closed, so the final transport streams the package and reviewed script through one pinned SSH connection. The local execution environment cannot reach external SSH; Actions can.
- At that initial stage the production marker was absent. The subsequent activation status is recorded at the top of this document.

## Successful authenticated Actions stage deploy

Run: https://github.com/Gtlider/dnorqobulov.uz/actions/runs/38364777300
Reviewed commit: 454d22150e40dc2445d1c449978651a945d71af6.
Both package-check and deploy jobs succeeded. Upload and validate isolated release succeeded.
The subsequent quoting commit was a no-op (identical workflow blob); the final workflow restores main-only push triggering after review-branch validation.

The workflow uploads a bundle through a single StrictHostKeyChecking=yes SSH connection, creates a fresh consistent backup and isolated release, then boots the copied database. No SFTP dependency remains.
Secrets are stored in GitHub, never in commits or chat. Deployment key fingerprint: SHA256:EXAMPLE_FINGERPRINT.

PR #1 is merged. Owner explicitly revoked the earlier production restriction and approved automatic live deployment. Environment mode is production and production-approved is present. Production boot can run database migrations, including content/authentication changes noted above; code-only upload protection does not prevent application migrations.

## Footer verification

Public and admin layouts include src/Views/layouts/footer-clock.php and public/js/footer-clock.js. The footer shows the current date/time in Asia/Tashkent (GMT+5) and the visitor browser timezone, refreshed every second. These clocks use the visitor device clock. Verify both values and ticking seconds on the live homepage, a blog page and admin login after the activation run.

Each push to main triggers package checks, a consistent database backup, an isolated application boot and SQLite integrity check, then code-only upload to the existing site. Pull requests only run package checks. Non-main manual runs are forced to stage. Runtime data is never shipped from Git; application migrations can still change the live database when the app boots.

## Production verification completed (2026-10-13)

- Run https://github.com/Gtlider/dnorqobulov.uz/actions/runs/38369791015 succeeded, including Verify live pages and footer asset.
- New static files initially inherited 0600 under the private backup umask. Deploy rsync now explicitly applies D755,F644 to packaged code only; runtime data and backup permissions are unchanged.
- Live /, /blog, /coding, /galereya and /admin/login passed HTTP and footer markup checks; /js/footer-clock.js was accessible.
- Browser verified ticking clocks on /, existing article /blog/erkinlik and /admin/login. Example: GMT+5 13:31 and visitor Europe/Moscow 11:31 on 2026-10-13.
- Automatic main deployment is active. No manual archive upload is required. Any failed workflow is visible in GitHub Actions; failed live checks do not automatically roll back code or data.
