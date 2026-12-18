# Tunisie Telecom · Technical support portal

**[Live Demo](https://alaagaidi88.github.io/tunisie-telecom-reclamations/)** · Follow a sample incident from reporting to resolution. Demo data stays in this browser tab.

A French-language academic project for tracking network incidents from the first customer report to technician intervention and customer feedback. This independent demonstration uses synthetic records and has no connection to a live operator system.

**PHP 8.2 · PDO · MariaDB / MySQL · JavaScript**

![Administrator dashboard showing resolution metrics and workload for sample tickets](docs/screenshots/dashboard.png)

## Ticket lifecycle

| Role | Actions |
| --- | --- |
| Customer | Report a fault, attach a photo, follow status updates, confirm resolution and rate the service |
| Administrator | Set priority, manage staff, assign work and review response metrics |
| Technician | Accept or decline an intervention, record work, add photos and mark the fault resolved |

The application stores a status history and notifies customers when a ticket changes. The dashboard groups incidents by fault type and governorate and reports resolution and satisfaction metrics.

![French sign-in page](docs/screenshots/login.png)

### From report to resolution

```mermaid
flowchart LR
    A[Customer reports a fault] --> B[Admin assigns a technician]
    B --> C{Accepted?}
    C -->|No| B
    C -->|Yes| D[Technician records the intervention]
    D --> E[Technician marks it resolved]
    E --> F[Customer confirms and rates the service]
```

Explore the [customer report form](client/nouvelle_reclamation.php), [assignment logic](admin/reclamation_detail.php), [technician workflow](technicien/intervention_detail.php) and [database schema](sql/database.sql).

## Local setup

Use PHP 8.2 with PDO MySQL and a local MariaDB or MySQL server. XAMPP includes both. Run commands from the repository root.

1. Import [sql/database.sql](sql/database.sql) into a fresh development instance using phpMyAdmin or the MySQL client. The script creates `tt_reclamations` and its tables. It includes no accounts or real tickets.
2. Configure the application using environment variables. The defaults below target a local XAMPP installation. For a dedicated database user, grant access only to the application database.
3. Start the development server.

```sh
php -S 127.0.0.1:8133
```

Open [the portal](http://127.0.0.1:8133/login.php) and create a customer account.

| Variable | Local default |
| --- | --- |
| `TT_DB_HOST` | `127.0.0.1` |
| `TT_DB_PORT` | `3306` |
| `TT_DB_NAME` | `tt_reclamations` |
| `TT_DB_USER` | `root` |
| `TT_DB_PASS` | Empty |
| `TT_BASE_URL` | Site root. For a subdirectory use a path such as `/tunisie_telecom_app` |

### Create the first administrator

In another terminal with the same database settings, use PowerShell 7 to enter a private password of at least 12 characters. Replace the example address with your own local test address.

```powershell
$env:TT_ADMIN_PASSWORD = Read-Host "Local administrator password" -MaskInput
try { php tools/create-admin.php admin@example.test }
finally { Remove-Item Env:TT_ADMIN_PASSWORD }
```

The command runs only from the CLI. Create technician accounts from **Techniciens** in the administrator dashboard.

## Verify the workflow

1. Report an Internet outage from a customer account and note its reference.
2. As administrator, open that reference and assign an available technician.
3. As technician, accept the intervention, save a report and mark it resolved.
4. Confirm resolution as the customer and submit a rating. Check the history and dashboard for the closed ticket.

## Development notes

Shared session, form token and image validation helpers live in [includes/functions.php](includes/functions.php). Uploaded files are excluded from Git. Keep the upload directories writable by PHP. For an internet-facing deployment, use HTTPS, restrict direct access to uploaded files and configuration paths, and configure a production web server. The PHP development server is for local use only.
