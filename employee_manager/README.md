# Employee Manager

A comprehensive PHP-based Employee Management System with attendance tracking, task management, and role-based access control.

## Features

### For Administrators
- **Attendance Control**: Mark and manage employee attendance records
- **Task Assignment**: Create and assign tasks with priorities and due dates
- **Employee Management**: View all employees and their details
- **Job Applications**: Review and process employee applications
- **Dashboard Analytics**: Overview of team statistics

### For Employees
- **Attendance View**: See personal attendance records
- **Task Management**: View assigned tasks and mark them as complete
- **Profile View**: Access personal profile information

## Project Structure

```
employee_manager/
├── index.php          # Homepage (537 lines)
├── auth.php           # Login & Signup (642 lines)
├── config.php         # Database & Configuration (722 lines)
├── dashboard.php      # Role-based router (419 lines)
├── employee.php       # Employee dashboard (501 lines)
├── admin.php          # Admin dashboard (715 lines)
├── style.css          # Stylesheet (1220 lines)
├── script.js          # JavaScript functionality (705 lines)
├── database.sql       # Database schema (512 lines)
├── uploads/           # Upload directory
└── README.md          # Documentation
```

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)

### Setup Steps

1. **Create Database**
   ```sql
   -- Import the database schema
   mysql -u root -p < database.sql
   ```

2. **Configure Database Connection**
   Edit `config.php` and update database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USERNAME', 'root');
   define('DB_PASSWORD', '');
   define('DB_NAME', 'employee_manager');
   ```

3. **Set Permissions**
   ```bash
   chmod 755 uploads/
   chmod 644 *.php
   ```

4. **Access the Application**
   - Open `http://localhost/employee_manager/` in your browser
   - Default admin login:
     - Username: `admin`
     - Password: `admin123`

## Default Accounts

| Role     | Username    | Password     | Status   |
|----------|-------------|--------------|----------|
| Admin    | admin       | admin123     | Approved |
| Employee | john_doe    | employee123  | Approved |
| Employee | jane_smith  | employee123  | Pending  |
| Employee | mike_johnson| employee123  | Approved |

## Database Schema

### Tables
- **users**: Stores all user accounts (employees and admins)
- **attendance**: Records daily attendance for each employee
- **tasks**: Stores tasks assigned to employees
- **job_applications**: Tracks job applications and hiring status
- **activity_logs**: Records user activities for audit trail
- **user_sessions**: Manages user sessions for security
- **notifications**: System notifications for users

## Security Features

- Password hashing with bcrypt
- Prepared statements to prevent SQL injection
- XSS protection with output escaping
- Session security with HTTP-only cookies
- CSRF token support
- Activity logging for audit trail
- Role-based access control

## Usage

### Admin Workflow
1. Login with admin credentials
2. Navigate through tabs:
   - **Overview**: View system statistics
   - **Attendance**: Mark employee attendance
   - **Tasks**: Assign tasks to employees
   - **Applications**: Review job applications
   - **Employees**: View all employees

### Employee Workflow
1. Sign up for a new account (requires admin approval)
2. Login after approval
3. View:
   - Personal attendance records
   - Assigned tasks
   - Profile information
4. Mark tasks as completed

## Browser Compatibility

- Chrome 80+
- Firefox 75+
- Safari 13+
- Edge 80+

## License

This project is for educational purposes.

## Support

For issues or questions, please contact the development team.
