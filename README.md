# Library Management System

A complete web application for managing library operations including books, users, and book issuance/return transactions.

## Features

✅ **Admin Authentication**
- Email and password-based login
- Session-based authentication
- Secure logout functionality
- Password hashing with bcrypt

✅ **Dashboard**
- Overview statistics (total books, users, issued books)
- Recently issued books list
- Quick access to all modules

✅ **Book Management**
- Add new books with details (title, author, category, quantity)
- Edit existing books
- Delete books
- Search books by title, author, or category
- Display book images from online URLs
- Pagination support
- Quantity tracking

✅ **User Management**
- Add new users/members
- Edit user information
- Delete users
- Search users by name or email
- Pagination support

✅ **Issue & Return System**
- Issue books to users
- Track issued books
- Return issued books
- Automatic quantity updates
- Issue/Return date tracking
- Overdue book detection
- View issuance history

✅ **User Interface**
- Clean, modern Bootstrap 5 design
- Responsive sidebar navigation
- Mobile-friendly layout
- Professional color scheme
- Easy-to-use forms and tables

## Project Structure

```
library/
│
├── index.php                 # Login page
├── logout.php               # Logout functionality
├── dashboard.php            # Main dashboard
├── books.php                # Book management (CRUD)
├── users.php                # User management (CRUD)
├── issue.php                # Issue book to user
├── return.php               # Return book from user
├── config.php               # Database configuration
├── database.sql             # Database schema and sample data
│
├── includes/
│   ├── header.php          # Header with navigation
│   └── footer.php          # Footer
│
├── css/
│   └── style.css           # Main stylesheet
│
├── js/
│   └── script.js           # JavaScript functions
│
├── images/                 # Image uploads directory
│
└── README.md              # This file
```

## Installation & Setup

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache web server (XAMPP recommended)
- Modern web browser

### Step-by-Step Installation

1. **Download and Extract**
   - Extract the project to `C:\xampp\htdocs\library\`

2. **Create Database**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create a new database called `library_management`
   - Import the `database.sql` file:
     - Select the `library_management` database
     - Go to "Import" tab
     - Select `database.sql` file
     - Click "Go"

3. **Configure Database Connection**
   - Edit `config.php` if needed (default settings should work)
   - Default DB credentials:
     - Host: localhost
     - User: root
     - Password: (empty)
     - Database: library_management

4. **Start XAMPP**
   - Start Apache and MySQL services

5. **Access the Application**
   - Open browser and go to: `http://localhost/library/`

6. **Login**
   - Email: `admin@library.com`
   - Password: `admin123`

## Usage Guide

### Dashboard
- View statistics and recently issued books
- Quick navigation to all features

### Book Management
- **Add Book**: Fill in book details and click "Add Book"
- **Edit Book**: Click "Edit" button next to any book
- **Delete Book**: Click "Delete" button (confirmation required)
- **Search**: Use the search box to find books

### User Management
- **Add User**: Enter user details in the form
- **Edit User**: Click "Edit" button next to any user
- **Delete User**: Click "Delete" button (confirmation required)
- **Search**: Use the search box to find users

### Issue Book
- Select a book and user from the dropdowns
- Set the issue date
- Click "Issue Book"
- Book quantity will automatically decrease

### Return Book
- Select an issued book from the dropdown
- Set the return date
- Click "Mark as Returned"
- Book quantity will automatically increase

## Key Technologies

- **Backend**: PHP 7.4+
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript ES6
- **Framework**: Bootstrap 5
- **Icons**: Font Awesome 6
- **Security**: MySQLi with Prepared Statements, Password Hashing (bcrypt)

## Database Schema

### admins
- id (INT) - Primary Key
- email (VARCHAR) - Unique email
- password (VARCHAR) - Hashed password
- name (VARCHAR) - Admin name
- created_at (TIMESTAMP)

### books
- id (INT) - Primary Key
- title (VARCHAR) - Book title
- author (VARCHAR) - Author name
- category (VARCHAR) - Book category
- quantity (INT) - Available quantity
- image_url (VARCHAR) - Book image URL
- created_at (TIMESTAMP)
- updated_at (TIMESTAMP)

### users
- id (INT) - Primary Key
- name (VARCHAR) - User name
- email (VARCHAR) - Unique email
- phone (VARCHAR) - Phone number
- address (TEXT) - Address
- created_at (TIMESTAMP)

### issued_books
- id (INT) - Primary Key
- book_id (INT) - Foreign Key (books)
- user_id (INT) - Foreign Key (users)
- issue_date (DATE)
- return_date (DATE)
- status (ENUM) - 'issued' or 'returned'
- created_at (TIMESTAMP)

## Security Features

✅ **SQL Injection Prevention**
- All database queries use prepared statements
- Parameters are bound to prevent injection attacks

✅ **Session Security**
- Session-based authentication
- Session variables verified on each page load
- Automatic redirect to login if session invalid

✅ **Password Security**
- Passwords hashed using bcrypt
- Never stored in plain text

✅ **Input Validation**
- All user inputs are validated
- HTML special characters are escaped

✅ **CSRF Protection**
- HTML5 form validation
- Server-side validation

## Error Handling

- Comprehensive error messages for user guidance
- Database connection error handling
- Graceful degradation on errors
- Session validation on all protected pages

## Sample Data

The database.sql file includes:
- 1 admin user (admin@library.com / admin123)
- 10 sample books with different categories
- 5 sample users
- 6 sample issued books (mix of active and returned)

## Troubleshooting

### Cannot connect to database
1. Ensure MySQL is running
2. Check database name is `library_management`
3. Verify credentials in `config.php`
4. Check MySQL user permissions

### Login page shows blank
- Ensure all files are in the correct directory
- Clear browser cache
- Check PHP error logs

### Images not displaying
- Check that image URLs are publicly accessible
- Use valid image URLs from services like Unsplash

### Database import errors
- Ensure you created the database first
- Check MySQL character set is utf8
- Try importing again with MySQL command line

## Browser Compatibility

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)
- Mobile browsers (responsive design)

## Performance

- Automatic pagination (10 items per page)
- Indexed database queries for fast search
- Optimized CSS and JavaScript loading
- Lazy loading of images

## Future Enhancements

- Email notifications for overdue books
- Fine calculation system
- Book reservations
- Advanced search with filters
- Member registration portal
- PDF report generation
- SMS notifications
- API integration
- Multi-language support

## License

This project is free to use and modify for educational purposes.

## Support

For issues or questions, make sure:
1. XAMPP is running correctly
2. Database is properly imported
3. All files are in the correct directory structure
4. Browser is compatible and tested

## Credits

- Built with Bootstrap 5
- Icons by Font Awesome
- Sample images from Unsplash

---

**Version**: 1.0  
**Created**: 2026  
**Last Updated**: March 28, 2026

Happy Library Managing! 📚
