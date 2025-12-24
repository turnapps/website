# TurnApps Website (Original System)

This repository contains the source code for the official TurnApps website (`turnapps.f5.si`). 
The system has been completely rebuilt from scratch to be lightweight, secure, and optimized for the TurnEdit ecosystem.

## 🚀 Overview
- **Core:** Custom-built PHP System (No heavy frameworks)
- **Backend:** MariaDB 10.5 / PHP 8.4+
- **Security:** 2FA Login, getenv-based configuration, CSRF/XSS protection
- **Optimization:** Minimized database footprint and disk usage

> [!WARNING]
> **Official Domain:** `https://turnapps.f5.si`
> Beware of phishing sites like `turnapps.com`. This repository is the only official source for the TurnApps web system.

## 🛠 Tech Stack
- **Language:** PHP 8.4
- **Database:** MariaDB 10.5
- **Frontend:** HTML5, CSS3 (with `font-display: swap`), Bootstrap 5
- **Server:** Apache and Nginx

## 🔧 Setup & Installation
1. **Clone the repository:**
   ```bash
   git clone [https://github.com/turnapps/website.git](https://github.com/turnapps/website.git)
   ```
2. **Environment Variables:** Do **not** hardcode credentials. Create a `.htaccess` file in the root directory and set the following:
	```
	SetEnv TURNAPPS_DB_NAME "turnapps"
	SetEnv TURNAPPS_DB_USER "your_user"
	SetEnv TURNAPPS_DB_PASSWORD "your_password"
	```
3. **Database: ** Import the provided SQL schema (located in `turnapps.sql`) into your MariaDB instance.

## 📜 License
This project is licensed under the GPL License. See the LICENSE file for details.