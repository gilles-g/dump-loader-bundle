#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/../.."

port=${DEMO_PORT:-8099}
work=demo/var/record
images=doc/images
container=dump-loader-demo

stop() { docker rm -f "$container" >/dev/null 2>&1 || true; }
trap stop EXIT

stop
rm -rf demo/var/cache demo/var/dump-loader demo/var/sessions demo/var/log demo/var/dump-loader.monitor.json "$work"
mkdir -p "$work" "$images"
php demo/bin/make-dumps >/dev/null

# Inside the container the project lives at /var/www/dump-loader: no host path ends up in the GIFs.
docker compose run -d --rm --no-deps --name "$container" -p "127.0.0.1:$port:8099" \
    -e PHP_CLI_SERVER_WORKERS=4 -e TZ=Europe/Paris \
    php php -d date.timezone=Europe/Paris -S 0.0.0.0:8099 -t demo/public demo/public/index.php >/dev/null

until curl -sf -o /dev/null "http://127.0.0.1:$port/dump-loader/"; do sleep 0.5; done

NODE_PATH=$(npm root -g) node demo/record/web.cjs "http://127.0.0.1:$port" "$work"

togif() {
    ffmpeg -loglevel error -y -ss "$3" -i "$1" \
        -vf "fps=12,scale=880:-1:flags=lanczos,split[a][b];[a]palettegen=stats_mode=diff[p];[b][p]paletteuse=dither=bayer:bayer_scale=5:diff_mode=rectangle" \
        "$2"
}

togif "$work/web.webm" "$images/web.gif" 0.4
cp "$work"/dashboard.png "$work"/monitor-running.png "$work"/monitor-completed.png "$images/"

vhs demo/record/cli.tape
cp "$work/cli.gif" "$images/cli.gif"

ls -la "$images"
