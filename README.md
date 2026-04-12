# HealthDesk - Hospital Management System

A comprehensive PHP-based hospital management system with separate interfaces for patients and administrators. Built with responsive design principles to ensure accessibility across all devices.

## Features

### Patient Portal
- **Account & Profile**
  - Secure registration and login
  - Profile management (contact info, address, emergency contacts)
  - Medical history viewing
  - Password change functionality

- **Appointments**
  - Book appointments with preferred doctors
  - View upcoming and past appointments
  - Cancel appointments before scheduled time
  - Emergency appointment booking with priority handling
  - Token/queue number tracking

- **Doctors & Departments**
  - Browse doctors with specializations and timings
  - Search and filter doctors by department, availability, name
  - View department information
  - Check doctor schedules and consultation hours

- **Prescriptions & Billing**
  - View prescriptions with medicines, dosage, and treatment notes
  - Download/print prescriptions
  - View bills and payment status
  - Online payment tracking

### Admin Panel
- **Patient Management**
  - Add/Edit patient records with full details
  - View patient list with search functionality
  - Patient medical history access

- **Doctor & Staff Management**
  - Add/Edit doctor profiles with specializations
  - Manage staff members and roles
  - Assign doctors to departments
  - Track doctor availability and schedules

- **Appointment Management**
  - View all appointments with status tracking
  - Manage appointment status (pending, confirmed, completed, cancelled)
  - Schedule appointments
  - Emergency case prioritization

- **Departments**
  - Create and manage hospital departments
  - Assign doctors to departments
  - Department information management

- **Prescriptions & Billing**
  - Create and manage prescriptions
  - Generate bills with consultation, medicine, and other fees
  - Track payment status
  - Revenue management

- **Reports & Analytics**
  - Patient statistics
  - Appointment reports and trends
  - Revenue analysis
  - Top performing doctors
  - Recent registrations tracking

## Technology Stack

- **Backend**: PHP 8.0+
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript
- **Server**: Apache (via XAMPP/WAMP)

## Installation

### Prerequisites
- XAMPP or WAMP server installed
- PHP 8.0 or higher
- MySQL database
- Web browser (Chrome, Firefox, Edge, Safari)

### Setup Instructions

1. **Extract/Clone the Project**
   - Place the `HealthDesk` folder in your XAMPP `htdocs` directory
   - Path: `C:\xampp\htdocs\HealthDesk`

2. **Database Setup**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create a new database named `healthdesk`
   - Import the `database.sql` file from the project root
   - The SQL file will create all necessary tables and insert sample data

3. **Configure Database Connection**
   - Open `config.php` in the project root
   - Verify database credentials match your setup:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_USER', 'root');
     define('DB_PASS', '');
     define('DB_NAME', 'healthdesk');
     ```
   - Modify if your MySQL credentials differ

4. **Start the Server**
   - Open XAMPP Control Panel
   - Start Apache server
   - Start MySQL service

5. **Access the Application**
   - Open your web browser
   - Navigate to: `http://localhost/HealthDesk`
   - You will see the landing page

## Default Credentials

### Admin Account
- **Email**: admin@healthdesk.com
- **Password**: admin123

### Patient Registration
- New patients can register through the registration page
- No default patient account exists (register your own)

## Project Structure

```
HealthDesk/
├── admin/                  # Admin panel pages
│   ├── dashboard.php      # Admin dashboard
│   ├── patients.php       # Patient management
│   ├── doctors.php        # Doctor management
│   ├── staff.php          # Staff management
│   ├── appointments.php   # Appointment management
│   ├── departments.php    # Department management
│   ├── prescriptions.php  # Prescription management
│   ├── billing.php        # Billing management
│   └── reports.php        # Reports & analytics
├── user/                   # Patient portal pages
│   ├── dashboard.php      # Patient dashboard
│   ├── profile.php        # Profile management
│   ├── doctors.php        # Browse doctors
│   ├── book-appointment.php # Book appointments
│   ├── appointments.php   # My appointments
│   ├── prescriptions.php  # View prescriptions
│   ├── bills.php          # View bills & payments
│   └── medical-history.php # Medical history
├── includes/              # Core functionality
│   ├── db.php            # Database connection class
│   └── auth.php          # Authentication functions
├── css/                   # Stylesheets
│   └── style.css         # Main stylesheet with responsive design
├── config.php            # Configuration file
├── database.sql          # Database schema and sample data
├── index.php             # Landing page
├── login.php             # Login page
├── register.php          # Registration page
├── logout.php            # Logout handler
└── README.md             # This file
```

## Responsive Design

The application is fully responsive and optimized for:
- **Mobile devices** (320px - 767px)
- **Tablets** (768px - 1023px)
- **Desktop** (1024px and above)
- **Large screens** (1280px and above)

Responsive features include:
- Mobile-first approach
- Flexible grid layouts
- Touch-friendly buttons and inputs
- Collapsible navigation on mobile
- Responsive tables with horizontal scrolling
- Adaptive font sizes and spacing
- Print-friendly styles for prescriptions

## Security Features

- Password hashing using PHP's `password_hash()`
- Prepared statements to prevent SQL injection
- Session-based authentication
- Role-based access control (Patient vs Admin)
- Input validation and sanitization
- Secure session configuration

## Usage Guide

### For Patients

1. **Register**: Click "Register" on the landing page and fill in your details
2. **Login**: Use your email and password to access the patient portal
3. **Book Appointment**: Navigate to "Browse Doctors", select a doctor, and book
4. **View Appointments**: Check your upcoming appointments in "My Appointments"
5. **Prescriptions**: Access your prescriptions in the "Prescriptions" section
6. **Bills**: View and track your bills in "Bills & Payments"
7. **Profile**: Update your personal information in "My Profile"

### For Administrators

1. **Login**: Use admin credentials to access the admin panel
2. **Manage Patients**: Add, edit, or view patient records
3. **Manage Doctors**: Add doctors, assign departments, set schedules
4. **Manage Staff**: Add staff members and assign roles
5. **Appointments**: View and manage all appointments, update status
6. **Departments**: Create and manage hospital departments
7. **Prescriptions**: Create prescriptions for patients
8. **Billing**: Generate bills and track payments
9. **Reports**: View comprehensive analytics and statistics

## Browser Compatibility

- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+

## Troubleshooting

### Database Connection Error
- Verify MySQL service is running in XAMPP
- Check database credentials in `config.php`
- Ensure database `healthdesk` exists

### Page Not Found (404)
- Verify Apache is running
- Check file paths are correct
- Ensure project is in `htdocs` folder

### Session Issues
- Clear browser cookies
- Check PHP session configuration in `config.php`
- Verify write permissions for session storage

## Development Notes

### Adding New Features
1. Create database migrations in `database.sql`
2. Add PHP logic in appropriate files
3. Update navigation menus
4. Apply responsive CSS classes
5. Test on multiple devices

### Customization
- Modify colors in `css/style.css` CSS variables
- Update site name in `config.php`
- Customize email templates as needed

## Support

For issues or questions:
- Check this README for common solutions
- Review code comments for implementation details
- Ensure all prerequisites are met

## License

This project is provided as-is for educational and demonstration purposes.

## Credits

Developed as a comprehensive hospital management system demonstrating PHP, MySQL, and responsive web design principles.

---

**Version**: 1.0  
**Last Updated**: April 2026
