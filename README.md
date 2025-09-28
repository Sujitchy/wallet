# SwiftPay (Paytm-like Demo)

A Paytm-like wallet web app built with PHP (XAMPP), Tailwind CSS, and vanilla JavaScript.

Features:
- User registration and login with hashed passwords
- Wallet for each user with unique address (UUID)
- Send money between wallets with transactional updates
- Receive via QR code (QR generation)
- Mobile-friendly QR scanner (camera) to scan wallet QR and prefill recipient
- Recent transactions list
- CSRF protection for all state-changing actions

## Requirements
- XAMPP on Windows (Apache + MySQL)
- PHP 8+ recommended

## Setup
1. Copy the `wallet/` folder into your XAMPP htdocs if not already present:
   - Path should be: `c:\xampp\htdocs\wallet`

2. Start Apache and MySQL from XAMPP Control Panel.

3. Create the database schema:
   - Open phpMyAdmin at http://localhost/phpmyadmin
   - Create database by importing `c:\xampp\htdocs\wallet\database.sql`

4. Configure database (optional):
   - Default connection is in `inc/config.php` pointing to `wallet_db` with user `root` and blank password (XAMPP default).
   - If your MySQL credentials differ, edit `inc/config.php` accordingly.

5. Open the app at:
   - http://localhost/wallet/

## Usage
- Create an account via Register.
- After login, you will see your wallet balance and address.
- Use "Add ₹1000 Demo" to credit test funds to your wallet.
- To test sending:
  - Option A: Register a second account in a different browser or Incognito window and copy its wallet address.
  - Option B: From account B, display the QR on Dashboard. From account A, go to Scan & Pay and scan the QR to prefill recipient. Then enter an amount and send.
- Recent transactions appear on the dashboard.

## Code Structure
```
wallet/
├─ api/
│  ├─ add_funds.php         # Demo funds endpoint (CSRF-protected)
│  ├─ send.php              # Send payment (atomic updates, insert transaction)
│  └─ transactions.php      # Recent transactions for logged-in user
├─ inc/
│  ├─ auth.php              # Auth helpers: login, logout, register, current_user, user_wallet
│  ├─ config.php            # App + DB config
│  ├─ csrf.php              # CSRF utilities
│  ├─ db.php                # PDO connection
│  ├─ session.php           # Session bootstrap
│  └─ utils.php             # Helpers (base_url, redirect, json_response, uuid, etc.)
├─ partials/
│  ├─ footer.php            # Footer + scripts (Tailwind CDN, QR libs)
│  └─ header.php            # Head + top navigation
├─ database.sql             # SQL schema for users, wallets, transactions
├─ dashboard.php            # Authenticated home: balance, send/receive, QR
├─ index.php                # Landing page
├─ login.php                # Login form
├─ logout.php               # Logout endpoint
├─ register.php             # Registration form
└─ scan.php                 # QR scanner page (html5-qrcode)
```

## Notes
- This is a demo project. It does not integrate real bank accounts or UPI; balances are internal.
- For HTTPS camera permissions on some browsers, run via localhost (usually allowed) or set up HTTPS locally.
- Tailwind is used via CDN. For production, consider a build step and CSP.
- Always keep `inc/config.php` secrets safe in real apps.

## Troubleshooting
- If you see "Database connection failed":
  - Ensure MySQL is running and the `wallet_db` database exists.
  - Check `inc/config.php` credentials.
- If the camera does not start on `scan.php`:
  - Ensure the browser has camera permissions.
  - Try a different browser.
- If CSRF errors appear:
  - Refresh the page and try again to get a fresh token.
