#!/usr/bin/env bash
# ==============================================================================
# YSF Crochet Theme - 1-Click Release & Auto-Update Publisher
# ==============================================================================
# Usage:
#   ./release.sh <version> "<changelog / message>"
# Example:
#   ./release.sh 1.2.0 "Fixed Pinterest pin layout and scraper bug"
# ==============================================================================

set -e

NEW_VERSION="$1"
MESSAGE="$2"

if [ -z "$NEW_VERSION" ]; then
    echo "❌ Error: Please specify a version number."
    echo "Usage: ./release.sh <version> \"<message>\""
    echo "Example: ./release.sh 1.2.0 \"New features added\""
    exit 1
fi

if [ -z "$MESSAGE" ]; then
    MESSAGE="Release v${NEW_VERSION}"
fi

# Clean version tag (strip leading v if user typed v1.2.0)
CLEAN_VERSION="${NEW_VERSION#v}"
TAG="v${CLEAN_VERSION}"

echo "================================================"
echo "🚀 Publishing YSF Crochet Theme: ${TAG}"
echo "📝 Notes: ${MESSAGE}"
echo "================================================"

# 1. Update Version in style.css
if [ -f "style.css" ]; then
    sed -i '' -E "s/Version: [0-9]+\.[0-9]+\.[0-9]+/Version: ${CLEAN_VERSION}/g" style.css
    echo "✓ Updated style.css to Version: ${CLEAN_VERSION}"
fi

# 2. Git Add & Commit
git add -A
git commit -m "Release ${TAG}: ${MESSAGE}" || echo "No local changes to commit."

# 3. Push to main branch
echo "✓ Pushing code to GitHub..."
git push origin main

# 4. Create Git Tag & Push
echo "✓ Creating tag ${TAG}..."
git tag -a "${TAG}" -m "${MESSAGE}"
git push origin "${TAG}"

echo "================================================"
echo "🎉 SUCCESS! Version ${TAG} is live on GitHub!"
echo "👉 Repository: https://github.com/EXPYSF98/ysf-crochet-theme"
echo "👉 Your friends' WordPress sites will now see the update!"
echo "================================================"
