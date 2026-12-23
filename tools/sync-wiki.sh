#!/bin/bash

# Publish docs/ to the GitHub wiki.
#
# Usage:
#   ./tools/sync-wiki.sh                      Build and check the wiki, then force-push it
#   ./tools/sync-wiki.sh --dry-run            Build and check the wiki in a temporary directory, then remove it
#   ./tools/sync-wiki.sh --dry-run <dir>      Build and check the wiki in <dir> and keep it there
#
# tools/wiki.php builds the pages and checks that every relative link names a
# built page, and that its anchor names a heading there. The real run stops
# before it clones the wiki when any link is broken. It also stops, before it
# builds or changes anything, when a file the build reads is not committed or
# when wiki-repo is not a clone of the wiki.

set -e

usage() {
    echo "Usage:"
    echo "  ./tools/sync-wiki.sh                    Build and check the wiki, then force-push it"
    echo "  ./tools/sync-wiki.sh --dry-run [dir]    Build and check the wiki without pushing; keep the build in dir if given"
}

# List the files the wiki build reads that are changed, untracked or ignored.
# tools/wiki.php reads Markdown under docs/, the snippets, its own code and the
# version in src/Client.php.
uncommitted_inputs() {
    local inputs=(
        ':(glob)docs/**/*.md'
        examples/snippets
        src/Client.php
        tools/release/ReleaseFiles.php
        tools/wiki
        tools/wiki.php
        ':(exclude,glob)**/.DS_Store'
    )
    local changed untracked
    changed="$(git -c core.quotePath=false diff --name-only --no-renames HEAD -- "${inputs[@]}")" || return 1
    untracked="$(git -c core.quotePath=false ls-files --others -- "${inputs[@]}")" || return 1
    printf '%s\n%s\n' "$changed" "$untracked" | sed '/^$/d' | sort -u
}

# Without its own .git, git commands run in wiki-repo would act on this repository
require_wiki_clone() {
    local toplevel origin
    toplevel="$(git -C wiki-repo rev-parse --show-toplevel 2>/dev/null)" || toplevel=""
    if [ -z "$toplevel" ] || ! [ "$toplevel" -ef wiki-repo ]; then
        echo "❌ wiki-repo is not a Git repository of its own, so resetting it could discard work in this one."
        echo "   Move wiki-repo out of the way and run this again to clone the wiki."
        return 1
    fi
    origin="$(git -C wiki-repo config --local --get remote.origin.url)" || origin=""
    if [ "$origin" != "$WIKI_URL" ]; then
        echo "❌ The origin of wiki-repo is ${origin:-not set}, not $WIKI_URL."
        echo "   Move wiki-repo out of the way and run this again to clone the wiki."
        return 1
    fi
}

PHP="${PHP:-php}"
WIKI_URL="https://github.com/evansims/openfga-php.wiki.git"
DRY_RUN=false
OUTPUT=""

if [ "${1:-}" = "--help" ] && [ $# -eq 1 ]; then
    usage
    exit 0
fi

if [ "${1:-}" = "--dry-run" ]; then
    DRY_RUN=true
    OUTPUT="${2:-}"
    if [ $# -gt 2 ]; then
        usage
        exit 2
    fi
elif [ $# -gt 0 ]; then
    usage
    exit 2
fi

if [ "$DRY_RUN" = true ]; then
    if [ -n "$OUTPUT" ]; then
        case "$OUTPUT" in
            /*) BUILD_DIR="$OUTPUT" ;;
            *) BUILD_DIR="$PWD/$OUTPUT" ;;
        esac
        cd "$(dirname "$0")/.."
        "$PHP" tools/wiki.php build "$BUILD_DIR"
        echo "Dry run: the build is in $OUTPUT. Nothing was pushed."
    else
        TEMPORARY_ROOT="${TMPDIR:-/tmp}"
        TEMPORARY_DIR="$(mktemp -d "${TEMPORARY_ROOT%/}/openfga-wiki.XXXXXX")"
        trap 'rm -rf "$TEMPORARY_DIR"' EXIT
        cd "$(dirname "$0")/.."
        "$PHP" tools/wiki.php build "$TEMPORARY_DIR/wiki"
        echo "Dry run: nothing was pushed."
    fi
    exit 0
fi

cd "$(dirname "$0")/.."

echo "🔄 Syncing documentation to GitHub Wiki..."

if [ -d "wiki-repo" ]; then
    require_wiki_clone
fi

if ! UNCOMMITTED="$(uncommitted_inputs)"; then
    echo "❌ Git could not tell whether the files the wiki is built from are committed."
    exit 1
fi
if [ -n "$UNCOMMITTED" ]; then
    echo "❌ The wiki is built from these files, but they have uncommitted changes or are untracked or ignored:"
    echo "$UNCOMMITTED" | sed 's/^/   /'
    echo "   Commit, stash or move them, then run this again. Use --dry-run to build without pushing."
    exit 1
fi

# The pages link to repository files at the release tag, so it must exist on GitHub
VERSION="$("$PHP" -r 'require "tools/release/ReleaseFiles.php"; echo OpenFGA\Tools\Release\ReleaseFiles::versionConstant((string) file_get_contents("src/Client.php"));')"
if [ -z "$VERSION" ]; then
    echo "❌ src/Client.php has no VERSION constant."
    exit 1
fi
if ! git ls-remote --exit-code --tags origin "refs/tags/v$VERSION" > /dev/null; then
    echo "❌ Tag v$VERSION is not on GitHub, so the wiki's links to repository files would not open."
    echo "   Run composer docs:wiki after composer release:tag $VERSION."
    exit 1
fi

echo "🔧 Building and checking wiki content..."
rm -rf wiki-content
"$PHP" tools/wiki.php build wiki-content

# Check if wiki repository exists
if [ -d "wiki-repo" ]; then
    echo "📁 Using existing wiki repository..."
    cd wiki-repo
    # Reset to clean state and fetch latest (but don't merge to avoid conflicts)
    git reset --hard HEAD 2>/dev/null || true
    git fetch origin 2>/dev/null || true
else
    echo "📥 Cloning wiki repository..."
    if git clone "$WIKI_URL" wiki-repo; then
        echo "✅ Wiki repository cloned successfully"
    else
        echo "❌ Failed to clone wiki repository."
        echo "This might mean:"
        echo "1. The wiki doesn't exist yet - create at least one page first:"
        echo "   https://github.com/evansims/openfga-php/wiki"
        echo "2. You need to authenticate with GitHub (run 'gh auth login')"
        echo "3. You don't have access to this repository"
        exit 1
    fi
    cd wiki-repo
fi

# Configure git
git config user.name "$(git config --global user.name)"
git config user.email "$(git config --global user.email)"

# Clear existing wiki content (except .git)
echo "🧹 Clearing existing wiki content..."
find . -type f -not -path "./.git/*" -delete 2>/dev/null || true
find . -type d -empty -not -path "./.git/*" -delete 2>/dev/null || true

# Copy new content
echo "📋 Copying new content..."
cp -r ../wiki-content/* .

# Force add timestamp to ensure changes are detected
echo "⏰ Last updated: $(date)" >> .sync-timestamp

# Add and commit changes
git add .

# Debug: Show what files are staged
echo "🔍 Checking staged changes..."
STAGED_FILES=$(git diff --staged --name-only)
if [ -n "$STAGED_FILES" ]; then
    echo "📄 Staged files:"
    echo "$STAGED_FILES" | head -10
    echo "🔍 Sample diff:"
    git diff --staged --stat | head -5
else
    echo "❌ No staged files found"
fi

# Always sync wiki content (force mode is now default)
# The wiki should always reflect the current state of documentation
if git diff --staged --quiet; then
    echo "ℹ️  No file changes detected, but syncing anyway to ensure wiki is up to date"
else
    echo "💾 Committing detected changes..."
fi

git commit -m "Sync documentation from main branch

📖 Updated documentation
🤖 Generated automatically"

# Push changes (force push to overwrite any upstream conflicts)
# The generated documentation is the authoritative source, so we force push
# to ensure our generated content takes precedence over any manual wiki edits
echo "🚀 Pushing to Wiki..."
git push --force origin master 2>/dev/null || git push --force origin main 2>/dev/null || git push --force -u origin master
echo "✅ Wiki updated successfully!"
echo "🌐 View at: https://github.com/evansims/openfga-php/wiki"

# Cleanup
cd ..
rm -rf wiki-content

echo "✨ Wiki sync complete!"