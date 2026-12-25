# Deploying SoSmart to Hostinger

This guide puts SoSmart (Laravel 13, PHP 8.3, MySQL) on an existing Hostinger web hosting plan, beside the owner's other websites.

- **Plan owner:** the person who pays for the Hostinger plan. Does Part A.
- **Developer:** the person who owns SoSmart. Does Part B onwards.

Replace anything in `<angle brackets>` with your own value. Never put real passwords or tokens in this file or in GitHub.

SoSmart needs **no cron job, no queue worker and no Node.js** on the server.

---

## Part A: Plan owner

1. **Check the plan.** It must include SSH (Premium Web or higher; Single does not have it) and must not expire before the final presentation.
2. **Add a website or subdomain** for SoSmart in hPanel, for example `sosmart.<yourdomain>`. Choose an empty website, not WordPress.
3. **PHP version:** SoSmart needs 8.3 or higher. Hostinger's help page says the chosen version applies to every website on the plan, so check that your other sites work on it before changing it.
4. **Create a database** in hPanel → Databases. Use a new database and a new user just for SoSmart. Note the full database name, full username, password and host.
5. **Turn on SSL** for the SoSmart address, and turn on Force HTTPS if hPanel shows the option.
6. **Turn on SSH:** Websites → Manage site → SSH Access → Enable. Note the IP, port and username shown there.
7. **Give the developer access.** Use Hostinger's account sharing instead of sending your own login. It covers *all* the websites on the plan, and so does SSH. If you don't want that, type the commands below yourself while the developer guides you.

Back up your other websites before starting.

---

## Part B: Developer, before the server

1. **Telegram bot:** use the existing SoSmart bot. Copy its token and username from the `.env` on your laptop. Once the website is live, don't link Telegram accounts on the laptop copy while students are linking on the website, because one copy can take the other's linking code. Alerts are not affected. If you need to link on both at the same time, create a second bot with @BotFather for the laptop.
2. **Email:** use the same Gmail account and app password that already send the OTP emails. Copy them from the `.env` on your laptop.
3. **Push the latest code** to the private GitHub repo.

---

## Part C: Put the code on the server

### 1. Log in

```bash
ssh -p <port> <username>@<ip>
```

### 2. Check PHP and Composer

```bash
php -v
composer2 --version
```

If `php -v` shows a version below 8.3, use the full path instead of `php` in every command below:

```bash
/opt/alt/php83/usr/bin/php -v
```

In that case, run Composer like this:

```bash
/opt/alt/php83/usr/bin/php /usr/local/bin/composer2 <command>
```

### 3. Let the server read the private repo

Create a key for this server only:

```bash
ssh-keygen -t ed25519 -f ~/.ssh/sosmart_deploy -N ""
cat ~/.ssh/sosmart_deploy.pub
```

Copy the line it prints. On GitHub, open the SoSmart repo → **Settings** → **Deploy keys** → **Add deploy key**, paste it, and leave **Allow write access** off.

### 4. Download the code beside `public_html`, not inside it

```bash
cd ~/domains/<sosmart-domain>
GIT_SSH_COMMAND="ssh -i ~/.ssh/sosmart_deploy" git clone git@github.com:zaqqwn/SoSmart.git sosmart
cd sosmart
git config core.sshCommand "ssh -i ~/.ssh/sosmart_deploy"
```

A subdomain may be in a different folder. hPanel's File Manager shows the exact path.

*If the clone is blocked:* on GitHub choose **Code → Download ZIP**, upload it with File Manager, extract it, and name the folder `sosmart`.

Don't use hPanel's Git deploy tool here. It deploys into `public_html` and deletes files that are not in the repo.

### 5. Install the packages

```bash
composer2 install --no-dev --optimize-autoloader
```

---

## Part D: Settings and database

### 1. Create `.env` on the server

```bash
nano .env
```

Paste this and fill in the values. Save with Ctrl+O, Enter, then Ctrl+X.

```ini
APP_NAME="SoSmart"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://<sosmart-domain>
APP_TIMEZONE=Asia/Kuala_Lumpur
APP_LOCALE=en
APP_FALLBACK_LOCALE=en

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=<database host from hPanel, usually localhost>
DB_PORT=3306
DB_DATABASE=<full database name>
DB_USERNAME=<full database username>
DB_PASSWORD="<database password>"

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=<gmail address>
MAIL_PASSWORD="<gmail app password>"
MAIL_FROM_ADDRESS=<gmail address>
MAIL_FROM_NAME="${APP_NAME}"

TELEGRAM_BOT_TOKEN=<bot token>
TELEGRAM_BOT_USERNAME=<bot username, without @>
TELEGRAM_REQUIRED=true
```

`APP_ENV` must be `production`. With `local`, the next step would add demo accounts whose password is written in the code.

### 2. Prepare the app

```bash
chmod 600 .env
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --force
```

The seed adds only the four categories. Keep a private copy of this `.env`, and don't change `APP_KEY` later.

### 3. Create the first administrator

Run `php artisan tinker`, then paste this with your own name, email and staff ID:

```php
$p = Str::random(16);
$u = App\Models\User::create(['userName' => 'Admin Name', 'userEmail' => 'admin@example.com', 'userPass' => $p]);
$u->role = 'admin'; $u->accountStatus = 'verified'; $u->userVerifiedAt = now(); $u->save();
$u->admin()->create(['staffID' => 'STAFF9']);
echo $p;
```

It prints the password once. Save it in a password manager, then type `exit`. The administrator logs in with the **staff ID**, not the email. The staff ID must not be exactly 10 digits, because that is read as a matric number.

---

## Part E: Make it public

### 1. Point the website at the `public` folder

Look inside `public_html` first. It should hold only Hostinger's default page.

```bash
cd ~/domains/<sosmart-domain>
ls -la public_html
mv public_html public_html_old
ln -s sosmart/public public_html
```

### 2. Link the uploaded photos

```bash
cd sosmart
ln -s ../storage/app/public public/storage
```

Use this instead of `php artisan storage:link`, because Hostinger may block the PHP function that command uses.

### 3. Speed up Laravel

```bash
php artisan optimize
```

Run this again after every change to `.env`.

### If the website shows 403 or 404

The server may not follow the `public_html` link. Undo it and use the fallback:

```bash
cd ~/domains/<sosmart-domain>
rm public_html
mv public_html_old public_html
mv sosmart public_html/sosmart
nano public_html/.htaccess
```

Put this in `.htaccess`, and delete the default page (`default.php` or `index.html`) if there is one:

```apache
RewriteEngine On
RewriteRule ^(.*)$ sosmart/public/$1 [L]
```

Then run `php artisan optimize` again inside `public_html/sosmart`. With this fallback, the `.env` check in Part F is essential.

---

## Part F: Check before sharing the link

- [ ] `https://<sosmart-domain>` opens with a padlock and the page has its colours and pictures.
- [ ] `https://<sosmart-domain>/.env` and `/sosmart/.env` do **not** show the settings. If either does, take the site offline and change every password and token in it.
- [ ] `https://<sosmart-domain>/no-such-page` shows a plain 404 page, with no code.
- [ ] The email test arrives: `php artisan sosmart:mail-test <your email>`
- [ ] A new student can register, receive the OTP, link Telegram and reach the marketplace.
- [ ] A seller can add an item with a photo, and the photo appears.
- [ ] A buyer can order and upload a receipt, and the seller gets a Telegram alert.
- [ ] The administrator can log in with the staff ID.
- [ ] The owner's other websites still work.

Use your own test accounts, and do not send real money.

---

## Part G: Updating and backing up

**Update** after pushing new code to GitHub:

```bash
cd ~/domains/<sosmart-domain>/sosmart
php artisan down
git pull
composer2 install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan up
```

**Back up** before every update, and weekly once students use it:

1. Export the SoSmart database with phpMyAdmin in hPanel.
2. Download the folder `sosmart/storage/app` (photos, QR codes and receipts).
3. Keep both somewhere private, because they contain personal data.

**Never run** `migrate:fresh` or `db:wipe` on the server. Both delete all the data.

---

## Part H: Common problems

| Problem | What to do |
|---|---|
| "500 Server Error" | Read the newest file in `sosmart/storage/logs`. Keep `APP_DEBUG=false`. |
| "No application encryption key" | Run `php artisan key:generate --force`, then `php artisan optimize`. |
| Database "Access denied" | Copy the full names from hPanel, including the prefix. Run `php artisan optimize` again. |
| OTP email does not arrive | Run the mail test above. If port 587 is blocked, use a Hostinger mailbox: host `smtp.hostinger.com`, port 587. |
| Photos are missing | Do Part E step 2 again. |
| Telegram linking fails | Check the token and username, and make sure nobody is linking on the laptop copy at the same time. |
| Links start with `http://` | Check `APP_URL` and turn on Force HTTPS. |
| Upload fails for a small photo | In hPanel's PHP settings, set `upload_max_filesize` to at least 8M and `post_max_size` to at least 10M. |
| "Migration failed" part-way | Copy the error to the developer. Only if the database is new and empty of real data, delete its tables in phpMyAdmin and run it again. |

---

## Personal data

If real students use the site, it stores names, matric numbers, emails, QR codes and payment receipts. Everyone with access to this hosting plan can read them. Before inviting students, add a short privacy notice, tell the project supervisor, and agree on the date the data will be deleted.

## Hostinger pages used

- [Connect with SSH](https://www.hostinger.com/support/1583245-how-to-connect-to-a-hosting-plan-via-ssh)
- [Use Composer](https://www.hostinger.com/support/5792078-how-to-use-composer-at-hostinger)
- [Change the PHP version](https://www.hostinger.com/support/1575755-how-to-change-the-php-version-of-your-hosting-plan)
- [Git deployment tool](https://www.hostinger.com/support/1583302-how-to-deploy-a-git-repository-in-hostinger)
