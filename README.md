# Tool Library Dashboard

A PHP and MySQL web app for a neighborhood tool library. Staff check tools out to members, mark them returned, log repairs and add donated tools. Managers also get two reports.

Written with plain PHP (PDO, prepared statements) and MySQL 8. No framework.

## What it does

- **Sign in** with two roles. Helpers run the desk. Managers can also retire tools and open the reports. Passwords are stored as bcrypt hashes.
- **Tools page** with search plus category and status filters. Status (available, on loan, retired) comes from the loan table at query time, so it can't drift out of sync.
- **Tool page** with check out, return, repair logging and the full loan history. Late returns show in red.
- **Repair cost report** totals cost per category, including categories with no repairs. Click a category to see each tool in it.
- **Monthly loans report** covers the last 12 months by category, with unique members and late returns.

## Database

Six tables: `staff`, `member`, `category`, `tool`, `loan`, `repair`. Foreign keys and CHECK constraints guard the data (a due date can't come before the checkout date, a cost can't be negative, a serial number belongs to one tool). `schema.sql` creates everything and loads sample data.

## Run it

```
mysql -u root -p < schema.sql
DB_USER=root DB_PASS=yourpassword php -S 127.0.0.1:8000
```

Open http://127.0.0.1:8000/login.php and sign in as `manager` / `demo123` or `helper` / `demo123`. `DB_DSN` sets a different host, port or database name.

## Test

With the server running on port 8765 against a fresh `schema.sql` load, `bash test.sh` signs in as both roles, opens every page and runs each action, including a SQL injection attempt in the search box.
