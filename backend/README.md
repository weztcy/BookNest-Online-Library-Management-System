# Backend BookNest

Laravel API, database migrations, domain services, scheduled library workflows, and feature tests.

Use the root README for Docker setup, demo accounts, API access, and backup procedures. API reference: ../docs/API.md. Requirements mapping: ../docs/IMPLEMENTATION.md.

Run tests from the project root:

    docker compose exec -T backend php artisan test

The test suite requires SQLite :memory: and refuses to run against the application database.
