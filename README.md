# InternConnect - Internship Portal with Reviews

A comprehensive web-based internship portal that connects students with companies, featuring an integrated review system for completed internships. Built with PHP, MySQL, and modern frontend technologies.

## 🌟 Features

### For Students
- **Profile Management**: Complete student profiles with university, degree, skills, and resume upload
- **Internship Discovery**: Advanced search and filtering system with smart recommendations
- **Application Tracking**: Real-time application status tracking and management
- **Review System**: Submit detailed reviews and tips after internship completion
- **Saved Internships**: Bookmark interesting opportunities for later

### For Companies
- **Company Profiles**: Verified company profiles with branding and detailed information
- **Internship Posting**: Comprehensive internship posting with rich descriptions
- **Application Management**: Review, filter, and manage student applications
- **Review Monitoring**: Monitor and respond to student reviews and feedback
- **Analytics**: Track internship performance and application metrics

### For Administrators
- **User Management**: Manage student and company accounts with verification
- **Content Moderation**: Approve internships and moderate reviews for quality
- **System Analytics**: Platform-wide statistics and performance monitoring
- **Security Oversight**: User activity logging and security monitoring

## 🏗️ Architecture

### Three-Tier Architecture
```
┌─────────────────────────────────┐
│        Presentation Layer       │
│  (HTML/CSS/JavaScript)          │
│  - Student Interface            │
│  - Company Interface            │
│  - Admin Interface              │
└─────────────────────────────────┘
┌─────────────────────────────────┐
│        Application Layer        │
│        (PHP Backend)            │
│  - Authentication System        │
│  - Business Logic              │
│  - API Endpoints               │
│  - Review Management           │
└─────────────────────────────────┘
┌─────────────────────────────────┐
│          Data Layer             │
│        (MySQL Database)         │
│  - 7 Core Tables               │
│  - Relationships & Constraints  │
│  - Full-text Search            │
└─────────────────────────────────┘
```

## 📁 Project Structure

```
internship-portal/
├── 📄 index.php                 # Homepage
├── 📄 login.php                 # Login page
├── 📄 register.php              # Registration page
├── 📄 config.php                # Configuration settings
├── 📄 database.sql              # Database schema
├── 📄 README.md                 # This file
│
├── 📁 includes/                 # PHP includes
│   ├── 📄 auth.php             # Authentication class
│   ├── 📄 db_connect.php       # Database connection
│   ├── 📄 functions.php        # Utility functions
│   └── 📄 session.php          # Session management
│
├── 📁 api/                     # API endpoints
│   ├── 📄 login.php           # Login API
│   ├── 📄 register.php        # Registration API
│   ├── 📄 logout.php          # Logout API
│   ├── 📄 internships.php     # Internship operations
│   ├── 📄 applications.php    # Application operations
│   ├── 📄 reviews.php         # Review operations
│   └── 📄 users.php           # User management
│
├── 📁 css/                    # Stylesheets
│   ├── 📄 global.css          # Global styles & design system
│   ├── 📄 index.css           # Homepage styles
│   ├── 📄 login.css           # Login page styles
│   ├── 📄 register.css        # Registration styles
│   ├── 📄 student-dashboard.css # Student dashboard
│   ├── 📄 company-dashboard.css # Company dashboard
│   ├── 📄 admin-dashboard.css   # Admin dashboard
│   ├── 📄 internships.css       # Internship pages
│   ├── 📄 applications.css      # Application pages
│   ├── 📄 reviews.css          # Review pages
│   └── 📄 profile.css          # Profile pages
│
├── 📁 student/                # Student pages
│   ├── 📄 dashboard.php       # Student dashboard
│   ├── 📄 internships.php     # Browse internships
│   ├── 📄 applications.php    # My applications
│   ├── 📄 reviews.php         # Submit reviews
│   └── 📄 profile.php         # Student profile
│
├── 📁 company/                # Company pages
│   ├── 📄 dashboard.php       # Company dashboard
│   ├── 📄 post-internship.php # Post new internships
│   ├── 📄 manage-applications.php # Application management
│   ├── 📄 view-reviews.php    # View reviews
│   └── 📄 profile.php         # Company profile
│
├── 📁 admin/                  # Admin pages
│   ├── 📄 dashboard.php       # Admin dashboard
│   ├── 📄 approve-internships.php # Internship approval
│   ├── 📄 manage-users.php    # User management
│   └── 📄 moderate-reviews.php # Review moderation
│
├── 📁 assets/                 # Static assets
│   ├── 📁 js/                 # JavaScript files
│   │   ├── 📄 main.js         # Core functionality
│   │   ├── 📄 dashboard.js    # Dashboard specific
│   │   └── 📄 forms.js        # Form enhancements
│   └── 📁 images/             # Images and icons
│
└── 📁 uploads/                # File uploads
    ├── 📁 resumes/            # Student resumes
    ├── 📁 company-logos/      # Company logos
    └── 📁 profiles/           # Profile images
```

## 🗄️ Database Schema

### Core Tables (7 tables, 68+ columns)

1. **users** - Central authentication and user data
2. **student_profiles** - Extended student information
3. **company_profiles** - Company details and verification
4. **internships** - Internship opportunities
5. **applications** - Student applications tracking
6. **reviews** - Multi-dimensional review system
7. **admin_logs** - System activity monitoring

### Key Relationships
- Users have role-specific profiles (1:1)
- Companies post internships (1:N)
- Students apply to internships (M:N through applications)
- Students review completed internships (1:N)

## 🚀 Installation & Setup

### Prerequisites
- PHP 8.0 or higher
- MySQL 8.0 or higher
- Web server (Apache/Nginx)
- Composer (optional, for dependencies)

### Step 1: Clone or Download
```bash
# Clone the repository
git clone <repository-url>
cd internship-portal

# Or download and extract the ZIP file
```

### Step 2: Database Setup
```sql
-- Create database and import schema
CREATE DATABASE internship_portal;
USE internship_portal;
SOURCE database.sql;
```

### Step 3: Configuration
```php
// Edit config.php with your settings
define('DB_HOST', 'localhost');
define('DB_NAME', 'internship_portal');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');

define('SITE_URL', 'http://localhost/internship-portal');
define('SITE_EMAIL', 'your-email@domain.com');
```

### Step 4: File Permissions
```bash
# Set proper permissions for upload directories
chmod 755 uploads/
chmod 755 uploads/resumes/
chmod 755 uploads/company-logos/
chmod 755 uploads/profiles/
chmod 755 logs/

# Ensure web server can write to these directories
chown -R www-data:www-data uploads/
chown -R www-data:www-data logs/
```

### Step 5: Web Server Configuration

#### Apache (.htaccess)
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^api/(.*)$ api/$1.php [L]

# Security headers
Header always set X-Frame-Options DENY
Header always set X-Content-Type-Options nosniff
Header always set X-XSS-Protection "1; mode=block"
```

#### Nginx
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location /api/ {
    try_files $uri $uri.php /index.php?$query_string;
}

location ~ /uploads/.*\.php$ {
    deny all;
}
```

## 🎨 Design System

### Color Scheme
- **Primary**: Indigo (#6366f1) - Main brand color
- **Secondary**: Emerald (#10b981) - Success and accent
- **Accent**: Amber (#f59e0b) - Highlights and warnings
- **Neutrals**: Gray scale from #f9fafb to #111827

### Typography
- **Font Family**: Inter, system fonts
- **Scale**: 12px to 48px with consistent scaling
- **Weights**: 300-800 range

### Components
- **Cards**: Rounded corners, subtle shadows
- **Buttons**: Multiple variants with hover states
- **Forms**: Enhanced with icons and validation
- **Navigation**: Sticky with dropdown menus

## 🔐 Security Features

### Authentication & Authorization
- **Password Hashing**: PHP password_hash() with strong algorithms
- **Session Security**: Secure cookies, regeneration, timeout
- **Role-Based Access**: Granular permissions by user type
- **Account Lockout**: Brute force protection

### Input Validation & Sanitization
- **SQL Injection Prevention**: PDO prepared statements exclusively
- **XSS Protection**: Output encoding with htmlspecialchars()
- **CSRF Protection**: Token-based form protection
- **File Upload Security**: Type validation, secure storage

### Security Headers
- Content Security Policy (CSP)
- X-Frame-Options: DENY
- X-XSS-Protection: 1; mode=block
- X-Content-Type-Options: nosniff

## 🧪 Testing

### Manual Testing Checklist
- [ ] User registration and login flow
- [ ] Password reset functionality
- [ ] Internship posting and application process
- [ ] Review submission and moderation
- [ ] File upload security
- [ ] Role-based access control
- [ ] Cross-browser compatibility
- [ ] Mobile responsiveness

### Security Testing
- [ ] SQL injection attempts
- [ ] XSS payload testing
- [ ] CSRF token validation
- [ ] File upload restrictions
- [ ] Session management
- [ ] Access control bypasses

## 🚀 Deployment

### Production Checklist
- [ ] Update database credentials
- [ ] Set production URLs in config.php
- [ ] Enable error logging, disable display
- [ ] Configure SSL/HTTPS
- [ ] Set up automated backups
- [ ] Configure monitoring
- [ ] Test all functionality
- [ ] Security scan

### Performance Optimization
- Enable PHP OPcache
- Configure database connection pooling
- Implement caching for static content
- Optimize images and assets
- Use CDN for static files

## 🌐 Browser Support

- **Modern Browsers**: Chrome 90+, Firefox 88+, Safari 14+, Edge 90+
- **Mobile**: iOS Safari 14+, Chrome Mobile 90+
- **Progressive Enhancement**: Works on older browsers with reduced functionality

## 📱 Responsive Design

- **Mobile First**: Optimized for mobile devices
- **Breakpoints**: 480px, 768px, 1024px, 1200px
- **Flexible Grid**: CSS Grid and Flexbox
- **Touch Friendly**: Large touch targets, swipe gestures

## 🤝 Contributing

### Code Standards
- PSR-12 PHP coding standards
- Consistent indentation (4 spaces)
- Meaningful variable and function names
- Comprehensive commenting
- Security-first development

### Git Workflow
1. Fork the repository
2. Create feature branch
3. Make changes with tests
4. Submit pull request
5. Code review process

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🆘 Support

### Documentation
- Database schema documentation
- API endpoint documentation
- Frontend component guide
- Security implementation guide

### Common Issues
1. **Database Connection Failed**
   - Check database credentials in config.php
   - Ensure MySQL service is running
   - Verify database exists and permissions

2. **File Upload Issues**
   - Check directory permissions (755)
   - Verify upload_max_filesize in php.ini
   - Ensure sufficient disk space

3. **Login Problems**
   - Clear browser cache and cookies
   - Check session configuration
   - Verify database user permissions

### Getting Help
- Review the documentation
- Check the issue tracker
- Contact support: [ADMIN_EMAIL]

## 🔄 Version History

### v1.0.0 (Current)
- Initial release with core functionality
- Student, company, and admin interfaces
- Review and rating system
- Security implementations
- Responsive design

### Future Roadmap
- [ ] Mobile app development
- [ ] Social media integration
- [ ] Advanced analytics dashboard
- [ ] Email notification system
- [ ] API for third-party integrations
- [ ] Multi-language support

---

**Built with ❤️ for connecting students and companies through quality internship experiences.**#   a f n a n  
 