# Contributing

Thanks for helping improve this self-hosted QR code generator API.

## Good First Issues

- Improve setup documentation for different hosting providers
- Add PHPUnit coverage for services and controllers
- Add OpenAPI documentation for the API endpoints
- Add demo-safe screenshots with sample data only
- Improve analytics, export, or API examples

## Local Development

1. Install dependencies with `composer install`
2. Copy `.env.example` to `.env`
3. Import `database/schema.sql`
4. Run the app through XAMPP, Apache, or a PHP-compatible host
5. Run checks before opening a pull request:

```bash
composer validate --strict
php -l public/index.php
```

## Pull Request Guidelines

- Keep pull requests focused on one improvement
- Do not commit `.env`, sessions, logs, generated QR files, or database dumps
- Explain user-facing changes in the pull request description
- Include screenshots only when they use demo-safe sample data
- Keep shared-hosting compatibility in mind

