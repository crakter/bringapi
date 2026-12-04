#!/bin/bash
# Installs the composer dependencies for Claude Code cloud sessions, so
# phpunit, phpstan and php-cs-fixer work straight away. Idempotent; a no-op
# outside the cloud.
set -euo pipefail

if [ "${CLAUDE_CODE_REMOTE:-}" != "true" ]; then
  exit 0
fi

cd "$CLAUDE_PROJECT_DIR"

# The container runs as root; composer refuses plugins as root without this.
export COMPOSER_ALLOW_SUPERUSER=1
if [ -n "${CLAUDE_ENV_FILE:-}" ] && ! grep -qs COMPOSER_ALLOW_SUPERUSER "$CLAUDE_ENV_FILE"; then
  echo 'export COMPOSER_ALLOW_SUPERUSER=1' >> "$CLAUDE_ENV_FILE"
fi

# Skip the install when vendor/ was filled from the same composer.json by the
# same version of this script.
hashes=vendor/.session-start.sha256
if sha256sum --check --status "$hashes" 2>/dev/null; then
  exit 0
fi
rm -f "$hashes"

# ── Lock file ─────────────────────────────────────────────────────────────
# composer.lock is not committed (this is a library), so create it, or
# re-resolve when composer.json has changed since. Resolving needs only
# Packagist metadata, which the cloud proxy allows; downloading is below.
if [ ! -f composer.lock ] \
  || ! composer validate --no-check-publish --no-check-all >/dev/null 2>&1; then
  composer update --no-interaction --no-progress --no-install
fi

# ── Packages ──────────────────────────────────────────────────────────────
# Every package in composer.lock is a GitHub zip archive. The cloud proxy can
# answer those with 403 while git over https still works. Composer's own
# fallback (--prefer-source) clones each package's FULL history — phpstan's
# alone is ~9 GB of old phars, enough to exhaust the session's disk — and
# phpstan/phpstan has no source entry at all, so the install aborts anyway.
#
# So when archives are blocked: shallow-fetch each package at its locked
# commit (working tree only, cached across runs), point a temporary copy of
# the lock at those directories as "path" dists, install offline, and put the
# original composer.lock back whatever happens.

SHALLOW_CACHE="${HOME}/.cache/claude-composer-shallow"

archives_reachable() {
  local url status
  url="$(php -r '$l = json_decode(file_get_contents("composer.lock"), true); echo $l["packages"][0]["dist"]["url"] ?? "";')"
  [ -n "$url" ] || return 0
  status="$(curl -s -o /dev/null -w '%{http_code}' -L -r 0-0 --max-time 20 "$url" || true)"
  [[ "$status" =~ ^2 ]]
}

# fetch_one <owner/repo> <sha>: checkout of one commit, without .git.
fetch_one() {
  local repo="$1" sha="$2" dir tmp
  dir="$SHALLOW_CACHE/${repo//\//__}/$sha"
  [ -f "$dir/.complete" ] && return 0
  tmp="$(mktemp -d)"
  if git -C "$tmp" init -q \
    && git -C "$tmp" fetch -q --depth 1 "https://github.com/$repo.git" "$sha" \
    && git -C "$tmp" checkout -q FETCH_HEAD; then
    rm -rf "$tmp/.git" "$dir"
    mkdir -p "$(dirname "$dir")"
    mv "$tmp" "$dir"
    touch "$dir/.complete"
  else
    rm -rf "$tmp"
    echo "failed to fetch $repo@$sha" >&2
    return 1
  fi
}
export -f fetch_one
export SHALLOW_CACHE

install_from_shallow_clones() {
  local backup status=0
  php -r '
    $l = json_decode(file_get_contents("composer.lock"), true);
    foreach (array_merge($l["packages"], $l["packages-dev"]) as $p) {
        if (preg_match("~github\.com/repos/([^/]+/[^/]+)/zipball/([0-9a-f]+)~", $p["dist"]["url"] ?? "", $m)) {
            echo $m[1], " ", $m[2], "\n";
        }
    }
  ' | xargs -P 8 -n 2 bash -c 'fetch_one "$0" "$1"'

  backup="$(mktemp)"
  cp composer.lock "$backup"
  php -r '
    $file = "composer.lock";
    $cache = getenv("SHALLOW_CACHE");
    $lock = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    foreach (["packages", "packages-dev"] as $section) {
        foreach ($lock[$section] as &$p) {
            if (preg_match("~github\.com/repos/([^/]+/[^/]+)/zipball/([0-9a-f]+)~", $p["dist"]["url"] ?? "", $m)) {
                $p["dist"] = ["type" => "path", "url" => $cache."/".str_replace("/", "__", $m[1])."/".$m[2], "reference" => $m[2]];
                $p["transport-options"] = ["symlink" => false, "relative" => false];
                unset($p["source"]);
            }
        }
        unset($p);
    }
    file_put_contents($file, json_encode($lock, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
  ' || status=$?
  if [ "$status" -eq 0 ]; then
    composer install --no-interaction --no-progress --prefer-install=dist || status=$?
  fi
  # Restore whatever happened, so later composer commands see the real lock.
  cp "$backup" composer.lock
  rm -f "$backup"
  return "$status"
}

if archives_reachable; then
  composer install --no-interaction --no-progress
else
  echo "GitHub archives are blocked here; installing from shallow git fetches" >&2
  install_from_shallow_clones
fi

sha256sum .claude/hooks/session-start.sh composer.json > "$hashes" || rm -f "$hashes"
