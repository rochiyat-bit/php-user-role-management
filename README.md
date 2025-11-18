# Laravel RBAC - Role-Based Access Control System

[![Tests](https://github.com/yourusername/laravel-rbac/workflows/tests/badge.svg)](https://github.com/yourusername/laravel-rbac/actions)
[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)
[![PHP Version](https://img.shields.io/badge/php-%3E%3D8.2-8892BF.svg)](https://php.net/)
[![Laravel Version](https://img.shields.io/badge/laravel-11.x-FF2D20.svg)](https://laravel.com/)

A production-ready, enterprise-grade Role-Based Access Control (RBAC) system built with Laravel 11. This system provides comprehensive user management, role and permission management, activity logging, and RESTful API endpoints.

## Features

- **User Management**
  - User registration with email verification
  - Secure authentication with Laravel Sanctum
  - Password reset functionality
  - User profile management
  - Activity logging and audit trails

- **Role & Permission Management**
  - Flexible role-based access control
  - Dynamic permission assignment
  - Role hierarchy support
  - Middleware for role and permission checking
  - Policy-based authorization

- **API Features**
  - RESTful API endpoints
  - API authentication with Sanctum tokens
  - Comprehensive API documentation
  - CORS support
  - Rate limiting

- **Security**
  - Password hashing with bcrypt
  - CSRF protection
  - SQL injection prevention
  - XSS protection
  - Activity logging for audit trails

- **Developer Experience**
  - Docker support for easy deployment
  - PHPStan for static analysis
  - PHP CS Fixer for code quality
  - Automated testing with PHPUnit
  - CI/CD with GitHub Actions

## Technology Stack

- **Backend:** Laravel 11.x, PHP 8.2+
- **Database:** MySQL 8.0 / PostgreSQL 15
- **Cache/Queue:** Redis 7
- **Web Server:** Nginx
- **Containerization:** Docker & Docker Compose
- **Testing:** PHPUnit, PHPStan
- **CI/CD:** GitHub Actions

## System Requirements

- PHP >= 8.2
- Composer >= 2.0
- MySQL >= 8.0 or PostgreSQL >= 15
- Redis >= 7.0
- Node.js >= 18.x (for asset compilation)
- Docker & Docker Compose (optional, for containerized deployment)

## Installation

### Option 1: Local Installation (Without Docker)

1. **Clone the repository**
   ```bash
   git clone https://github.com/yourusername/laravel-rbac.git
   cd laravel-rbac
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Install NPM dependencies**
   ```bash
   npm install
   ```

4. **Copy environment file**
   ```bash
   cp .env.example .env
   ```

5. **Generate application key**
   ```bash
   php artisan key:generate
   ```

6. **Configure your database**
   Edit `.env` file with your database credentials:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=laravel_rbac
   DB_USERNAME=your_username
   DB_PASSWORD=your_password
   ```

7. **Run migrations and seeders**
   ```bash
   php artisan migrate --seed
   ```

8. **Start the development server**
   ```bash
   php artisan serve
   ```

   The application will be available at `http://localhost:8000`

### Option 2: Docker Installation (Recommended)

1. **Clone the repository**
   ```bash
   git clone https://github.com/yourusername/laravel-rbac.git
   cd laravel-rbac
   ```

2. **Copy environment file**
   ```bash
   cp .env.example .env
   ```

3. **Update environment variables for Docker**
   ```env
   DB_HOST=mysql
   REDIS_HOST=redis
   MAIL_HOST=mailhog
   ```

4. **Build and start Docker containers**
   ```bash
   docker-compose up -d --build
   ```

5. **Install dependencies inside container**
   ```bash
   docker-compose exec app composer install
   ```

6. **Generate application key**
   ```bash
   docker-compose exec app php artisan key:generate
   ```

7. **Run migrations and seeders**
   ```bash
   docker-compose exec app php artisan migrate --seed
   ```

   The application will be available at `http://localhost:8000`

   **Additional Services:**
   - MailHog UI: `http://localhost:8025`
   - MySQL: `localhost:3306`
   - Redis: `localhost:6379`

## Environment Configuration

Key environment variables to configure:

```env
# Application
APP_NAME="Laravel RBAC"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=laravel_rbac
DB_USERNAME=root
DB_PASSWORD=

# Redis
REDIS_HOST=127.0.0.1
CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

# Mail
MAIL_MAILER=smtp
MAIL_HOST=mailhog
MAIL_PORT=1025

# Sanctum
SANCTUM_STATEFUL_DOMAINS=localhost,localhost:3000

# CORS
CORS_ALLOWED_ORIGINS=http://localhost:3000
```

## Database Migration & Seeding

### Run Migrations
```bash
php artisan migrate
# or with Docker
docker-compose exec app php artisan migrate
```

### Seed Database
```bash
php artisan db:seed
# or with Docker
docker-compose exec app php artisan db:seed
```

### Default Users
After seeding, you can login with:

**Super Admin:**
- Email: `admin@example.com`
- Password: `password`

**Regular User:**
- Email: `user@example.com`
- Password: `password`

## Running Tests

### Run all tests
```bash
vendor/bin/phpunit
# or with Docker
docker-compose exec app vendor/bin/phpunit
```

### Run with coverage
```bash
vendor/bin/phpunit --coverage-html coverage
```

### Run PHPStan
```bash
vendor/bin/phpstan analyse
# or with Docker
docker-compose exec app vendor/bin/phpstan analyse
```

### Run PHP CS Fixer
```bash
vendor/bin/php-cs-fixer fix
# or with Docker
docker-compose exec app vendor/bin/php-cs-fixer fix
```

## API Documentation

The API is documented using Scribe. After installation, generate the API documentation:

```bash
php artisan scribe:generate
```

Access the documentation at: `http://localhost:8000/docs`

### Key API Endpoints

- `POST /api/auth/register` - Register new user
- `POST /api/auth/login` - Login user
- `POST /api/auth/logout` - Logout user
- `GET /api/users` - List all users (requires authentication)
- `GET /api/roles` - List all roles (requires authentication)
- `GET /api/permissions` - List all permissions (requires authentication)

## Deployment

### Production Checklist

1. Set `APP_ENV=production` and `APP_DEBUG=false`
2. Generate a strong `APP_KEY`
3. Configure production database credentials
4. Set up SSL/TLS certificates
5. Configure Redis for cache and sessions
6. Set up queue workers
7. Configure backup strategy
8. Set up monitoring and logging

### Docker Production Deployment

```bash
# Build production image
docker build --target production -t laravel-rbac:latest .

# Run with docker-compose
docker-compose -f docker-compose.yml up -d

# Run migrations
docker-compose exec app php artisan migrate --force

# Cache configuration
docker-compose exec app php artisan config:cache
docker-compose exec app php artisan route:cache
docker-compose exec app php artisan view:cache
```

### Manual Deployment

```bash
# Pull latest changes
git pull origin main

# Install dependencies
composer install --no-dev --optimize-autoloader

# Run migrations
php artisan migrate --force

# Cache everything
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Restart queue workers
php artisan queue:restart
```

## Contributing

Please see [CONTRIBUTING.md](CONTRIBUTING.md) for details on our code of conduct and the process for submitting pull requests.

## Security Vulnerabilities

If you discover a security vulnerability, please send an email to security@example.com. All security vulnerabilities will be promptly addressed.

## Credits

- [Laravel Framework](https://laravel.com/)
- [Spatie Laravel Permission](https://spatie.be/docs/laravel-permission)
- All contributors who have helped with this project

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## Support

For support, please open an issue on GitHub or contact us at support@example.com.
