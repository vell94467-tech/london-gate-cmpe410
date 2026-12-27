# London Gate-KRD

CMPE 410 Advanced Web Programming coursework for a travel agency in Erbil. Customers can browse visa services, submit requests, and track references. Staff can follow up on requests, manage content, and record invoices and payments with role-based permissions.

London Gate staff can use the workspace to keep enquiry follow-up, customer invoices, and incoming payments in one place. Guests can check whether their application is being reviewed using the reference issued at submission.

[Coursework source repository](https://github.com/vell94467-tech/london-gate-cmpe410)

## Run the demo

Use PHP 8.2+, Composer 2, Node.js 22, and npm. The application needs a separate local database for the demo. Enable PHP's PDO SQLite, GD, mbstring, DOM, and XML extensions. Run these commands from the project root after cloning the team's repository or extracting this archive.

```powershell
Copy-Item .env.example .env
composer install
npm ci
php artisan key:generate
New-Item -ItemType File -Path database/database.sqlite
```

Set `SEED_ADMIN_PASSWORD` in `.env` to a local demo password of at least 12 characters. Run the following commands.

```powershell
php artisan migrate --seed
npm run build
php artisan serve
```

On macOS or Linux use `cp .env.example .env` and `touch database/database.sqlite` for the file steps. If the database already exists, keep it and run the migrations without creating the file again. Seeding adds missing demo accounts. To change an existing account password, use the workspace's user management.

Open [the public demo](http://127.0.0.1:8000/) or [staff login](http://127.0.0.1:8000/admin/login.php). Each seeded account uses the local password from `SEED_ADMIN_PASSWORD`.

| Username | Role | Example access |
| --- | --- | --- |
| `admin` | Super admin | Workspace settings, website and banner editing, and accounting |
| `demo-employee` | Employee | Visa inquiry follow-up, AI travel checklist, sales and receipts |
| `demo-viewer` | Viewer | Read-only workspace access |

The seeder also adds fake customers, invoices, payments, catalogue examples and an inquiry with reference `REF-DEMO-LG-001`. Seed data is enabled only for local SQLite with a configured password. The bundled catalogue is synthetic.

## AI travel checklist

Set `OPENAI_API_KEY` in the local server's `.env` to enable generation. `OPENAI_MODEL` defaults to `gpt-4.1-mini`. Open **AI travel checklist** from the staff workspace. The Laravel endpoint sends the selected destination and trip purpose to the OpenAI Responses API. The response is displayed as an escaped draft for staff verification. [OpenAI API quickstart](https://developers.openai.com/api/docs/quickstart)

## Architecture and testing

- [ERD and model relationships](ERD.md)
- [AI use and code reviews](AI_LOG.md)
- [Client evidence and demo preparation](COURSEWORK.md)
- The public site and most of the staff UI use Vue/Inertia. The AI checklist uses a responsive Blade layout and reusable select component. Some original travel flows run through the legacy bridge.

```sh
php artisan test --no-ansi
npm run build
```

The PHPUnit suite covers login, roles, requests, tracking, content, accounting, seeded relationships, and the AI integration with a fake provider.

## Contributors and client records

Team member names, individual contributions, and the client interview and feedback still need confirmation. See [coursework evidence and demo notes](COURSEWORK.md).
