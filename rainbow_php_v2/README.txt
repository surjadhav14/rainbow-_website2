==============================================
 RAINBOW ALUMINIUM SOLUTIONS — PHP FULL STACK
==============================================

REQUIREMENTS:
  - PHP 7.4+ (8.0+ recommended)
  - MySQL 5.7+ / MariaDB 10.3+
  - Apache with mod_rewrite (or Nginx)
  - A web server (XAMPP / WAMP / cPanel / VPS)

INSTALLATION STEPS:
  1. Upload all files to your web server's root folder (e.g. public_html/)
  2. Create a MySQL database (e.g. rainbow_aluminium)
  3. Edit includes/db.php — set DB_HOST, DB_USER, DB_PASS, DB_NAME
  4. Open in browser: http://yourdomain.com/includes/install.php
  5. ⚠️  DELETE includes/install.php after installation!
  6. Visit your website: http://yourdomain.com/
  7. Admin panel: http://yourdomain.com/admin/
     Default login: admin / rainbow123

FOLDER STRUCTURE:
  /                    → Public PHP pages (index, about, products, services, gallery, contact)
  /admin/              → Admin panel (login, dashboard, enquiries, products, services, gallery, settings)
  /api/                → Backend API endpoints (contact form, settings)
  /assets/css/         → Stylesheets
  /assets/js/          → JavaScript
  /assets/images/      → Static images (if any)
  /includes/           → Shared PHP (db.php, functions.php, install.php)
  /uploads/gallery/    → Uploaded gallery images (writable by server)

ADMIN PANEL FEATURES:
  ✅ Dashboard with live stats
  ✅ Enquiries — view, status update, email reply, CSV export, delete
  ✅ Products — full CRUD (add, edit, delete, sort, toggle active)
  ✅ Services — full CRUD
  ✅ Gallery — image management
  ✅ Settings — company info, social media, hero content, about text, map, password change
  ✅ Fully responsive — works on mobile, tablet, desktop

SECURITY NOTES:
  - Change default admin password immediately after install
  - Delete includes/install.php after first run
  - Set uploads/ folder permissions: chmod 755 uploads/
  - Use HTTPS in production
  - Keep PHP version updated

CONTACT FORM:
  - Submissions are saved to the database in real-time
  - Admin panel shows new enquiries immediately
  - Optional email notification: uncomment the mail() line in api/contact.php
  - Rate limited: max 3 submissions per IP per hour

CUSTOMIZATION:
  - Edit content via Admin Panel → Settings (no code needed)
  - Add/edit products and services via Admin Panel → Products / Services
  - Change colors: edit assets/css/style.css CSS variables in :root {}

==============================================
