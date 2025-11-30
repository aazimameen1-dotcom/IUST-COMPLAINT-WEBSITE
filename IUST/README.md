# IUST Complaint & Redressal Portal

A comprehensive web-based complaint management system for Islamic University of Science and Technology (IUST). This portal enables students, faculty, and staff to submit complaints, track their status, and communicate with the grievance committee.

## Features

### User Features
- **Authentication**: Secure login/signup with password reset
- **Complaint Management**: Submit, track, and manage complaints
- **Categories**: Academic, Examination, Hostel, Transport, Infrastructure, Harassment, Administration
- **File Attachments**: Upload supporting documents and images
- **Real-time Notifications**: In-app and email notifications
- **Timeline View**: Track complaint progress with detailed history
- **Anonymous Complaints**: Option to hide identity from accused party
- **Responsive Design**: Works on desktop, tablet, and mobile devices
- **Dark/Light Mode**: Toggle between themes

### Admin Features
- **Dashboard**: Overview of all complaints with statistics
- **Complaint Management**: View, assign, update status, add comments
- **User Management**: View users, change roles, block/unblock
- **Category Management**: Add/edit complaint categories
- **Reports & Analytics**: Generate reports, export data
- **FAQ Management**: Manage frequently asked questions
- **Settings**: Configure portal settings

## Tech Stack

- **Frontend**: PHP, HTML5, CSS3, JavaScript
- **UI Framework**: MDBootstrap 5
- **Icons**: Font Awesome 6
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Composer (optional)

### Setup Steps

1. **Clone/Download** the project to your web server directory:
   ```bash
   git clone https://github.com/your-repo/iust-complaint-portal.git
   # or extract the zip file to your htdocs/www folder
   ```

2. **Create Database**:
   ```bash
   mysql -u root -p
   CREATE DATABASE iust_complaints;
   exit;
   ```

3. **Import Schema**:
   ```bash
   mysql -u root -p iust_complaints < database/schema.sql
   ```

4. **Configure Database Connection**:
   Edit `config/database.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'iust_complaints');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   ```

5. **Configure Base URL**:
   Edit `config/config.php`:
   ```php
   define('BASE_URL', 'http://localhost/IUST');
   ```

6. **Set Permissions**:
   ```bash
   chmod 755 uploads/
   chmod 755 uploads/complaints/
   chmod 755 uploads/profiles/
   ```

7. **Access the Portal**:
   Open `http://localhost/IUST` in your browser

### Default Admin Login
- **Email**: admin@iust.ac.in
- **Password**: NewPassword123

⚠️ **Important**: Change the default admin password immediately after first login!

## Directory Structure

```
IUST/
├── admin/                  # Admin panel files
│   ├── includes/          # Admin sidebar
│   ├── index.php          # Admin dashboard
│   ├── complaints.php     # Manage complaints
│   ├── users.php          # Manage users
│   ├── categories.php     # Manage categories
│   ├── reports.php        # Reports & analytics
│   ├── faq.php            # Manage FAQ
│   └── settings.php       # Portal settings
├── api/                    # API endpoints
│   ├── notifications.php
│   └── subcategories.php
├── assets/                 # Static assets
│   ├── css/
│   ├── js/
│   └── images/
├── auth/                   # Authentication
│   ├── login.php
│   ├── register.php
│   ├── logout.php
│   └── forgot-password.php
├── config/                 # Configuration
│   ├── config.php
│   └── database.php
├── dashboard/              # User dashboard
│   ├── includes/
│   ├── index.php
│   ├── complaints.php
│   ├── complaint-detail.php
│   ├── new-complaint.php
│   ├── notifications.php
│   └── profile.php
├── database/               # Database schema
│   └── schema.sql
├── includes/               # Common includes
│   ├── header.php
│   └── footer.php
├── pages/                  # Public pages
│   ├── faq.php
│   ├── guidelines.php
│   ├── contact.php
│   ├── privacy.php
│   └── terms.php
├── uploads/                # User uploads
│   ├── complaints/
│   └── profiles/
├── .htaccess              # Apache config
├── index.php              # Landing page
└── README.md
```

## Configuration Options

### config/config.php
- `BASE_URL`: Base URL of the application
- `UPLOAD_DIR`: Directory for file uploads
- `MAX_FILE_SIZE`: Maximum upload file size (default: 5MB)
- `ALLOWED_FILE_TYPES`: Allowed file extensions
- `COMPLAINT_SLA_DAYS`: Days before complaint is flagged as overdue

### Database Settings (settings table)
- `university_name`: Full university name
- `support_email`: Support email address
- `allow_anonymous`: Enable/disable anonymous complaints
- `complaint_sla_days`: SLA days for resolution
- `default_theme`: Default theme (light/dark)

## Security Features

- CSRF protection on all forms
- Password hashing with bcrypt
- SQL injection prevention with prepared statements
- XSS protection with output sanitization
- File upload validation
- Session security
- Protected configuration files

## Customization

### Changing Theme Colors
Edit `assets/css/style.css` and modify the CSS variables:
```css
:root {
    --primary-color: #1266f1;
    --secondary-color: #b23cfd;
    /* ... */
}
```

### Adding New Categories
1. Login as Super Admin
2. Go to Admin > Categories
3. Click "Add Category"
4. Fill in name, description, and icon

### Email Configuration
To enable email notifications, configure your SMTP settings in a mail configuration file and update the notification functions.

## Support

For technical support or queries:
- **Email**: grievance@iust.ac.in
- **Phone**: +91-1933-247954

## License

This project is developed for Islamic University of Science and Technology (IUST).

## Contributing

Contributions are welcome! Please submit pull requests for any improvements.

---

Developed with ❤️ for IUST
