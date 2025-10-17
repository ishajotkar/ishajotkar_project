Modern Lights - Full e-commerce demo (PHP + MySQL) - Ready to run on XAMPP
-----------------------------------------------------------------------
Included:
- index.php, products.php, product.php, cart.php, add_to_cart.php, checkout.php
- job.php, submit_job.php, submit_enquiry.php
- admin/ (login, dashboard, products, orders, enquiries, jobs, logout)
- config.php (creates DB/tables on first load)
- init_db.sql (manual import option)
- assets/styles.css, assets/images/*
- Admin credentials: username=admin password=admin123

How to run:
1) Install XAMPP, start Apache & MySQL.
2) Copy the folder 'modern_lights_full' into C:\xampp\htdocs\
3) Visit http://localhost/modern_lights_full/index.php
4) The config will create DB & tables automatically. If needed, import init_db.sql via phpMyAdmin.
5) Login to admin at http://localhost/modern_lights_full/admin/login.php (admin/admin123)

Security notes:
- This is a student project template. For production:
  - Use CSRF tokens, input validation, HTTPS, and stronger auth.
  - Use file uploads for images and restrict file types.
  - Sanitize all outputs and use prepared statements (already used in many places).


Updated: Added categories.php, contact.php, gallery.php, bulk_orders.php, faq.php, notices and testimonials admin management, price_list.pdf (assets/price_lis