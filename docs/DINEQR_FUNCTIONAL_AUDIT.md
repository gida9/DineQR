# DineQR Functional Audit

## Authentication

- `app/Http/Controllers/Auth/AuthController.php`
- `app/Http/Controllers/Controller.php`
- `app/Http/Controllers/Restaurant/AdministrationController.php`
- `app/Http/Controllers/Restaurant/BillingController.php`
- `app/Http/Controllers/Restaurant/CustomerOrderController.php`
- `app/Http/Controllers/Restaurant/DriveThruController.php`
- `app/Http/Controllers/Restaurant/MenuBuilderController.php`
- `app/Http/Controllers/Restaurant/MenuController.php`
- `app/Http/Controllers/Restaurant/OperationsController.php`
- `app/Http/Controllers/Restaurant/OrderManagementController.php`
- `app/Http/Controllers/Restaurant/PortalController.php`
- `app/Http/Controllers/Restaurant/ReservationController.php`
- `app/Http/Controllers/Restaurant/SharedBillController.php`
- `app/Http/Controllers/Restaurant/StationController.php`
- `app/Http/Controllers/Restaurant/TableController.php`
- `app/Http/Controllers/Restaurant/TableQrController.php`
- `app/Http/Controllers/Restaurant/VehicleBillingController.php`

## Services

- `app/Services/Restaurant/BillingService.php`
- `app/Services/Restaurant/OrderService.php`
- `app/Services/Restaurant/RestaurantContext.php`
- `app/Services/Restaurant/VehicleBillingService.php`

## Restaurant Models

- `app/Models/Restaurant/QrDriveThruToken.php`
- `app/Models/Restaurant/QrKitchenToken.php`
- `app/Models/Restaurant/QrMenuCategory.php`
- `app/Models/Restaurant/QrOrder.php`
- `app/Models/Restaurant/QrOrderItem.php`
- `app/Models/Restaurant/QrOrderSplit.php`
- `app/Models/Restaurant/QrOrderStatusHistory.php`
- `app/Models/Restaurant/QrPayment.php`
- `app/Models/Restaurant/QrProduct.php`
- `app/Models/Restaurant/QrRestaurant.php`
- `app/Models/Restaurant/QrRestaurantUser.php`
- `app/Models/Restaurant/QrTable.php`
- `app/Models/Restaurant/QrTableSession.php`
- `app/Models/Restaurant/QrThemeSetting.php`
- `app/Models/Restaurant/QrToken.php`
- `app/Models/Restaurant/WaiterLink.php`

## Routes

- `routes/administration.php`
- `routes/billing.php`
- `routes/console.php`
- `routes/customer-ordering.php`
- `routes/design-preview.php`
- `routes/dineqr.php`
- `routes/drive-thru.php`
- `routes/live-operations.php`
- `routes/menu-builder.php`
- `routes/reservations.php`
- `routes/restaurant-management.php`
- `routes/secure-billing.php`
- `routes/stations.php`
- `routes/vehicle-billing.php`
- `routes/web.php`

## Migrations

- `database/migrations/0001_01_01_000000_create_users_table.php`
- `database/migrations/0001_01_01_000001_create_cache_table.php`
- `database/migrations/0001_01_01_000002_create_jobs_table.php`
- `database/migrations/2026_12_08_160000_create_dineqr_restaurant_core.php`
- `database/migrations/2026_12_08_170000_create_dineqr_orders_core.php`
- `database/migrations/2026_12_08_180000_create_dineqr_payments_core.php`
- `database/migrations/2026_12_08_190000_add_menu_publication_to_qr_restaurants.php`
- `database/migrations/2026_12_08_200000_add_table_reservations.php`

## Seeders

- `database/seeders/DatabaseSeeder.php`

## Views

- `resources/views/administration/settings.blade.php`
- `resources/views/administration/staff.blade.php`
- `resources/views/auth/login.blade.php`
- `resources/views/auth/register.blade.php`
- `resources/views/billing/history.blade.php`
- `resources/views/billing/index.blade.php`
- `resources/views/billing/show.blade.php`
- `resources/views/billing/vehicle.blade.php`
- `resources/views/billing/vehicles.blade.php`
- `resources/views/components/dineqr/cart-review.blade.php`
- `resources/views/components/dineqr/customer-theme.blade.php`
- `resources/views/components/dineqr/icon.blade.php`
- `resources/views/components/dineqr/order-progress.blade.php`
- `resources/views/components/dineqr/product-image.blade.php`
- `resources/views/components/dineqr/restaurant-brand.blade.php`
- `resources/views/components/dineqr/table-illustration.blade.php`
- `resources/views/customer/bill.blade.php`
- `resources/views/customer/design-preview.blade.php`
- `resources/views/customer/digital-menu.blade.php`
- `resources/views/customer/landing.blade.php`
- `resources/views/customer/order-status.blade.php`
- `resources/views/customer/shared-bill.blade.php`
- `resources/views/customer/table-menu.blade.php`
- `resources/views/dashboard/index.blade.php`
- `resources/views/drive-thru/index.blade.php`
- `resources/views/drive-thru/menu.blade.php`
- `resources/views/layouts/dineqr.blade.php`
- `resources/views/layouts/station.blade.php`
- `resources/views/layouts/workspace.blade.php`
- `resources/views/menu/builder.blade.php`
- `resources/views/menu/index.blade.php`
- `resources/views/menu/product-fields.blade.php`
- `resources/views/operations/index.blade.php`
- `resources/views/operations/reports.blade.php`
- `resources/views/operations/show.blade.php`
- `resources/views/restaurant/partials/sidebar.blade.php`
- `resources/views/restaurant/reservations.blade.php`
- `resources/views/restaurant/select.blade.php`
- `resources/views/restaurant/tables.blade.php`
- `resources/views/stations/kitchen-feed.blade.php`
- `resources/views/stations/kitchen.blade.php`
- `resources/views/stations/login.blade.php`
- `resources/views/stations/manage.blade.php`
- `resources/views/stations/waiter-orders.blade.php`
- `resources/views/stations/waiter.blade.php`
- `resources/views/welcome.blade.php`

## CSS

- `public/css/dineqr/administration.css`
- `public/css/dineqr/auth.css`
- `public/css/dineqr/billing.css`
- `public/css/dineqr/completion-theme.css`
- `public/css/dineqr/customer-menu.css`
- `public/css/dineqr/customer-ordering.css`
- `public/css/dineqr/drive-thru.css`
- `public/css/dineqr/restaurant-brand.css`
- `public/css/dineqr/shared-bill.css`
- `public/css/dineqr/stations.css`
- `public/css/dineqr/workspace.css`

## JavaScript

- `public/js/dineqr/billing.js`
- `public/js/dineqr/builder-journey.js`
- `public/js/dineqr/cart-review.js`
- `public/js/dineqr/completion-theme.js`
- `public/js/dineqr/customer-menu.js`
- `public/js/dineqr/customer-ordering.js`
- `public/js/dineqr/customer-tracking.js`
- `public/js/dineqr/design-preview.js`
- `public/js/dineqr/menu-builder.js`
- `public/js/dineqr/product-image-preview.js`
- `public/js/dineqr/shared-bill.js`
- `public/js/dineqr/station-feed.js`
- `public/js/dineqr/waiter-live.js`

## Tests

- `tests/Feature/AuthenticationFlowTest.php`
- `tests/Feature/ExampleTest.php`
- `tests/Feature/JourneyPreviewTest.php`
- `tests/Feature/MenuPublishingTest.php`
- `tests/Feature/RestaurantAuthorizationTest.php`
- `tests/Feature/RestaurantManagementTest.php`
- `tests/Feature/SecureTableBillingTest.php`
- `tests/Feature/StationSecurityTest.php`
- `tests/Feature/VehicleBillingTest.php`
- `tests/TestCase.php`
- `tests/Unit/ExampleTest.php`

## Feature file inventory

- QR entry and ordering: SOURCE PRESENT
- Kitchen and waiter: SOURCE PRESENT
- Billing: SOURCE PRESENT
- Fixed split billing: MISSING
- Drive-Thru: SOURCE PRESENT
- Vehicle billing: SOURCE PRESENT
- Shared customer bill: SOURCE PRESENT
- Customer theme: SOURCE PRESENT
- Customer journey preview: SOURCE PRESENT
- Cart review: SOURCE PRESENT

Source inventory is not a functional certification.

## Inline style audit

- `resources/views/welcome.blade.php:15`
