# Scriblez - E-commerce Website

**Tagline:** "Wear Your Story"

A complete e-commerce platform for streetwear clothing built with PHP, MySQL, Bootstrap 5, and modern web technologies.

## 🚀 Features

### Frontend (User Side)
- **Authentication System**
  - User signup/login/logout
  - Profile management with password change
  - Secure session management

- **Home Page**
  - Hero banner with "Scriblez — Wear Your Story" tagline
  - Featured categories: Hoodies, Tees, Oversized Fits
  - New arrivals and best sellers
  - Customer testimonials
  - Newsletter signup

- **Shop Page**
  - Grid layout (responsive design)
  - Advanced filters (Category, Size, Price, Color)
  - Search functionality
  - Pagination
  - Sort options (newest, price, name)

- **Product Detail Page**
  - Image gallery with thumbnails
  - Size and color selection
  - Add to cart/wishlist
  - Related products carousel
  - Product specifications and care instructions

- **Cart & Checkout**
  - Shopping cart with quantity controls
  - Price calculations with shipping
  - Secure checkout process
  - Multiple payment options (Razorpay, PayPal, COD)
  - Order confirmation

- **User Account**
  - Order history and tracking
  - Profile management
  - Wishlist functionality
  - Address management

- **Support Pages**
  - Contact form with FAQ
  - Comprehensive FAQ page
  - Size guide and care instructions

### Admin Dashboard
- **Secure Admin Authentication**
- **Dashboard with Analytics**
  - Sales statistics
  - Product management overview
  - Recent orders
  - Low stock alerts

- **Product Management**
  - Add/Edit/Delete products
  - Image upload and gallery management
  - Category management
  - Stock tracking
  - Featured products

- **Order Management**
  - View and update order status
  - Order details and customer information
  - Payment tracking
  - Shipping management

- **User Management**
  - View registered users
  - Order history per user
  - Customer analytics

## 🛠️ Tech Stack

- **Frontend:** HTML5, CSS3, Bootstrap 5, JavaScript
- **Backend:** PHP (OOP approach)
- **Database:** MySQL
- **Server:** XAMPP (Apache + MySQL)
- **Icons:** Font Awesome 6
- **Fonts:** Google Fonts (Poppins)

## 🎨 Design Features

- **Theme:** Minimal streetwear aesthetic
- **Color Scheme:** Black, White, Grey with Orange accent
- **Typography:** Poppins font family
- **Style:** High-contrast design with clean product cards
- **Responsive:** Mobile-first design approach

## 📦 Installation

### Prerequisites
- XAMPP (or similar LAMP/WAMP stack)
- PHP 7.4 or higher
- MySQL 5.7 or higher

### Setup Instructions

1. **Clone/Download the project**
   ```bash
   # Place the Scriblez folder in your XAMPP htdocs directory
   # Path should be: C:\xampp\htdocs\Scriblez
   ```

2. **Database Setup**
   - Start XAMPP (Apache + MySQL)
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Import the database:
     ```sql
     # Run the SQL file: database/scriblez.sql
     # This will create the database and sample data
     ```

3. **Configuration**
   - Database settings are in `config/database.php`
   - Site settings are in `config/config.php`
   - Default admin credentials:
     - Username: `admin`
     - Password: `password`

4. **File Permissions**
   - Ensure write permissions for upload directories:
     - `assets/images/uploads/`
     - `assets/images/products/`

5. **Access the Website**
   - Frontend: http://localhost/Scriblez
   - Admin Panel: http://localhost/Scriblez/admin/login.php

## 📁 Project Structure

```
Scriblez/
├── admin/                  # Admin panel
│   ├── includes/          # Admin header/footer
│   ├── dashboard.php      # Admin dashboard
│   ├── products.php       # Product management
│   ├── orders.php         # Order management
│   └── login.php          # Admin authentication
├── assets/                # Static assets
│   ├── css/              # Stylesheets
│   ├── js/               # JavaScript files
│   └── images/           # Images and uploads
├── auth/                  # Authentication pages
│   ├── login.php         # User login
│   ├── signup.php        # User registration
│   └── logout.php        # Logout handler
├── config/                # Configuration files
│   ├── database.php      # Database connection
│   └── config.php        # Site configuration
├── database/              # Database files
│   └── scriblez.sql      # Database schema and data
├── includes/              # Shared components
│   ├── header.php        # Site header
│   └── footer.php        # Site footer
├── index.php             # Homepage
├── shop.php              # Products listing
├── product.php           # Product details
├── cart.php              # Shopping cart
├── checkout.php          # Checkout process
├── profile.php           # User profile
├── orders.php            # User orders
├── wishlist.php          # User wishlist
├── contact.php           # Contact page
├── faq.php               # FAQ page
└── README.md             # This file
```

## 🔧 Key Features Implementation

### Security Features
- Password hashing with PHP's `password_hash()`
- SQL injection prevention with PDO prepared statements
- XSS protection with input sanitization
- CSRF protection for forms
- Session security

### Database Design
- Normalized database structure
- Foreign key relationships
- Indexes for performance
- JSON fields for flexible data (sizes, colors)

### Performance Optimizations
- Efficient database queries
- Image optimization
- Pagination for large datasets
- Lazy loading for images
- Minified CSS/JS

### User Experience
- Responsive design for all devices
- Intuitive navigation
- Real-time cart updates
- Form validation
- Loading states and feedback

## 🚀 Deployment

### For Production Deployment:

1. **Server Requirements**
   - PHP 7.4+ with extensions: PDO, MySQL, GD
   - MySQL 5.7+ or MariaDB
   - Apache with mod_rewrite enabled

2. **Security Considerations**
   - Change default admin credentials
   - Update database credentials
   - Enable HTTPS
   - Set proper file permissions
   - Configure error reporting for production

3. **Performance Optimization**
   - Enable PHP OPcache
   - Configure MySQL for production
   - Set up CDN for static assets
   - Enable Gzip compression

## 📝 Default Data

The database comes with sample data:
- 3 product categories (Hoodies, Tees, Oversized Fits)
- 3 sample products with images
- 1 admin user (admin/password)

## 🔮 Future Enhancements

- **Payment Gateway Integration**
  - Razorpay API integration
  - PayPal integration
  - Stripe support

- **Advanced Features**
  - Product reviews and ratings
  - Inventory management
  - Coupon/discount system
  - Email notifications
  - Social media integration

- **Analytics**
  - Google Analytics integration
  - Sales reporting
  - Customer behavior tracking

## 🐛 Known Issues

- Payment gateway integration is placeholder (needs API keys)
- Email functionality requires SMTP configuration
- Image upload needs proper validation and resizing

## 📞 Support

For support or questions:
- Email: info@scriblez.com
- Create an issue in the repository

## 📄 License

This project is open source and available under the MIT License.

---

**Scriblez** - Where fashion meets technology. Wear Your Story! 👕✨
