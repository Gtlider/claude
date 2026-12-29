#!/usr/bin/env bash
set -euo pipefail
umask 077
mode="${1:-stage}"
release="${2:?Missing commit SHA}"
[[ "$mode" == stage || "$mode" == production ]]
[[ "$release" =~ ^[0-9a-f]{40}$ ]]
home_dir=/var/www/example-deploy-user/data
site="$home_dir/www/dnorqobulov.uz"
php_bin=/opt/alt/php84/usr/bin/php
control="$home_dir/deploy-control"
mkdir -p "$control"
exec 9>"$control/deploy.lock"
flock -n 9 || { echo "Another deploy is running"; exit 1; }
if [[ "$mode" == production && ! -f "$control/production-approved" ]]; then
  echo "Production is locked pending owner approval"; exit 1
fi
test -f "$site/database/database.sqlite"
test -f "$site/database/.migrated"
test -x "$php_bin"
backup="$home_dir/deploy-backups/$(date -u +%Y%m%dT%H%M%SZ)-$release"
stage="$home_dir/deploy-tests/$release"
test ! -e "$stage"
mkdir -p "$backup" "$stage" "$stage-code"
tar --exclude='./database/database.sqlite' --exclude='./database/database.sqlite-*' -czf "$backup/site-files.tar.gz" -C "$site" .
sqlite3 "$site/database/database.sqlite" ".backup '$backup/database.sqlite'"
test "$(sqlite3 "$backup/database.sqlite" 'PRAGMA integrity_check;')" = ok
tar -tzf "$backup/site-files.tar.gz" >/dev/null
sha256sum "$backup/site-files.tar.gz" "$backup/database.sqlite" > "$backup/SHA256SUMS"
tar -xzf "$backup/site-files.tar.gz" -C "$stage"
cp "$backup/database.sqlite" "$stage/database/database.sqlite"
# Package is built from a fixed allowlist. Independently reject unsafe archive entries.
while IFS= read -r name; do
  [[ "$name" != /* && "$name" != *../* ]]
  case "$name" in
    src/*|bootstrap/*|public/css/*|public/js/*|public/assets/*|public/index.php|public/google1f62d43a3463429d.html) ;;
    content/blog/*.md) [[ "$name" =~ ^content/blog/[a-z0-9]+(-[a-z0-9]+)*[.]md$ ]] || exit 1 ;;
    *) echo "Rejected package path: $name"; exit 1 ;;
  esac
  case "/$name" in
    */.*|*/config/*|*/configs/*|*/uploads/*|*/storage/*|*/data/*|*/database/*|*/config.php|*/settings.php|*/secrets.php|*.config.*) exit 1 ;;
  esac
done < <(tar -tzf "$control/application-code-$release.tar.gz")
tar -xzf "$control/application-code-$release.tar.gz" -C "$stage-code" --no-same-owner
mkdir -p "$stage-code/content/blog" "$stage/content/blog"
# No deletion or configuration replacement; permissions apply only to packaged code.
# Static files must be readable by the web server despite the private backup umask.
rsync -rtp --chmod=D755,F644 --delay-updates "$stage-code/" "$stage/"
# Git alone owns this directory. Deleting an MD never deletes a DB article.
rsync -rtp --delete --chmod=D755,F644 "$stage-code/content/blog/" "$stage/content/blog/"
while IFS= read -r -d '' file; do "$php_bin" -l "$file" >/dev/null; done < <(find "$stage-code" -type f -name '*.php' -print0)
# Boot/migrations execute ONLY against the independent database copy.
# SYSdc disables PHP -r (DISEVAL); execute a normal PHP file instead.
boot_check="$control/boot-check-$release.php"
printf '%s\n' '<?php' 'require $argv[1] . "/bootstrap/app.php"; echo "STAGE_BOOT_OK\n";' > "$boot_check"
mkdir -p "$stage/storage/deploy-sessions"
"$php_bin" -d "session.save_path=$stage/storage/deploy-sessions" "$boot_check" "$stage"
"$php_bin" -d "session.save_path=$stage/storage/deploy-sessions" "$stage/bootstrap/discovery-check.php"
test "$(sqlite3 "$stage/database/database.sqlite" 'PRAGMA integrity_check;')" = ok
echo "STAGE_OK $stage"
if [[ "$mode" == stage ]]; then exit 0; fi
# This gate remains absent until the owner approves a successful staging result.
rsync -rtp --chmod=D755,F644 --delay-updates "$stage-code/" "$site/"
mkdir -p "$site/content/blog"
rsync -rtp --delete --chmod=D755,F644 "$stage-code/content/blog/" "$site/content/blog/"
"$php_bin" -d "session.save_path=$stage/storage/deploy-sessions" "$site/bootstrap/discovery-check.php"
# Public marker lets CI verify that the actual site serves this exact commit.
printf '%s\n' "$release" > "$site/public/assets/deployment-revision.txt"
chmod 644 "$site/public/assets/deployment-revision.txt"
echo "PRODUCTION_CODE_UPDATED $release"
echo "Runtime, uploads, SQLite, settings, htaccess and other untracked server files were not copied or deleted. content/blog is Git-managed."
