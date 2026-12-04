# Miner Manager

A small Laravel app where a signed-in user registers mining machines and changes the pool URL of their own machines. Accounts use email and password, with optional TOTP two-factor authentication. Profile pictures are re-encoded and stored outside the web root.

Laravel 13, PHP 8.3, [Laravel Fortify](https://laravel.com/docs/fortify) for authentication, MySQL for the application database, PHPUnit for tests.

## Setup

MySQL 8 or MariaDB. Create the database first, then put its name, user, and password in `.env`. `.env.example` expects a database named `miner_manager` on `127.0.0.1`.

```sql
CREATE DATABASE miner_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Open http://127.0.0.1:8000 and register. The password must be at least 8 characters. Two-factor authentication is on the profile page: confirm your password, enable it, scan the QR code, then enter a code from an authenticator app. Recovery codes are shown after that, behind the same password confirmation.

```bash
php artisan test
```

## Behaviour

Each rule lives in the pattern that fits it. A form request validates input into a readonly DTO (`CreateMinerData`, `UpdatePoolUrlData`). A repository loads the row, then an API Resource allowlist (`MinerResource`, `PoolChangeResource`, `UserResource`, `ProfileResource`) is the only shape that leaves that row. Output DTOs are built from the resource array, not from the model, so a new column is not sent unless the resource lists it. Password, remember token, two-factor ciphertext, recovery-code ciphertext, and the avatar filesystem path are not resource fields. `MinerPolicy` then sees `MinerData`. `PoolUrlChange::decide()` compares the locked DTO with the input DTO, and `PoolChangeService` writes the audit row in the same transaction.

- Register, log in, log out, and reset a forgotten password.
- TOTP two-factor authentication (enable, confirm, challenge at login, recovery codes), via Fortify.
- Add a miner: name, IP address, pool URL, worker name.
- Change the pool URL of a miner you own. The worker name is not changed by that action.
- Upload a profile picture.

Pool URLs must be `stratum+tcp://` or `stratum+ssl://`, with a hostname or IP and a port from 1 to 65535. Bracketed IPv6 is accepted. The rule is `app/Rules/StratumUrl.php`.

`PATCH /miners/{miner}/pool` is limited to 10 requests per minute per user (`throttle:pool-updates`). Every real change is written, in the same database transaction, to `pool_changes`: user, time, old URL, new URL, and the request IP. The update itself matches the owner and the URL just read, so a second request that lost the race does not write an audit row. Rows cannot be updated or deleted through the model, and MySQL triggers abort `UPDATE` and `DELETE` on `pool_changes`. A repeated submit of the same URL does not add a row.

Another user's miner id returns **404**. The repository is the first read, and it only loads a miner whose `user_id` is the signed-in user, so the response does not confirm that the id exists. `MinerPolicy` still denies view and update when the DTO belongs to someone else, so a later call that skips the owner scope still fails closed. Route binding on `Miner` keeps the same owner scope if a model is resolved directly.

## Profile pictures

A PHP file renamed to `.jpg` must not be able to run. The upload path is `UpdateAvatarRequest`, `AvatarStorageService`, and `AvatarImageSanitizer`.

1. The request must be an authenticated user's picture, at most 2 MB, and a JPEG, PNG, or WebP. Laravel's `image` and `mimes` rules call `guessExtension()`, which uses finfo on the bytes, not the name the browser sent. A `.php` file renamed to `.jpg` fails here.
2. The sanitizer decodes the picture with GD and writes a new WebP from the pixels only. EXIF, comments, and anything appended after the image, including PHP, are dropped. If the bytes are not a decodable image, nothing is stored.
3. The stored name is `avatars/{uuid}.webp` on the private `local` disk (`storage/app/private`). The client filename is never used. The file is not under `public/`, and `php artisan storage:link` is not part of the setup.
4. The picture is served only to the signed-in owner, with `Content-Type: image/webp`, `X-Content-Type-Options: nosniff`, and a content security policy of `default-src 'none'`.

Nginx, in the deployment section, executes only `public/index.php`. A file that landed in the web root with a `.php` extension would not run.

## Part 2 — Code review

```php
public function updatePool(Request $request, $minerId)
{
    $miner = Miner::find($minerId);
    $miner->pool_url = $request->pool_url;
    $miner->worker = $request->worker;
    $miner->save();
    return back();
}

public function avatar(Request $request)
{
    $file = $request->file('avatar');
    $file->move(public_path('uploads'), $file->getClientOriginalName());
    return back();
}
```

### Problems

1. `Miner::find()` returns null for an unknown id. The next line then errors, so a bad id is a 500.
2. There is no authentication requirement in the method, and no authorization. Any caller who can hit the route can change any miner. That is an insecure direct object reference.
3. Nothing checks `pool_url`. Any string is stored, including `http://` or `javascript:`.
4. The method also writes `worker` from the raw request. This action is supposed to change the pool URL only, and unvalidated input is written straight onto the model.
5. There is no audit record of who changed the pool, when, from which IP, or what the previous value was.
6. There is no rate limit.
7. `back()` reports neither success nor a validation error.
8. `avatar()` crashes when no file was sent. There is no type, image, or size check.
9. `getClientOriginalName()` is chosen by the client. The name can be `shell.php`, a path such as `../../`, or the name of a file that already exists. The extension is not evidence of the contents.
10. `public_path('uploads')` is inside the web root. If that directory is executed as PHP, the upload is remote code execution. Renaming a PHP file to `.jpg` is not a fix if the original bytes are what gets stored, or if the server is later configured to execute them.
11. The path is not saved on the user, so a previous picture is never removed.

### Fixed version

The form request loads the miner through the repository first and authorizes that DTO with `MinerPolicy`. It exposes `pool_url` alone. `PoolChangeService` locks the owner's row, writes the audit entry in the same transaction, and ignores a repeat of the current URL. `AvatarStorageService` reads the user through `UserRepository`, re-encodes the upload, and stores it on the private disk. The route is rate-limited with `throttle:pool-updates`. Someone else's miner id is a 404.

```php
public function updatePool(UpdateMinerPoolRequest $request, int $miner): RedirectResponse
{
    $changed = $this->poolChanges->change(
        (int) $request->user()->id,
        $miner,
        $request->toData(),
        $request->ip(),
    );

    return redirect()
        ->route('miners.show', $miner)
        ->with('status', $changed ? 'Pool URL updated.' : 'The pool URL is unchanged.');
}

public function update(UpdateAvatarRequest $request): RedirectResponse
{
    try {
        $this->avatars->replace((int) $request->user()->id, $request->file('avatar'));
    } catch (InvalidImageException $exception) {
        return back()->withErrors(['avatar' => $exception->getMessage()]);
    }

    return redirect()->route('profile.show')->with('status', 'Profile picture updated.');
}
```

## Part 3 — Deploying on a fresh Ubuntu server, and backups

Use Ubuntu 24.04 LTS. After the project is uploaded, run this from the project directory. It installs PHP 8.3 FPM and nginx, migrates, caches config, and reloads the site. It does not run `storage:link`.

```bash
sudo python3 deploy.py --domain miners.example.com --ssl --email you@example.com --firewall
```

`--firewall` denies incoming traffic except OpenSSH and Nginx. Pass it only when SSH is on port 22. Without root, `python3 deploy.py --app-only` prepares the app and leaves the web server alone. `python3 deploy.py --dry-run` prints the commands without running them. The nginx site it writes is `deploy/nginx-site.conf`: the root is `public/`, and only `index.php` is executed.

Install nginx, PHP 8.3 FPM (with `gd`, `mbstring`, `xml`, `curl`, `zip`, `bcmath`, and `php8.3-mysql`), and Certbot if you are doing the same steps by hand. Put the app in `/var/www/miner-manager`, with the nginx root set to `public/`. Create the MySQL database and set `DB_CONNECTION=mysql` plus `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env` before migrating. Copy `.env`, set `APP_ENV=production`, `APP_DEBUG=false`, and a new `APP_KEY`. `chown` the code to the deploy user. Give `www-data` write access only to `storage/` and `bootstrap/cache/`. Mode `640` on `.env`, group `www-data`. Do not run `php artisan storage:link`.

```nginx
server {
    listen 443 ssl http2;
    server_name miners.example.com;
    root /var/www/miner-manager/public;
    client_max_body_size 2m;

    add_header X-Content-Type-Options nosniff always;
    add_header X-Frame-Options SAMEORIGIN always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /index.php {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    location ~ \.php$ {
        return 404;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

`location = /index.php` is the only PHP that runs. Certbot can add the certificate and the HTTP to HTTPS redirect. Then `php artisan migrate --force`, `config:cache`, `route:cache`, and `view:cache`.

Open the firewall with ufw: default deny incoming, allow OpenSSH, allow `Nginx Full` (80 and 443). Do not expose MySQL or PHP-FPM.

Backups must not be readable or deletable by someone who gets a shell on this machine, including root. Do not leave dump files on the web server, and do not put backup credentials there.

A separate backup host connects out and pulls the dump over SSH. The key on the web server is a forced command that may only run the dump (for example `mysqldump` or `pg_dump`) and print it to stdout. The web server cannot log in to the backup host. The backup host encrypts the stream with a key that exists only there, then stores the ciphertext in object storage with versioning and Object Lock in compliance mode (30 days is a reasonable start). The principal that uploads has `s3:PutObject` only: no `GetObject`, no `DeleteObject`, and no bypass of the lock. A person on the web server has no copy of the archive, no key to decrypt it, and no API call that can read or delete it. A later compromised dump cannot erase the locked copies already stored. Restore onto a machine that is not the web server, on a schedule, and record that the restore worked.

The application database user should also lack `UPDATE` and `DELETE` on `pool_changes`. The model refuses those writes, and triggers abort them if a query skips the model. The grant is the extra stop if someone can disable triggers. Set `SESSION_SECURE_COOKIE=true` when the site is served over HTTPS. With that variable omitted, production already marks the session cookie secure. HTML responses send `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, and a content security policy that allows this origin and the font host. The avatar response keeps its stricter `default-src 'none'`.

## Part 4 — AI workflow

I used Cursor, with Grok, to build this app.

One place it went wrong was the test that a PHP file renamed to `.jpg` is rejected. The first version used `UploadedFile::fake()->createWithContent('shell.jpg', "<?php ...")` and expected the `image` rule to fail. The assertion failed instead with: `The avatar field has invalid image dimensions.` Laravel's fake upload takes its MIME type from the filename, so `shell.jpg` was reported as `image/jpeg`. The `image` and `mimes` rules never looked at the bytes. `dimensions` failed only because `getimagesize()` could not read them. That is a different check, and removing the dimensions rule would have let the test file through validation. I replaced the fake with a real `UploadedFile` pointed at those bytes, so `guessExtension()` uses finfo. The request is now rejected with `The avatar field must be an image.`, and nothing is stored. A second test appends `<?php` to a real JPEG, which does pass the image rules, and asserts that the stored WebP does not contain that payload.

## Tests that cover the brief

- A user who does not own a miner gets 404 on the pool update. The pool URL is unchanged and no audit row is written.
- A PHP file named `.jpg` is rejected and nothing is stored. A JPEG with PHP appended is stored as a new WebP that does not contain `<?php`.
