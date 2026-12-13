# 🚪 IDoor API

The backend (REST API) for **iDoor**, a smart door lock that opens with an Android phone over **NFC**. It stores users, door devices (*alat*) and who may open which door, checks every unlock attempt, and keeps an access history. Each door's key is protected with the **Blowfish** cipher, and the API can also measure the cipher's **avalanche effect**.

The Android app that talks to this API is [IDoor-Mobile](https://github.com/Rafli1709/IDoor-Mobile).

---

## 🔐 How an unlock works

1. Each door device has an IMEI and a secret key. When an admin adds a device, the API encrypts the secret key with Blowfish, using the IMEI as the cipher key, and saves the result as the device's password.
2. The door's NFC tag carries the device IMEI, that encrypted password and the door status.
3. The user taps their phone on the tag. The iDoor app reads it and sends it to `POST /api/history-akses` together with the user ID and the phone's ID and model.
4. The API decrypts the password and looks for a device whose secret key matches **and** that the user owns or was given access to.
5. The attempt is saved in the access history as **Berhasil** (success) or **Gagal** (failed), and the result is sent back to the phone, which writes it back to the tag.

## ✨ Features

- **Accounts:** register, log in and log out with a Laravel Sanctum token. There are two roles, `admin` and `user`.
- **Users** (`/api/user`): list, add, view, edit and delete users.
- **Devices** (`/api/alat`): list, add, view, edit and delete door devices, each with an owner.
- **Access rights** (`/api/hak-akses`): a device owner can share a door with another user, with an optional end time (`batas_waktu`), and can remove that access again. Note that the unlock check does not compare the end time yet.
- **Access history** (`/api/history-akses`): every unlock attempt with time, door status, result and the phone used.
- **Profile** (`/api/profile`): view and update name, username, email, phone, gender, date of birth and address.
- **Avalanche effect** (`/api/avalanche-effect`): encrypts the secret keys of up to 10 devices and saves how many output bits change, as a percentage, to test the strength of the cipher.

## 📡 API endpoints

All endpoints start with `/api`. Send `Accept: application/json`. Endpoints marked 🔒 need the header `Authorization: Bearer <token>`, using the token you get from login or register.

| Method | Endpoint | What it does |
| --- | --- | --- |
| POST | `/register` | Create a `user` account. Body: `name`, `username`, `email`, `password`, `password_confirmation`. Returns the user and a token. |
| POST | `/login` | Body: `email`, `password`. Returns the user and a token. |
| GET, POST | 🔒 `/user` | List users, or add one (same body as register). |
| GET, PUT, DELETE | 🔒 `/user/{id}` | View, edit or delete a user. |
| GET, POST | 🔒 `/alat` | List devices, or add one. Body: `user_id`, `nama`, `secret_key`, `imei`. |
| GET, PUT, DELETE | 🔒 `/alat/{id}` | View, edit (`nama`, `user_id`) or delete a device. |
| GET | 🔒 `/hak-akses/{user_id}` | Devices a user owns or was given, with totals. |
| POST | 🔒 `/hak-akses` | Share a device. Body: `user_id`, `alat_id`, optional `batas_waktu` (`YYYY-MM-DD HH:MM:SS`). |
| GET | 🔒 `/hak-akses/{alat_id}/show` | Who has access to a device. |
| DELETE | 🔒 `/hak-akses/{id}` | Remove a shared access. |
| GET | 🔒 `/history-akses/{user_id}` | Access history for a user's own devices and own attempts. |
| POST | 🔒 `/history-akses` | Check an unlock attempt. Body: `user_id`, `imei_alat`, `password`, `status_pintu`, `imei_akses`, `device_model`. |
| GET, PUT | 🔒 `/profile/{id}` | View or update a profile. |
| GET, POST | 🔒 `/avalanche-effect` | View the results, or calculate them again. |

## 🧰 Tech stack

- **Backend:** PHP 8.1+, Laravel 10, Laravel Sanctum (API tokens)
- **Database:** MySQL or MariaDB
- **Encryption:** Blowfish written in pure Python (`public/scripts/blowfish.py`), called by Laravel through `encrypt.py`, `decrypt.py` and `avalance_effect.py`. It needs Python 3 but no extra Python packages.

## 📁 Where things are

```
app/Http/Controllers/     API endpoints (AlatController, HakAksesController, HistoryAksesController, ...)
app/Helpers/Utils.php     Runs the Python encrypt, decrypt and avalanche scripts
app/Models/               User, Profile, Alat, HakAkses, HistoryAkses, AvalancheEffect
database/migrations/      Database tables
database/seeders/DataSeeder.php   Sample admin, users and devices
public/scripts/           Blowfish and its helper scripts (the "scripts - Copy" folder is an old copy and is not used)
routes/api.php            Endpoints that need a token
routes/guest.php          Register, login and password endpoints
```

---

## 🚀 Run it on your own computer

These steps work on Windows, macOS and Linux. Run each command in a terminal from the project folder.

### 1. Install the tools you need

| Tool | Version | How to check |
| --- | --- | --- |
| PHP | 8.1 or newer, with the `pdo_mysql`, `mbstring`, `openssl` and `xml` extensions | `php -v` |
| Composer | 2.x | `composer -V` |
| MySQL or MariaDB | any recent version | |
| Python | 3.x | `python --version` |
| Git | any | `git --version` |

On Windows, [Laragon](https://laragon.org) or [XAMPP](https://www.apachefriends.org) gives you PHP and MySQL in one install.

> The API runs the command `python`. If your computer only has `python3` (common on macOS and Linux), make `python` point to Python 3, or change `python` to `python3` in `app/Helpers/Utils.php`.

### 2. Get the code

Pick one:

- **Clone:** `git clone https://github.com/Rafli1709/IDoor-API.git` and then `cd IDoor-API`
- **Fork:** press **Fork** on GitHub, then clone your own copy with the same command, using your username.
- **Download:** on GitHub press **Code → Download ZIP**, unzip it and open a terminal in that folder.

### 3. Install the PHP packages

```bash
composer install
```

### 4. Create the settings file

```bash
cp .env.example .env
php artisan key:generate
```

On Windows Command Prompt use `copy .env.example .env` instead of `cp`.

Open `.env` and set the database values to match your MySQL server:

```
DB_DATABASE=idoor
DB_USERNAME=
DB_PASSWORD=
```

You can choose any database name. With Laragon or XAMPP the username is usually `root` with an empty password.

### 5. Create the database

1. Create an empty database with the name you put in `DB_DATABASE`.
2. Create the tables:

```bash
php artisan migrate
```

3. *(Optional)* add sample data: one admin, one user plus ten extra users, and some devices with shared access.

```bash
php artisan db:seed --class=DataSeeder
```

The seeder encrypts the device keys with Python, so step 1's Python must work before you run it. The sample accounts and their password are in `database/seeders/DataSeeder.php`.

### 6. Start the API

To use it only from this computer:

```bash
php artisan serve
```

To reach it from your phone on the same Wi-Fi network (needed for the iDoor app):

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Then the API address is `http://<your-computer-ip>:8000/api/`. Find your computer's IP with `ipconfig` (Windows) or `ifconfig` / `ip addr` (macOS and Linux).

### 7. Check that it works

Open http://127.0.0.1:8000 in your browser. You should see the Laravel version as JSON. Then try logging in with a tool like Postman:

```
POST http://127.0.0.1:8000/api/login
Accept: application/json
Body (JSON): { "email": "...", "password": "..." }
```

---

## 🛠️ Common problems

- **"No application encryption key has been specified"**: run `php artisan key:generate`.
- **Adding a device or seeding fails, or the password column stays empty**: Python is not installed or `python` is not on your PATH. Run `python public/scripts/encrypt.py hello 123456789` to check.
- **Every response is an HTML page instead of JSON**: add the header `Accept: application/json`.
- **The phone cannot reach the API**: start the server with `--host=0.0.0.0`, use your computer's IP instead of `127.0.0.1`, keep both on the same network, and allow port 8000 in your firewall.
