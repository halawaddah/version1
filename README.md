# AI-Based User Story Risk Assessment Tool

A Laravel application for managing user stories, connecting Taiga projects, and generating AI-assisted risk assessments. Administrators can configure AI providers and prompt templates, while users can review assessment history and manage project integrations.

## Requirements

- PHP 8.3 or later with the extensions required by Laravel
- Composer
- Node.js and npm

## Setup

1. Install PHP dependencies and create the local environment file:

   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

2. The default database connection is SQLite. Create the database file if it is missing, then run migrations and seed the default roles and permissions:

   ```bash
   touch database/database.sqlite
   php artisan migrate --seed
   ```

3. Install frontend dependencies and build the assets:

   ```bash
   npm ci
   npm run build
   ```

4. Start the application:

   ```bash
   php artisan serve
   ```

   For frontend development, run `npm run dev` in a second terminal.

## Configuration

- Configure AI provider credentials and models in the application's AI Model Configurations area. API keys are stored in the application database.
- Set `TAIGA_API_URL` and `TAIGA_WEBHOOK_SECRET` in `.env` when using the Taiga integration and webhook.
- Keep `.env` local. Do not commit or share it; use `.env.example` as the safe configuration template.

## Tests

Run the automated test suite with:

```bash
php artisan test
```

## Main areas

- User stories and project management
- Taiga integration and synchronization
- AI risk assessment with OpenAI and Gemini providers
- Configurable prompts and assessment history
- Role, permission, and AI model administration
