# Service Booking Pro

A multi-step service booking wizard for WordPress — packages, extra services, discounts and dynamic forms, rendered from a single shortcode.

**Version:** 1.0.0 · **Requires:** WordPress 6.0+, PHP 7.4+ · **License:** GPL-2.0-or-later

---

## Overview

Service Booking Pro provides a professional multi-step booking wizard via the shortcode `[service_booking_pro]`. Visitors pick a service category, optionally choose a package, add extra services, and submit a request — with pricing recalculated over AJAX at each step.

## Features

- **Service categories** presented as tabs
- **Optional packages** per category
- **Extra services** with checkbox and quantity types
- **AJAX-powered pricing** with discount support
- **Dynamic form builder** for the final step
- **Email notifications** on submission
- **Admin submissions management** with CSV / Excel export
- **REST API** endpoints
- **RTL support** and mobile-responsive layout

## Architecture

Built as a strict-typed, autoloaded class architecture rather than a flat include list:

```
includes/
├── class-autoloader.php          PSR-style autoloading under the SBP\ namespace
├── class-plugin.php              Bootstrap and hook registration
├── class-activator.php           Activation routines
├── class-deactivator.php         Deactivation routines
├── database/
│   ├── class-installer.php       Table creation / migration
│   └── class-schema.php          Schema definition
├── repositories/
│   ├── class-booking-repository.php
│   └── class-catalog-repository.php
├── services/                     Asset handling and domain services
├── admin/
│   ├── class-admin.php
│   ├── class-bookings-list-table.php   Native WP_List_Table integration
│   ├── class-crud-handler.php
│   ├── class-exporter.php        CSV / Excel export
│   └── class-settings-saver.php
├── ajax/class-ajax-handler.php
├── api/class-rest-controller.php
├── frontend/class-frontend.php
└── security/class-security.php   Nonce, capability and sanitization layer
```

Data access goes through the repository classes, so SQL is isolated from presentation. All request handling passes through the security layer for nonce verification and capability checks.

## Installation

1. Upload the `service-booking-pro` folder to `/wp-content/plugins/`
2. Activate the plugin through the **Plugins** menu in WordPress
3. Configure settings under **Service Booking Pro → Settings**
4. Add `[service_booking_pro]` to any page

## Usage

```
[service_booking_pro]
```

## Author

**Mohammad Freihat** — WordPress developer, Amman, Jordan
[GitHub](https://github.com/freihat1993) · [LinkedIn](https://www.linkedin.com/in/mohammad-freihat-045261105)

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
