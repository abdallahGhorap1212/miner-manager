#!/usr/bin/env python3
"""Deploy Miner Manager on the server it was uploaded to.

Run from the project root, on the Ubuntu server:

    sudo python3 deploy.py --domain miners.example.com --ssl --email you@example.com --firewall

Without root, the same command only prepares the Laravel app.
It never runs `php artisan storage:link`. Nginx executes only public/index.php.
"""

from __future__ import annotations

import argparse
import os
import shutil
import stat
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent
NGINX_TEMPLATE = ROOT / "deploy" / "nginx-site.conf"
SITE_NAME = "miner-manager"
PHP_PACKAGES = (
    "nginx",
    "composer",
    "unzip",
    "php8.3-fpm",
    "php8.3-cli",
    "php8.3-gd",
    "php8.3-mbstring",
    "php8.3-xml",
    "php8.3-curl",
    "php8.3-zip",
    "php8.3-bcmath",
    "php8.3-sqlite3",
    "php8.3-mysql",
    "php8.3-pgsql",
)


def log(message: str) -> None:
    print(message, flush=True)


def run(command: list[str], *, dry_run: bool, env: dict[str, str] | None = None, check: bool = True) -> subprocess.CompletedProcess[str]:
    log("$ " + " ".join(command))
    if dry_run:
        return subprocess.CompletedProcess(command, 0, "", "")

    result = subprocess.run(command, cwd=ROOT, env=env, text=True, check=False)
    if check and result.returncode != 0:
        raise SystemExit(result.returncode)
    return result


def read_env(path: Path) -> dict[str, str]:
    values: dict[str, str] = {}
    if not path.exists():
        return values

    for line in path.read_text().splitlines():
        stripped = line.strip()
        if stripped == "" or stripped.startswith("#") or "=" not in stripped:
            continue
        key, value = stripped.split("=", 1)
        values[key] = value
    return values


def write_env_value(path: Path, key: str, value: str) -> None:
    lines = path.read_text().splitlines()
    prefix = key + "="
    replaced = False
    updated: list[str] = []
    for line in lines:
        if line.startswith(prefix):
            updated.append(prefix + value)
            replaced = True
        else:
            updated.append(line)
    if not replaced:
        updated.append(prefix + value)
    path.write_text("\n".join(updated) + "\n")


def prepare_env(domain: str | None, ssl: bool, production: bool, dry_run: bool) -> None:
    env_path = ROOT / ".env"
    created = not env_path.exists()
    if created:
        log("Creating .env from .env.example")
        if not dry_run:
            shutil.copyfile(ROOT / ".env.example", env_path)

    if dry_run or not env_path.exists():
        return

    if created or production:
        write_env_value(env_path, "APP_ENV", "production")
        write_env_value(env_path, "APP_DEBUG", "false")
        write_env_value(env_path, "LOG_LEVEL", "error")

    values = read_env(env_path)
    if domain and (created or values.get("APP_URL", "").startswith("http://localhost")):
        scheme = "https" if ssl else "http"
        write_env_value(env_path, "APP_URL", f"{scheme}://{domain}")

    if values.get("DB_CONNECTION", "sqlite").strip('"') == "sqlite":
        database = ROOT / "database" / "database.sqlite"
        database.parent.mkdir(parents=True, exist_ok=True)
        database.touch(exist_ok=True)
        log("DB_CONNECTION is sqlite. Production should use MySQL or Postgres; the existing .env was left as it is.")


def prepare_application(dry_run: bool) -> None:
    if not dry_run and (shutil.which("composer") is None or shutil.which("php") is None):
        raise SystemExit("php and composer must be installed before the app can be prepared.")

    run(["composer", "install", "--no-dev", "--optimize-autoloader", "--no-interaction"], dry_run=dry_run)
    if not dry_run:
        key = read_env(ROOT / ".env").get("APP_KEY", "").strip('"').strip("'")
        if key == "":
            run(["php", "artisan", "key:generate", "--force", "--no-interaction"], dry_run=False)
    run(["php", "artisan", "migrate", "--force", "--no-interaction"], dry_run=dry_run)
    run(["php", "artisan", "config:cache"], dry_run=dry_run)
    run(["php", "artisan", "route:cache"], dry_run=dry_run)
    run(["php", "artisan", "view:cache"], dry_run=dry_run)


def php_socket() -> str:
    candidates = sorted(Path("/run/php").glob("php*-fpm.sock")) if Path("/run/php").is_dir() else []
    if candidates:
        return str(candidates[-1])
    return "/run/php/php8.3-fpm.sock"


def install_system_packages(ssl: bool, firewall: bool, dry_run: bool) -> None:
    packages = list(PHP_PACKAGES)
    if ssl:
        packages.extend(["certbot", "python3-certbot-nginx"])
    if firewall:
        packages.append("ufw")

    environment = os.environ.copy()
    environment["DEBIAN_FRONTEND"] = "noninteractive"
    run(["apt-get", "update"], dry_run=dry_run, env=environment)
    run(["apt-get", "install", "-y", *packages], dry_run=dry_run, env=environment)
    run(["systemctl", "enable", "--now", "php8.3-fpm"], dry_run=dry_run)
    run(["systemctl", "enable", "--now", "nginx"], dry_run=dry_run)


def install_nginx(domain: str, dry_run: bool) -> None:
    rendered = NGINX_TEMPLATE.read_text().replace("{{DOMAIN}}", domain).replace("{{ROOT}}", str(ROOT)).replace("{{PHP_SOCK}}", php_socket())
    available = Path("/etc/nginx/sites-available") / SITE_NAME
    enabled = Path("/etc/nginx/sites-enabled") / SITE_NAME
    log(f"Writing {available}")
    if dry_run:
        return

    previous = available.read_text() if available.exists() else None
    available.write_text(rendered)
    created_link = False
    if not enabled.exists():
        enabled.symlink_to(available)
        created_link = True

    test = run(["nginx", "-t"], dry_run=False, check=False)
    if test.returncode != 0:
        if previous is None:
            available.unlink(missing_ok=True)
        else:
            available.write_text(previous)
        if created_link:
            enabled.unlink(missing_ok=True)
        raise SystemExit("nginx rejected the new site. The previous site was restored.")

    default = Path("/etc/nginx/sites-enabled/default")
    if default.is_symlink() or default.exists():
        default.unlink()
    run(["systemctl", "reload", "nginx"], dry_run=False)


def secure_permissions(dry_run: bool) -> None:
    web_group = "www-data"
    owner = os.environ.get("SUDO_USER") or ("root" if os.geteuid() == 0 else os.environ.get("USER", "root"))
    log(f"Code owner {owner}; {web_group} can write storage and bootstrap/cache only")
    if dry_run:
        return

    if shutil.which("chown"):
        run(["chown", "-R", f"{owner}:{owner}", str(ROOT)], dry_run=False)
        for relative in ("storage", "bootstrap/cache"):
            path = ROOT / relative
            path.mkdir(parents=True, exist_ok=True)
            run(["chown", "-R", f"{owner}:{web_group}", str(path)], dry_run=False)
            run(["chmod", "-R", "ug+rwX", str(path)], dry_run=False)

    env_path = ROOT / ".env"
    if env_path.exists() and shutil.which("chown"):
        run(["chown", f"{owner}:{web_group}", str(env_path)], dry_run=False)
        os.chmod(env_path, stat.S_IRUSR | stat.S_IWUSR | stat.S_IRGRP)


def enable_firewall(dry_run: bool) -> None:
    log("Firewall: deny incoming, allow OpenSSH, allow Nginx Full")
    run(["ufw", "default", "deny", "incoming"], dry_run=dry_run)
    run(["ufw", "allow", "OpenSSH"], dry_run=dry_run)
    run(["ufw", "allow", "Nginx Full"], dry_run=dry_run)
    run(["ufw", "--force", "enable"], dry_run=dry_run)


def enable_ssl(domain: str, email: str, dry_run: bool) -> None:
    run(
        [
            "certbot",
            "--nginx",
            "--non-interactive",
            "--agree-tos",
            "--redirect",
            "-m",
            email,
            "-d",
            domain,
        ],
        dry_run=dry_run,
    )


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Deploy Miner Manager where this project was uploaded.")
    parser.add_argument("--domain", default="_", help="nginx server_name. Default catches every name.")
    parser.add_argument("--ssl", action="store_true", help="Ask Certbot for a certificate. Requires --email.")
    parser.add_argument("--email", default="", help="Email for the certificate expiry notice.")
    parser.add_argument("--firewall", action="store_true", help="Enable ufw: deny incoming, allow SSH and Nginx.")
    parser.add_argument("--app-only", action="store_true", help="Prepare Laravel only. Do not install nginx or PHP.")
    parser.add_argument("--dry-run", action="store_true", help="Print the commands without running them.")
    return parser.parse_args()


def main() -> None:
    args = parse_args()
    if args.ssl and (args.email == "" or args.domain in ("", "_")):
        raise SystemExit("--ssl needs --domain and --email.")
    if not NGINX_TEMPLATE.is_file():
        raise SystemExit(f"Missing nginx template: {NGINX_TEMPLATE}")

    install_system = not args.app_only
    if install_system and os.geteuid() != 0 and not args.dry_run:
        raise SystemExit("Run with sudo for a full deploy, or pass --app-only to prepare Laravel without installing nginx.")

    if install_system:
        install_system_packages(args.ssl, args.firewall, args.dry_run)

    domain = None if args.domain == "_" else args.domain
    prepare_env(domain, args.ssl, install_system, args.dry_run)
    prepare_application(args.dry_run)
    if os.geteuid() == 0 or args.dry_run:
        secure_permissions(args.dry_run)

    if install_system and (os.geteuid() == 0 or args.dry_run):
        install_nginx(args.domain, args.dry_run)
        if args.ssl:
            enable_ssl(args.domain, args.email, args.dry_run)
        if args.firewall:
            enable_firewall(args.dry_run)

    log("Deploy finished. Uploaded PHP is not linked into public/.")


if __name__ == "__main__":
    main()
