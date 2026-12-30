#!/usr/bin/env bash
set -euo pipefail

release=${1:?Pass the tested Git commit.}
if [[ ! "$release" =~ ^[0-9a-f]{40}$ ]]; then
  echo "Expected a full Git commit SHA." >&2
  exit 1
fi

cd /srv/kishin
exec 9>.git/kishin-deploy.lock
flock -w 120 9

if [[ "$(git branch --show-current)" != main || -n "$(git status --porcelain --untracked-files=no)" ]]; then
  echo "Production must be on main with a clean tracked working tree." >&2
  exit 1
fi

export GIT_SSH_COMMAND="ssh -o BatchMode=yes -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes -i $HOME/.ssh/kishin_github"
git fetch --no-tags origin refs/heads/main:refs/remotes/origin/main
git merge-base --is-ancestor "$release" origin/main

if [[ "$(git rev-parse HEAD)" != "$release" ]] && git merge-base --is-ancestor "$release" HEAD; then
  echo "Skipping an older release because production already has a newer checkout."
  exit 0
fi

git merge --ff-only "$release"

compose() {
  docker compose --env-file .env.production -f compose.production.yaml "$@"
}

compose config --quiet
compose build app
compose build frontend
compose run --rm -T app php artisan migrate --force --no-interaction
compose up -d --wait --wait-timeout 120 app frontend
compose up -d --wait --wait-timeout 120 --force-recreate --no-deps nginx

local_address=$(compose port nginx 80)
for endpoint in /up /menu; do
  curl --fail --silent --show-error --max-time 10 --output /dev/null "http://$local_address$endpoint"
done

echo "Deployed $release."
