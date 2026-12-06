#!/usr/bin/env bash
#
# Checks and previews a readme-only update to WordPress.org.
#
# Run from the repository root, with the git tags fetched.
# Environment variables:
#   GITHUB_REF  The ref the workflow was run on (e.g. refs/heads/main).
#   SLUG        The plugin slug (e.g. reusable-blocks-user-interface).
#
# Part 1 (checks): stops with exit code 1 at the first check that fails.
# Part 2 (preview): shows how readme.txt differs from the one on WordPress.org.
# Nothing is written to SVN. Whether to send is not decided here.

set -euo pipefail

: "${GITHUB_REF:?GITHUB_REF is not set.}"
: "${SLUG:?SLUG is not set.}"

SVN_BASE="https://plugins.svn.wordpress.org/${SLUG}"
PLUGIN_FILE="${SLUG}.php"

fail() {
	echo "::error::$1"
	exit 1
}

# Prints the value of a "Key: value" line, without spaces and carriage returns.
# $1: key, $2: file, $3: pattern prefix (regex put before the key).
field() {
	grep -m1 -iE "^${3}$1:" "$2" | sed -E 's/^[^:]*:[[:space:]]*//' | tr -d '\r[:space:]' || true
}

tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

# ---------------------------------------------------------------------------
# Checks
# ---------------------------------------------------------------------------

# 1. Run on main.
echo "Check 1: ref is $GITHUB_REF"
if [ "$GITHUB_REF" != "refs/heads/main" ]; then
	fail "Run this on main. The ref is $GITHUB_REF."
fi

# 2. Stable tag is the same as the plugin header Version.
version="$(field 'Version' "$PLUGIN_FILE" '[[:space:]]*\*[[:space:]]*')"
stable="$(field 'Stable tag' readme.txt '')"
echo "Check 2: plugin header Version \"$version\" / readme.txt Stable tag \"$stable\""
if [ -z "$stable" ] || [ "$stable" != "$version" ]; then
	fail "Stable tag in readme.txt (\"$stable\") must be the same as Version in the plugin header (\"$version\")."
fi

# 3. A git tag with the same name exists.
echo "Check 3: git tag $stable"
if ! git rev-parse -q --verify "refs/tags/${stable}^{commit}" > /dev/null; then
	fail "The git tag $stable does not exist."
fi

# 4. The tag exists on WordPress.org (SVN). The location is public.
echo "Check 4: SVN tag $stable"
if ! curl -fsSL -o /dev/null "${SVN_BASE}/tags/${stable}/readme.txt"; then
	fail "The tag $stable was not found on WordPress.org (${SVN_BASE}/tags/${stable}/)."
fi

# 5. The package differs only in readme.txt between the git tag and HEAD.
#    The package is built the same way as the deploy action does:
#    rsync with .distignore.
echo "Check 5: package of tag $stable and HEAD"
mkdir -p "$tmp/tag-src" "$tmp/head-src" "$tmp/tag-dist" "$tmp/head-dist"
git archive "refs/tags/${stable}" | tar -x -C "$tmp/tag-src"
git archive HEAD | tar -x -C "$tmp/head-src"
if [ ! -f "$tmp/head-src/.distignore" ]; then
	fail ".distignore was not found."
fi
rsync -rc --exclude-from="$tmp/head-src/.distignore" "$tmp/tag-src/" "$tmp/tag-dist/"
rsync -rc --exclude-from="$tmp/head-src/.distignore" "$tmp/head-src/" "$tmp/head-dist/"

diff_out="$(diff -rq "$tmp/tag-dist" "$tmp/head-dist" || true)"
others="$(printf '%s\n' "$diff_out" | grep -vxF "Files $tmp/tag-dist/readme.txt and $tmp/head-dist/readme.txt differ" | grep -v '^$' | sed "s#$tmp/##g" || true)"
if [ -n "$others" ]; then
	echo "$others"
	fail "The package differs from the tag $stable in files other than readme.txt. Publish a new version instead."
fi

echo "All checks passed."

# ---------------------------------------------------------------------------
# Preview
# ---------------------------------------------------------------------------

echo
echo "Preview: readme.txt in this repository compared with WordPress.org"

changed=0
for path in trunk "tags/${stable}"; do
	file="$tmp/svn-$(basename "$path").txt"
	curl -fsSL -o "$file" "${SVN_BASE}/${path}/readme.txt"
	echo
	echo "=== ${path}/readme.txt (WordPress.org) -> readme.txt (this repository) ==="
	# diff returns 1 when the files differ. That must not stop the script.
	if diff -u --label "wordpress.org/${path}/readme.txt" --label "repository/readme.txt" "$file" readme.txt; then
		echo "(no difference)"
	else
		changed=1
	fi
done

echo
if [ "$changed" -eq 0 ]; then
	echo "Same as WordPress.org. Nothing to send."
else
	echo "Read the differences above. Send only if they are what you intend."
fi
