# Tool Library Dashboard

> **This is not Georgia Tech course work.** It is a scrubbed, separate version of a team project from CS 6400, Database Systems Concepts and Design (Georgia Tech M.S. Analytics, Fall 2026). To follow the course's policies, the original project code is private and not posted anywhere.
>
> I made this version afterward with AI help. It solves a different problem with all-new code. It contains none of the course's code, data, schema, assignment text or starter template. Please don't use it as an answer to any Georgia Tech assignment.

A PHP and MySQL web app for a neighborhood tool library. Staff check tools out to members, mark them returned, log repairs and add donated tools. Managers also get two reports.

It follows the same process the course teaches (requirements, ER diagram, mapping to tables, SQL, then a PHP front end), applied to a new problem.

> **No live site yet.** The app needs PHP and MySQL hosting, which isn't set up. The screenshots below come from the app running locally with the sample data in `schema.sql`, and the Run it section shows how to start it yourself.

Plain PHP 8 (PDO with prepared statements) and MySQL 8. No framework.

![Tools page](docs/screenshots/tools.png)

## ER diagram

```mermaid
erDiagram
    STAFF ||--o{ TOOL : "adds"
    CATEGORY ||--o{ TOOL : "groups"
    TOOL ||--o{ LOAN : "is lent in"
    MEMBER ||--o{ LOAN : "borrows in"
    TOOL ||--o{ REPAIR : "gets"

    STAFF {
        varchar username PK
        varchar full_name
        varchar password_hash
        boolean is_manager
        date joined_on
    }
    CATEGORY {
        varchar name PK
    }
    TOOL {
        int tool_id PK
        varchar name
        varchar category FK
        varchar serial_no "optional, unique"
        date donated_on
        boolean retired
        varchar added_by FK
    }
    MEMBER {
        int member_id PK
        varchar full_name
        varchar email "unique"
        varchar phone
    }
    LOAN {
        int loan_id PK
        int tool_id FK
        int member_id FK
        date out_on
        date due_on
        date returned_on "null while out"
    }
    REPAIR {
        int repair_id PK
        int tool_id FK
        date repaired_on
        decimal cost
        varchar note
    }
```

## Database breakdown

### Entities

| Table | One row is | Key |
|---|---|---|
| `staff` | A person who runs the desk. `is_manager` splits the two roles. | `username` |
| `category` | A tool type (Power tools, Garden, ...). Its own table so the list is fixed and every tool points at a valid one. | `name` |
| `tool` | One physical tool. | `tool_id` (surrogate) |
| `member` | A neighbor who can borrow. | `member_id` (surrogate), `email` unique |
| `loan` | One checkout of one tool by one member. | `loan_id` (surrogate) |
| `repair` | One repair on one tool, with its cost. | `repair_id` (surrogate) |

### Relationships

- **Staff to tool, 1:N.** Each tool records who added it (`tool.added_by`).
- **Category to tool, 1:N.** Every tool has exactly one category.
- **Member and tool through loan, M:N.** A member borrows many tools over time and a tool goes out many times. `loan` is the associative entity, and it carries its own attributes (dates), so it gets its own key rather than a composite (tool, member) key. The same member can borrow the same tool twice.
- **Tool to repair, 1:N.** Repairs depend on a tool and mean nothing without one.

### Mapping decisions

- **Status is derived, not stored.** A tool is *on loan* if it has a loan with `returned_on IS NULL`, *retired* if `retired` is set, and *available* otherwise. Computing it in the query means a status column can't disagree with the loan table.
- **Overdue and late are derived too.** A loan is late if it came back after `due_on`, or is still out past it.
- **Optional serial number.** `serial_no` allows NULL (many donated tools have none) but is UNIQUE when present.
- **Constraints in the database, not only in PHP.** Foreign keys on every relationship, `CHECK (due_on >= out_on)`, `CHECK (returned_on IS NULL OR returned_on >= out_on)` and `CHECK (cost >= 0)`.

### Queries worth reading

- **Tools page** (`index.php`): `LEFT JOIN` to the open loan and its member, a `CASE` for status, and `HAVING` to filter on that computed status.
- **Repair cost report** (`report_repairs.php`): `category LEFT JOIN tool LEFT JOIN repair` with `COUNT(DISTINCT ...)` and `COALESCE(SUM(...), 0)`, so categories with no repairs still show at $0. Clicking a category runs a second grouped query per tool.
- **Monthly loans** (`report_monthly.php`): groups the last 12 months by `DATE_FORMAT(out_on, '%Y-%m')` and category, counts unique members, and sums a boolean late test.

## Screenshots

| Tool page | Repair cost report, Power tools opened |
|---|---|
| ![Tool page](docs/screenshots/tool-detail.png) | ![Repair report](docs/screenshots/repair-report.png) |
| **Monthly loans** | **Sign in** |
| ![Monthly loans](docs/screenshots/monthly-report.png) | ![Sign in](docs/screenshots/login.png) |

## What it does

- **Sign in** with two roles. Helpers run the desk. Managers can also retire tools and open the reports. Passwords are stored as bcrypt hashes, and every query uses bound parameters.
- **Tools page** with search plus category and status filters, and counts for tools in service, out on loan and overdue.
- **Tool page** with check out, return, repair logging and the full loan history. Late returns show in red.
- **Add a tool**, which rejects a serial number already used on another tool.

## Run it

```
mysql -u root -p < schema.sql
DB_USER=root DB_PASS=yourpassword php -S 127.0.0.1:8000
```

Open http://127.0.0.1:8000/login.php and sign in as `manager` / `demo123` or `helper` / `demo123`. `DB_DSN` sets a different host, port or database name.

## Test

With the server running on port 8765 against a fresh `schema.sql` load, `bash test.sh` signs in as both roles, opens every page and runs each action, including a SQL injection attempt in the search box.
