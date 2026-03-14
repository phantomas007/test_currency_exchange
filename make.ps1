param(
    [Parameter(Position = 0)]
    [string]$Command = "help",

    [ValidateSet("dev", "prod")]
    [string]$ENV = "dev",

    [string]$CMD = ""
)

[Console]::OutputEncoding = [System.Text.Encoding]::UTF8
chcp 65001 | Out-Null

# Colors
function Write-Step  { param([string]$msg) Write-Host "  >> $msg" -ForegroundColor Cyan }
function Write-Ok    { param([string]$msg) Write-Host "  v  $msg" -ForegroundColor Green }
function Write-Fail  { param([string]$msg) Write-Host "  x  $msg" -ForegroundColor Red; exit 1 }
function Write-Info  { param([string]$msg) Write-Host "  i  $msg" -ForegroundColor Yellow }
function Write-Title {
    param([string]$msg)
    Write-Host ""
    Write-Host "  == $msg ==" -ForegroundColor Magenta
    Write-Host ""
}
function Write-Banner {
    param([string]$msg)
    $line = "=" * 46
    Write-Host ""
    Write-Host "  $line" -ForegroundColor Green
    Write-Host "  $msg" -ForegroundColor Green
    Write-Host "  $line" -ForegroundColor Green
    Write-Host ""
}

# Environment
$IS_PROD   = ($ENV -eq "prod")
$APP_ENV   = if ($IS_PROD) { "prod" } else { "dev" }
$APP_DEBUG = if ($IS_PROD) { "0"    } else { "1"   }

$EXEC_PHP = "docker compose exec -e APP_ENV=$APP_ENV -e APP_DEBUG=$APP_DEBUG php"

# Helpers
function Invoke-Cmd {
    param([string]$expression)
    Invoke-Expression $expression
    if ($LASTEXITCODE -ne 0) { Write-Fail "Command failed: $expression" }
}

function Wait-ForDb {
    Write-Step "Waiting for MySQL..."
    $i = 0
    while ($true) {
        $null = docker compose exec -T db mysqladmin ping -h localhost --silent 2>&1
        if ($LASTEXITCODE -eq 0) { Write-Ok "MySQL is ready"; break }
        $i++
        if ($i -ge 30) { Write-Fail "MySQL did not respond in 30 seconds" }
        Write-Host "    Waiting for MySQL... ($i/30)`r" -NoNewline -ForegroundColor Yellow
        Start-Sleep -Seconds 1
    }
}

# ---- Docker ------------------------------------------------------------------

function Cmd-Build {
    Write-Title "Building Docker images"
    Invoke-Cmd "docker compose build"
    Write-Ok "Images built"
}

function Cmd-Up {
    Write-Title "Starting containers"
    Invoke-Cmd "docker compose up -d"
    Write-Ok "Containers started"
}

function Cmd-Down {
    Write-Title "Stopping and removing containers"
    Invoke-Cmd "docker compose down"
    Write-Ok "Done"
}

function Cmd-Stop {
    Write-Title "Stopping containers"
    Invoke-Cmd "docker compose stop"
    Write-Ok "Containers stopped"
}

function Cmd-Restart {
    Write-Title "Restarting PHP container"
    Invoke-Cmd "docker compose restart php"
    Write-Ok "PHP restarted"
}

function Cmd-Logs {
    docker compose logs -f
}

function Cmd-Ps {
    docker compose ps
}

function Cmd-Shell {
    docker compose exec php sh
}

# ---- Project -----------------------------------------------------------------

function Cmd-Init {
    Write-Banner "INITIALIZING PROJECT  [ENV=$ENV]"

    if (-not (Test-Path ".env")) {
        if (Test-Path ".env.example") {
            Copy-Item ".env.example" ".env"
            Write-Ok "Created .env from .env.example"
            Write-Info "Review .env and set APP_SECRET"
        } else {
            Write-Fail ".env.example not found"
        }
    }

    Write-Step "[1/3] Building images..."
    Invoke-Cmd "docker compose build"
    Write-Ok "Images built"

    Write-Step "[2/3] Starting containers (waiting for MySQL)..."
    Invoke-Cmd "docker compose up -d"
    Wait-ForDb

    Write-Step "[3/3] Installing Composer dependencies..."
    Invoke-Cmd "docker compose exec php composer install --no-interaction"
    Write-Ok "Dependencies installed"

    Write-Banner "READY  ->  https://localhost"
}

function Cmd-Install {
    Write-Title "Installing Composer dependencies [ENV=$ENV]"
    if ($IS_PROD) {
        Invoke-Cmd "docker compose exec php composer install --no-dev --optimize-autoloader --no-interaction"
    } else {
        Invoke-Cmd "docker compose exec php composer install --no-interaction"
    }
    Write-Ok "Dependencies installed"
}

function Cmd-Update {
    Write-Title "Updating Composer dependencies"
    Invoke-Cmd "docker compose exec php composer update --no-interaction"
    Write-Ok "Dependencies updated"
}

# ---- Symfony -----------------------------------------------------------------

function Cmd-Console {
    if (-not $CMD) { Write-Fail "Specify a command: .\make console -CMD 'cache:clear'" }
    Write-Title "bin/console $CMD"
    Invoke-Cmd "$EXEC_PHP php bin/console $CMD"
}

function Cmd-CacheClear {
    Write-Title "Clearing cache [ENV=$ENV]"
    Invoke-Cmd "$EXEC_PHP php bin/console cache:clear"
    Write-Ok "Cache cleared"
}

function Cmd-Warmup {
    Write-Title "Warming up cache [ENV=$ENV]"
    Invoke-Cmd "$EXEC_PHP php bin/console cache:warmup"
    Write-Ok "Cache warmed up"
}

# ---- Database ----------------------------------------------------------------

function Cmd-DbCreate {
    Write-Title "Creating database"
    Invoke-Cmd "docker compose exec php php bin/console doctrine:database:create --if-not-exists"
    Write-Ok "Database created"
}

function Cmd-DbDrop {
    Write-Title "Dropping database"
    Invoke-Cmd "docker compose exec php php bin/console doctrine:database:drop --force --if-exists"
    Write-Ok "Database dropped"
}

function Cmd-DbReset {
    Write-Title "Resetting database (removing Docker volume)"
    Invoke-Cmd "docker compose down -v"
    Write-Ok "Volume removed. Run: .\make up  then  .\make migrate"
}

function Cmd-Migrate {
    Write-Title "Running migrations [ENV=$ENV]"
    Invoke-Cmd "$EXEC_PHP php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration"
    Write-Ok "Migrations done"
}

function Cmd-MigrationDiff {
    Write-Title "Generating migration from entity changes"
    Invoke-Cmd "docker compose exec php php bin/console doctrine:migrations:diff"
    Write-Ok "Migration created"
}

function Cmd-MigrationStatus {
    Write-Title "Migration status"
    docker compose exec php php bin/console doctrine:migrations:status
}

function Cmd-Fixtures {
    if ($IS_PROD) { Write-Fail "Fixtures are not available in prod" }
    Write-Title "Loading fixtures [ENV=$ENV]"
    Invoke-Cmd "docker compose exec php php bin/console doctrine:fixtures:load --no-interaction"
    Write-Ok "Fixtures loaded"
}

# ---- Code Quality ------------------------------------------------------------

function Cmd-CsCheck {
    Write-Title "PHP CS Fixer (dry-run)"
    Invoke-Cmd "docker compose exec php ./vendor/bin/php-cs-fixer fix --dry-run --diff --ansi"
    Write-Ok "Code style is clean"
}

function Cmd-CsFix {
    Write-Title "PHP CS Fixer (fix)"
    Invoke-Cmd "docker compose exec php ./vendor/bin/php-cs-fixer fix --ansi"
    Write-Ok "Code style fixed"
}

function Cmd-Phpstan {
    Write-Title "PHPStan"
    Invoke-Cmd "docker compose exec php ./vendor/bin/phpstan analyse --ansi --memory-limit=256M"
    Write-Ok "PHPStan: no errors"
}

function Cmd-Lint {
    Write-Title "Running all linters"

    Write-Step "PHP CS Fixer (dry-run)..."
    $csOut = docker compose exec php ./vendor/bin/php-cs-fixer fix --dry-run --diff --ansi 2>&1
    if ($LASTEXITCODE -ne 0) {
        Write-Host $csOut
        Write-Fail "Style violations found. Run: .\make cs-fix"
    }
    Write-Ok "CS Fixer: OK"

    Write-Step "PHPStan..."
    $stanOut = docker compose exec php ./vendor/bin/phpstan analyse --ansi --memory-limit=256M 2>&1
    if ($LASTEXITCODE -ne 0) {
        Write-Host $stanOut
        Write-Fail "PHPStan found errors"
    }
    Write-Ok "PHPStan: OK"
    Write-Ok "All checks passed"
}

function Cmd-Test {
    Write-Title "PHPUnit"
    Invoke-Cmd "docker compose exec php ./vendor/bin/phpunit --colors=always"
    Write-Ok "All tests passed"
}

# ---- Help --------------------------------------------------------------------

function Cmd-Help {
    Write-Host ""
    Write-Host "  Usage: " -NoNewline
    Write-Host ".\make <command> [-ENV dev|prod] [-CMD '...']" -ForegroundColor Cyan
    Write-Host ""

    Write-Host "  Docker:" -ForegroundColor Yellow
    @(
        ("build",            "Build Docker images"),
        ("up",               "Start containers (detached)"),
        ("down",             "Stop and remove containers"),
        ("stop",             "Stop containers"),
        ("restart",          "Restart PHP container"),
        ("logs",             "Follow container logs (Ctrl+C to exit)"),
        ("ps",               "Show container status"),
        ("shell",            "Open sh session in PHP container")
    ) | ForEach-Object {
        Write-Host ("    {0,-22}" -f $_[0]) -ForegroundColor Cyan -NoNewline
        Write-Host $_[1]
    }

    Write-Host ""
    Write-Host "  Project:" -ForegroundColor Yellow
    @(
        ("init",             "First run: build + up + composer install"),
        ("install",          "Run composer install"),
        ("update",           "Run composer update")
    ) | ForEach-Object {
        Write-Host ("    {0,-22}" -f $_[0]) -ForegroundColor Cyan -NoNewline
        Write-Host $_[1]
    }

    Write-Host ""
    Write-Host "  Symfony:" -ForegroundColor Yellow
    @(
        ("console",          "Run Symfony console: .\make console -CMD 'cache:clear'"),
        ("cc",               "Clear cache"),
        ("warmup",           "Warm up cache")
    ) | ForEach-Object {
        Write-Host ("    {0,-22}" -f $_[0]) -ForegroundColor Cyan -NoNewline
        Write-Host $_[1]
    }

    Write-Host ""
    Write-Host "  Database:" -ForegroundColor Yellow
    @(
        ("db-create",        "Create database"),
        ("db-drop",          "Drop database"),
        ("db-reset",         "Remove Docker DB volume"),
        ("migrate",          "Run migrations"),
        ("migration-diff",   "Generate migration from entity changes"),
        ("migration-status", "Show migration status"),
        ("fixtures",         "Load fixtures (dev only)")
    ) | ForEach-Object {
        Write-Host ("    {0,-22}" -f $_[0]) -ForegroundColor Cyan -NoNewline
        Write-Host $_[1]
    }

    Write-Host ""
    Write-Host "  Code Quality:" -ForegroundColor Yellow
    @(
        ("cs-check",         "PHP CS Fixer dry-run"),
        ("cs-fix",           "PHP CS Fixer fix"),
        ("phpstan",          "PHPStan static analysis"),
        ("lint",             "All linters (cs-check + phpstan)"),
        ("test",             "Run PHPUnit tests")
    ) | ForEach-Object {
        Write-Host ("    {0,-22}" -f $_[0]) -ForegroundColor Cyan -NoNewline
        Write-Host $_[1]
    }

    Write-Host ""
    Write-Host "  Examples:" -ForegroundColor Yellow
    Write-Host "    " -NoNewline; Write-Host ".\make init" -ForegroundColor Cyan -NoNewline
    Write-Host "                       # First-time setup"
    Write-Host "    " -NoNewline; Write-Host ".\make up" -ForegroundColor Cyan -NoNewline
    Write-Host "                        # Start containers"
    Write-Host "    " -NoNewline; Write-Host ".\make console -CMD 'cache:clear'" -ForegroundColor Cyan -NoNewline
    Write-Host "  # Symfony console"
    Write-Host "    " -NoNewline; Write-Host ".\make migrate -ENV prod" -ForegroundColor Cyan -NoNewline
    Write-Host "         # Run migrations in prod"
    Write-Host ""
}

# ---- Dispatcher --------------------------------------------------------------

switch ($Command) {
    "build"            { Cmd-Build }
    "up"               { Cmd-Up }
    "down"             { Cmd-Down }
    "stop"             { Cmd-Stop }
    "restart"          { Cmd-Restart }
    "logs"             { Cmd-Logs }
    "ps"               { Cmd-Ps }
    "shell"            { Cmd-Shell }
    "init"             { Cmd-Init }
    "install"          { Cmd-Install }
    "update"           { Cmd-Update }
    "console"          { Cmd-Console }
    "cc"               { Cmd-CacheClear }
    "warmup"           { Cmd-Warmup }
    "db-create"        { Cmd-DbCreate }
    "db-drop"          { Cmd-DbDrop }
    "db-reset"         { Cmd-DbReset }
    "migrate"          { Cmd-Migrate }
    "migration-diff"   { Cmd-MigrationDiff }
    "migration-status" { Cmd-MigrationStatus }
    "fixtures"         { Cmd-Fixtures }
    "cs-check"         { Cmd-CsCheck }
    "cs-fix"           { Cmd-CsFix }
    "phpstan"          { Cmd-Phpstan }
    "lint"             { Cmd-Lint }
    "test"             { Cmd-Test }
    "help"             { Cmd-Help }
    default {
        Write-Host "  x  Unknown command: '$Command'" -ForegroundColor Red
        Write-Host "  Run " -NoNewline
        Write-Host ".\make help" -ForegroundColor Cyan -NoNewline
        Write-Host " for available commands"
        exit 1
    }
}
