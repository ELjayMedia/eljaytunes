#!/usr/bin/env bash
set -euo pipefail

# Backup current branch
current_branch=$(git rev-parse --abbrev-ref HEAD)
timestamp=$(date +"%Y%m%d-%H%M%S")
backup_branch="backup/local-$timestamp"

git branch "$backup_branch"
echo "Created backup branch $backup_branch from $current_branch"

# Fetch latest changes from origin
git fetch origin

echo
# Show incoming commits from origin/main
if git show-ref --verify --quiet refs/remotes/origin/main; then
  echo "Commits on origin/main not in $current_branch:";
  git log --oneline --graph HEAD..origin/main || true
  echo
  echo "Commits on $current_branch not in origin/main:";
  git log --oneline --graph origin/main..HEAD || true
  echo
fi
read -p "Press Enter to attempt rebase onto origin/main..." _

# Attempt rebase and fallback to merge if necessary
echo "Attempting to pull with rebase..."
if git pull --rebase origin main; then
  echo "Rebase completed successfully."
else
  echo "Rebase failed. Falling back to a regular merge."
  git merge origin/main
  echo "Merge completed."
fi

echo
cat <<NEXT
Next steps:
  1. Resolve any conflicts if they occurred and complete the rebase/merge.
  2. Run your project's tests to ensure everything works.
  3. Push your branch to the remote: git push origin $current_branch
NEXT
