# DineQR
### Restaurant Management & QR Ordering Platform

DineQR is a Laravel-based restaurant management platform that digitizes
the dining experience and streamlines restaurant operations.

Customers scan table QR codes to browse digital menus and place orders.
Restaurant teams manage orders, kitchen operations, waiter workflows,
tables, customer requests, and billing through dedicated interfaces.

## Features

- QR-based table ordering and digital menus.
- Restaurant tables, products, categories, and modifiers.
- Kitchen display and order status management.
- Waiter ordering and order tracking.
- Customer service requests.
- Restaurant roles and permission-based access.
- Cashier billing and payment allocation.
- Full bill, equal split, selected items, quantity-based,
  and custom-amount payment workflows.
- Drive-through order workflow.
- Arabic and English interface support.

## Order Workflow

Customer QR / Waiter / Drive-through
        |
        v
   Order Creation
        |
        v
   Kitchen Display
        |
        v
Pending -> Accepted -> Preparing -> Ready
        |
        v
   Waiter Service
        |
        v
     Billing
## Employee Workspaces

Dedicated role-based workspaces for restaurant employees:

- Owner workspace.
- Manager workspace.
- Cashier workspace.
- Kitchen workspace.
- Waiter workspace.
- Employee order creation and status tracking.
- Kitchen-to-waiter order handoff.
- Customer service request assignment and resolution.
- Employee activity tracking through user-linked records.
## Technology Stack

- Backend: PHP 8.4, Laravel
- Database: MySQL
- Frontend: Blade, JavaScript, CSS
- Build tooling: Vite
- Testing: PHPUnit / Laravel test suite

## Architecture

The application follows Laravel MVC architecture and uses Eloquent ORM,
database migrations, middleware-based authorization, and service classes
to organize business workflows.

Main project directories:

- `app/Http/Controllers` - HTTP controllers.
- `app/Models` - Eloquent models.
- `app/Services` - Business logic.
- `app/Enums` - Roles and enumerations.
- `database/migrations` - Database schema.
- `resources/views` - Blade interfaces.
- `resources/js` - JavaScript assets.
- `resources/css` - Stylesheets.
- `routes` - Application routes.
- `tests` - Automated tests.
- `docs` - Technical documentation and project reports.

## Local Development Setup

Requirements:
- PHP 8.4+
- Composer
- MySQL
- Node.js and npm

1. Clone this repository.
2. Install dependencies: `composer install`
3. Create environment file: `cp .env.example .env`
4. Configure your database connection in `.env`.
5. Generate application key: `php artisan key:generate`
6. Run migrations: `php artisan migrate`
7. Install frontend dependencies: `npm install`
8. Build frontend assets: `npm run build`
9. Start the server: `php artisan serve`

## Testing

Run the automated test suite:

`php artisan test`

## Payment Disclaimer

The current project includes a local/demo card-payment simulation.
It does not represent a live bank-verified transaction or a production
payment gateway integration.

## Project Status

DineQR is under active development. Features and documentation may evolve.

## Security

Never commit `.env`, credentials, API keys, production database exports,
customer information, or other sensitive data.

## License

All rights reserved unless a license is explicitly added to this repository.
