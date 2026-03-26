# FreshCart - Grocery Online Shopping

A modern, animated grocery e-commerce website with user/admin authentication, cart system, GST calculation, and invoice generation.

## Setup

1. **Start WAMP** - Ensure Apache and MySQL are running.

2. **Run Setup** - Visit `http://localhost/demo/setup.php` in your browser once to create the database, tables, and seed data.

3. **Default Admin Login**
   - Email: `admin@grocery.com`
   - Password: `admin123`

## Features

- **Modern UI** - Dark theme with teal/amber accents, smooth animations
- **User & Admin Auth** - Login, register, role-based access
- **Quick Admin Add** - One-row form to add new products (name, price, category)
- **Product Search & Filter** - By name and category
- **Cart System** - Add/remove items, quantity controls
- **Checkout** - Subtotal + 18% GST, order stored in database
- **Invoice** - Order confirmation with print option

## File Structure

```
demo/
├── config.php      # DB connection, session, cart, flash, app logic (appGetProducts, appGetCategories)
├── setup.php       # One-time database setup (run first!)
├── index.php       # Main shop page (products + categories via PHP)
├── products.php    # All products with search/filter (PHP)
├── cart.php        # Cart page (session cart, update/remove forms)
├── add_to_cart.php # Add product to cart (GET id, redirect)
├── update_cart.php # Update quantity or remove item (POST)
├── checkout.php    # Checkout form (address, coupon, payment)
├── place_order.php # Place order (session cart, no JS)
├── order_success.php / view_invoice.php
├── login.php / register.php / logout.php
├── account.php     # Profile, orders, invoice links
├── admin.php       # Admin panel (add products)
├── api.php         # Optional API (setup.php does DB)
├── assets/
│   └── styles.css  # All styles (no JavaScript)
└── README.md
```

The app is **PHP-only**: no JavaScript. Product listing, search, category filter, cart, and checkout use server-side PHP and form POST/GET.

## Database

- **users** - Customers and admins
- **products** - Product catalog
- **orders** - Order headers (subtotal, GST, total)
- **order_items** - Order line items

GST is set at 18% and calculated at checkout.
