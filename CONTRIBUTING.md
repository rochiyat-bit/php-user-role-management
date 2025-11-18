# Contributing to Laravel RBAC

First off, thank you for considering contributing to Laravel RBAC! It's people like you that make this project such a great tool.

## Table of Contents

- [Code of Conduct](#code-of-conduct)
- [Getting Started](#getting-started)
- [Development Setup](#development-setup)
- [How Can I Contribute?](#how-can-i-contribute)
- [Style Guidelines](#style-guidelines)
- [Testing Requirements](#testing-requirements)
- [Pull Request Process](#pull-request-process)
- [Commit Message Guidelines](#commit-message-guidelines)

## Code of Conduct

This project and everyone participating in it is governed by our Code of Conduct. By participating, you are expected to uphold this code. Please report unacceptable behavior to the project maintainers.

### Our Standards

- Using welcoming and inclusive language
- Being respectful of differing viewpoints and experiences
- Gracefully accepting constructive criticism
- Focusing on what is best for the community
- Showing empathy towards other community members

## Getting Started

Before you begin:
- Check if there is already an issue for what you want to work on
- Read through the existing documentation
- Make sure you have the required development environment setup

## Development Setup

### Prerequisites

- PHP >= 8.2
- Composer >= 2.0
- MySQL >= 8.0 or PostgreSQL >= 15
- Redis >= 7.0
- Docker & Docker Compose (optional)
- Node.js >= 18.x
- Git

### Setup Instructions

1. Fork the repository on GitHub
2. Clone your fork locally:
   ```bash
   git clone https://github.com/YOUR-USERNAME/laravel-rbac.git
   cd laravel-rbac
   ```

3. Add the upstream repository:
   ```bash
   git remote add upstream https://github.com/ORIGINAL-OWNER/laravel-rbac.git
   ```

4. Install dependencies:
   ```bash
   composer install
   npm install
   ```

5. Copy the environment file and configure:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

6. Run migrations:
   ```bash
   php artisan migrate --seed
   ```

7. Create a new branch for your feature/fix:
   ```bash
   git checkout -b feature/your-feature-name
   ```

### Using Docker for Development

If you prefer Docker:

```bash
docker-compose up -d
docker-compose exec app composer install
docker-compose exec app php artisan key:generate
docker-compose exec app php artisan migrate --seed
```

## How Can I Contribute?

### Reporting Bugs

Before creating bug reports, please check the issue list as you might find out that you don't need to create one. When you are creating a bug report, please include as many details as possible:

- **Use a clear and descriptive title**
- **Describe the exact steps to reproduce the problem**
- **Provide specific examples to demonstrate the steps**
- **Describe the behavior you observed and what behavior you expected**
- **Include screenshots if relevant**
- **Include your environment details** (PHP version, Laravel version, OS, etc.)

### Suggesting Enhancements

Enhancement suggestions are tracked as GitHub issues. When creating an enhancement suggestion, please include:

- **Use a clear and descriptive title**
- **Provide a step-by-step description of the suggested enhancement**
- **Provide specific examples to demonstrate the enhancement**
- **Describe the current behavior and explain the expected behavior**
- **Explain why this enhancement would be useful**

### Pull Requests

1. Ensure your code follows the project's coding standards
2. Update documentation as needed
3. Add or update tests as needed
4. Ensure all tests pass
5. Update the CHANGELOG.md with details of changes

## Style Guidelines

### PHP Code Style

We follow PSR-12 coding standards with some additional rules. The project includes PHP CS Fixer for automatic formatting.

**Run PHP CS Fixer before committing:**
```bash
vendor/bin/php-cs-fixer fix
```

**Key style points:**
- Use 4 spaces for indentation (no tabs)
- Use single quotes for strings unless interpolation is needed
- Method names should be in camelCase
- Class names should be in PascalCase
- Constants should be in UPPER_SNAKE_CASE
- Always use type hints and return types
- Add PHPDoc blocks for all methods
- Keep methods focused and small (single responsibility)

### Example:

```php
<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

class UserService
{
    /**
     * Get all active users.
     *
     * @return Collection<User>
     */
    public function getActiveUsers(): Collection
    {
        return User::where('is_active', true)->get();
    }
}
```

### Database Conventions

- Use snake_case for table and column names
- Use plural form for table names (users, roles, permissions)
- Foreign keys should be singular_table_name_id (user_id, role_id)
- Use timestamps (created_at, updated_at) for all tables
- Use soft deletes (deleted_at) where appropriate

### API Conventions

- Use RESTful conventions
- Use plural nouns for endpoints (/api/users, not /api/user)
- Use proper HTTP verbs (GET, POST, PUT, PATCH, DELETE)
- Return appropriate HTTP status codes
- Use consistent response structure:

```json
{
    "success": true,
    "data": {},
    "message": "Operation successful"
}
```

## Testing Requirements

All contributions must include appropriate tests. We use PHPUnit for testing.

### Writing Tests

**Feature Tests:**
```php
public function test_user_can_login(): void
{
    $user = User::factory()->create();

    $response = $this->post('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertStatus(200);
    $this->assertAuthenticated();
}
```

**Unit Tests:**
```php
public function test_user_service_returns_active_users(): void
{
    User::factory()->count(3)->create(['is_active' => true]);
    User::factory()->count(2)->create(['is_active' => false]);

    $service = new UserService();
    $activeUsers = $service->getActiveUsers();

    $this->assertCount(3, $activeUsers);
}
```

### Running Tests

```bash
# Run all tests
vendor/bin/phpunit

# Run specific test file
vendor/bin/phpunit tests/Feature/AuthTest.php

# Run with coverage
vendor/bin/phpunit --coverage-html coverage
```

### Code Quality Tools

**Run PHPStan for static analysis:**
```bash
vendor/bin/phpstan analyse
```

**Run PHP CS Fixer:**
```bash
vendor/bin/php-cs-fixer fix
```

### Test Coverage Requirements

- All new features must have tests
- Aim for at least 80% code coverage
- Critical paths should have 100% coverage
- Include both positive and negative test cases

## Pull Request Process

1. **Update your fork:**
   ```bash
   git fetch upstream
   git checkout main
   git merge upstream/main
   ```

2. **Create a feature branch:**
   ```bash
   git checkout -b feature/your-feature-name
   ```

3. **Make your changes:**
   - Write clean, readable code
   - Follow the style guidelines
   - Add/update tests
   - Update documentation

4. **Commit your changes:**
   ```bash
   git add .
   git commit -m "Add feature: description of your feature"
   ```

5. **Push to your fork:**
   ```bash
   git push origin feature/your-feature-name
   ```

6. **Create a Pull Request:**
   - Go to the original repository on GitHub
   - Click "New Pull Request"
   - Select your feature branch
   - Fill out the PR template completely
   - Link any related issues

7. **Wait for review:**
   - Address any feedback from reviewers
   - Make requested changes
   - Push updates to your branch

### PR Checklist

Before submitting a PR, ensure:

- [ ] Code follows PSR-12 style guidelines
- [ ] All tests pass (`vendor/bin/phpunit`)
- [ ] PHPStan analysis passes (`vendor/bin/phpstan analyse`)
- [ ] PHP CS Fixer has been run (`vendor/bin/php-cs-fixer fix`)
- [ ] New features have tests
- [ ] Documentation has been updated
- [ ] Commit messages follow guidelines
- [ ] No merge conflicts with main branch
- [ ] PR description clearly explains the changes

## Commit Message Guidelines

We follow conventional commits for clear commit history:

### Format

```
type(scope): subject

body

footer
```

### Types

- **feat:** A new feature
- **fix:** A bug fix
- **docs:** Documentation changes
- **style:** Code style changes (formatting, etc.)
- **refactor:** Code refactoring
- **test:** Adding or updating tests
- **chore:** Maintenance tasks
- **perf:** Performance improvements

### Examples

```bash
feat(auth): add two-factor authentication

Implement 2FA using Google Authenticator. Users can now enable
2FA in their profile settings for enhanced security.

Closes #123
```

```bash
fix(api): resolve user pagination issue

Fixed an issue where the user list API was returning incorrect
pagination metadata when filtering by role.

Fixes #456
```

```bash
docs(readme): update installation instructions

Added Docker installation steps and clarified environment
configuration requirements.
```

### Commit Message Rules

- Use the imperative mood ("Add feature" not "Added feature")
- Keep the subject line under 50 characters
- Capitalize the subject line
- Don't end the subject line with a period
- Use the body to explain what and why, not how
- Reference issues and pull requests in the footer

## Questions?

If you have questions, you can:
- Open an issue with the "question" label
- Contact the maintainers
- Join our community discussions

Thank you for contributing to Laravel RBAC!
