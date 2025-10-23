# INKOMANE Customer Support & Helpline Ticketing System

A comprehensive Laravel-based ticketing system with customer support, helpline management, and knowledge base functionality.

## Features

### Core Ticketing System
- **Ticket Lifecycle**: New → Open → In Progress → On Hold → Resolved → Closed
- **User Roles**: Admin, Agent, Customer with role-based permissions
- **Ticket Management**: Create, assign, update status, add comments, track SLA
- **File Attachments**: Support for images, PDFs, and documents
- **Activity Logging**: Complete audit trail for all ticket activities

### Helpline Console
- **Call Logging**: Record inbound phone calls with caller information
- **Quick Ticket Creation**: Create tickets directly from call logs
- **Call Outcomes**: Track resolution status and follow-up requirements

### Knowledge Base
- **Article Management**: Create and manage help articles
- **Categories**: Organize articles by topic
- **Search Functionality**: Find relevant articles quickly
- **Rating System**: Users can rate article helpfulness

### Dashboard & Analytics
- **Role-based Dashboards**: Different views for Admin, Agent, and Customer
- **Metrics & Reports**: Ticket statistics, SLA performance, agent workload
- **CSV Export**: Export ticket and order data for analysis

## Technology Stack

- **Backend**: PHP 8.1+, Laravel 10+
- **Database**: MySQL/MariaDB
- **Frontend**: Blade templates with Tailwind CSS
- **Authentication**: Laravel Breeze (custom implementation)
- **File Storage**: Local storage (configurable for S3)
- **Email**: Laravel Mail with queue support

## Installation

### Prerequisites

Before you begin, ensure you have the following installed:
- PHP 8.1 or higher
- Composer
- MySQL/MariaDB
- Node.js and NPM (for asset compilation)

### Setup Instructions

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd inkomane-ticketing
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Install Node.js dependencies**
   ```bash
   npm install
   ```

4. **Environment Configuration**
   ```bash
   cp env.example .env
   ```
   
   Update the `.env` file with your database credentials:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=inkomane_ticketing
   DB_USERNAME=your_username
   DB_PASSWORD=your_password
   ```

5. **Generate Application Key**
   ```bash
   php artisan key:generate
   ```

6. **Run Database Migrations**
   ```bash
   php artisan migrate
   ```

7. **Seed the Database**
   ```bash
   php artisan db:seed
   ```

8. **Create Storage Link**
   ```bash
   php artisan storage:link
   ```

9. **Compile Assets**
   ```bash
   npm run build
   ```

10. **Start the Development Server**
    ```bash
    php artisan serve
    ```

The application will be available at `http://localhost:8000`.

## Default Test Accounts

After running the database seeder, you can use these test accounts:

### Admin Account
- **Email**: admin@inkomane.com
- **Password**: password
- **Role**: Admin (full system access)

### Agent Accounts
- **Email**: agent1@inkomane.com
- **Password**: password
- **Role**: Agent (ticket management, helpline)

- **Email**: agent2@inkomane.com
- **Password**: password
- **Role**: Agent (ticket management, helpline)

### Customer Accounts
- **Email**: customer1@example.com
- **Password**: password
- **Role**: Customer (create/view tickets)

- **Email**: customer2@example.com
- **Password**: password
- **Role**: Customer (create/view tickets)

## User Roles & Permissions

### Admin
- Full system administration
- User management
- Category and priority management
- System reports and analytics
- Knowledge base management

### Agent
- Handle assigned tickets
- Update ticket status and add internal notes
- Access helpline console
- Manage knowledge base articles
- View assigned ticket metrics

### Customer
- Create new support tickets
- View own tickets and add comments
- Browse knowledge base
- Rate knowledge base articles

## Database Schema

### Core Tables
- `users` - User accounts with roles
- `tickets` - Support tickets
- `ticket_comments` - Comments and notes on tickets
- `ticket_attachments` - File attachments
- `ticket_activities` - Activity log
- `categories` - Ticket categories
- `priorities` - Priority levels with SLA targets

### Knowledge Base Tables
- `knowledge_base_categories` - Article categories
- `knowledge_base_articles` - Help articles
- `article_ratings` - User ratings for articles

### Helpline Tables
- `helpline_calls` - Call logs and outcomes

## API Endpoints (Future Enhancement)

The system is designed to support REST API endpoints for:
- Ticket management
- User authentication
- Knowledge base access
- Reporting data

## Configuration

### Email Settings
Configure email settings in `.env`:
```env
MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-email
MAIL_PASSWORD=your-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@inkomane.com"
MAIL_FROM_NAME="INKOMANE Support"
```

### Queue Configuration
For email notifications, configure queue settings:
```env
QUEUE_CONNECTION=database
```

Run the queue worker:
```bash
php artisan queue:work
```

## File Storage

### Local Storage
Files are stored in `storage/app/public/ticket-attachments/` by default.

### S3 Configuration (Optional)
To use AWS S3 for file storage, update `.env`:
```env
FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=your-access-key
AWS_SECRET_ACCESS_KEY=your-secret-key
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=your-bucket-name
```

## Security Features

- **CSRF Protection**: All forms include CSRF tokens
- **Input Validation**: Comprehensive validation on all inputs
- **File Upload Security**: Restricted file types and sizes
- **Role-based Access**: Gates and policies for authorization
- **Rate Limiting**: Protection against abuse
- **Audit Trail**: Complete activity logging

## Development

### Code Structure
```
app/
├── Http/Controllers/     # Request handlers
├── Models/              # Eloquent models
├── Policies/            # Authorization policies
├── Services/           # Business logic
└── Notifications/     # Email notifications

database/
├── migrations/         # Database schema
├── seeders/           # Sample data
└── factories/         # Model factories

resources/
├── views/             # Blade templates
├── css/              # Stylesheets
└── js/               # JavaScript
```

### Running Tests
```bash
php artisan test
```

### Code Style
The project follows PSR-12 coding standards. Use Laravel Pint for code formatting:
```bash
./vendor/bin/pint
```

## Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Support

For support and questions:
- Create a ticket in the system
- Email: support@inkomane.com
- Documentation: [Link to documentation]

## Roadmap

### Phase 1 (Current)
- ✅ Core ticketing system
- ✅ User roles and authentication
- ✅ Knowledge base
- ✅ Helpline console
- ✅ Basic reporting

### Phase 2 (Future)
- 🔄 API endpoints
- 🔄 Advanced analytics
- 🔄 Mobile app support
- 🔄 Integration with external tools
- 🔄 Advanced automation rules

### Phase 3 (Future)
- 🔄 AI-powered ticket routing
- 🔄 Chatbot integration
- 🔄 Advanced reporting dashboard
- 🔄 Multi-language support
