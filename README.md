# BeMusic

This project is a Laravel application with a React front‑end. Use it to deploy
an audio streaming service or extend it for your own needs.

## Prerequisites

- **PHP 8.1+** and [Composer](https://getcomposer.org/)
- **Node.js** (18+ recommended) with either **Yarn** or **npm**
- A **MySQL** database

## Installation

1. Clone the repository and install PHP dependencies:
   ```bash
   composer install
   ```
2. Copy the example environment file and adjust values for your setup:
   ```bash
   cp .env.example .env
   ```
3. Generate an application key:
   ```bash
   php artisan key:generate
   ```
4. Configure your database credentials in `.env` and run migrations:
   ```bash
   php artisan migrate
   ```
5. Install front‑end dependencies using Yarn (or `npm install` if preferred):
   ```bash
   yarn
   ```
6. Build the front‑end assets:
   ```bash
   yarn build
   ```
   The compiled files will be placed in `public/build`.

## Running the Application

Start the local development server:
```bash
php artisan serve
```

For hot‑reloading front‑end assets while developing, run in a separate
terminal:
```bash
yarn dev
```

You can now access the application at `http://localhost:8000`.

