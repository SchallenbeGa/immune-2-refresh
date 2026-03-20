# Infrastructure & Deployment

## System Requirements

- **PHP**: 8.2+
- **Node.js**: 16+
- **Python**: 3.10+
- **Database**: MySQL 8.0+ or PostgreSQL
- **Redis**: Required for Queue and Cache

## Deployment Architecture

The application runs as three distinct services that must operate simultaneously:

### 1. Web Service (Laravel)
- **Role**: Serves HTTP requests, API, and WebSocket Handshake.
- **Command**: `php artisan serve` (Dev) or Nginx/PHP-FPM (Prod).
- **Key Config**: `.env` (Database, Redis, Mail settings).

### 2. Python Master & Slaves
- **Role**: Handles heavy AI tasks, Video Rendering, and WebSocket event routing.
- **Location**: `/python_backend`
- **Command**: `python main.py`
    - Starts the Master WebSocket server on port `8765`.
    - Spawns Slave processes.
- **Dependencies**: Listed in `python_backend/requirements.txt` (implied).

### 3. Queue Workers
- **Role**: Processes background jobs (Article Audits, Notifications).
- **Command**: `php artisan queue:work --tries=3`

## Supervisor Configuration (Recommended)

For production, use `supervisord` to manage processes.

```ini
[program:immune-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/immune/artisan queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
numprocs=2

[program:immune-python]
command=python3 /var/www/immune/python_backend/run.py
directory=/var/www/immune/python_backend
autostart=true
autorestart=true
stderr_logfile=/var/log/immune-python.err.log
stdout_logfile=/var/log/immune-python.out.log
```

## Build Process

### Frontend
Assets are compiled using **Vite**.
```bash
npm install
npm run build
```
Generates assets in `public/build/`.

### Composer
```bash
composer install --optimize-autoloader --no-dev
php artisan optimize
```

## Root Project Files

### Build & Config
- `composer.json`, `composer.lock`: PHP usage dependencies.
- `package.json`, `package-lock.json`: Node.js dependencies.
- `vite.config.js`: Vite build configuration.
- `tailwind.config.js`: Tailwind CSS configuration.
- `postcss.config.js`: PostCSS configuration.
- `phpunit.xml`: PHPUnit testing configuration.
- `supervisord.conf`: Supervisor process manager config.
- `docker-compose.yml` (if present): Docker setup.

### Environment
- `.env`: Environment variables.
- `.env.example`: Template for environment variables.
- `.gitignore`: Git exclusion rules.
- `.editorconfig`: Editor coding style rules.
- `.gitattributes`: Git attribute settings.

### Scripts
- `artisan`: Laravel CLI entry point.
- `translations.json`: Translation strings.
- `words.json`: Default word list.

### Required Environment Variables

Beyond standard Laravel `.env` entries, the following are required:

| Variable | Description | Required |
|----------|-------------|----------|
| `INTERNAL_SERVICE_TOKEN` | Token for service-to-service auth | **Yes** |
| `OPENAI_API_KEY` | OpenAI API key for AI features | Yes (for AI) |
| `OLLAMA_ENABLED` | Enable Ollama as LLM fallback | No (default: true) |
| `OLLAMA_BASE_URL` | Ollama server URL | No (default: localhost:11434) |
| `OLLAMA_MODEL` | Ollama model name | No (default: gemma3:latest) |
| `NTFY_ENABLED` | Enable ntfy.sh notifications (fallback; configurable in Admin → Notifications) | No (default: false) |
| `NTFY_CHANNEL` | ntfy.sh channel name (fallback; configurable in Admin → Notifications) | No |
