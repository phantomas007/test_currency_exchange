COMPOSE  = docker compose
PHP      = $(COMPOSE) exec php php
COMPOSER = $(COMPOSE) exec php composer
CONSOLE  = $(PHP) bin/console
BIN      = $(COMPOSE) exec php ./vendor/bin

# Окружение: dev (по умолчанию) | prod
ENV ?= dev

APP_ENV   = $(if $(filter prod,$(ENV)),prod,dev)
APP_DEBUG = $(if $(filter prod,$(ENV)),0,1)

GREEN  = \033[0;32m
YELLOW = \033[0;33m
CYAN   = \033[0;36m
RED    = \033[0;31m
BOLD   = \033[1m
RESET  = \033[0m

.DEFAULT_GOAL := help

.PHONY: help build up down stop restart logs ps shell \
        init install update \
        console cc warmup \
        db-create db-drop db-reset migrate migration-diff migration-status fixtures \
        cs-check cs-fix phpstan lint test \
        _wait-db

# ─── Help ─────────────────────────────────────────────────────────────────────

help: ## Показать список команд
	@echo ""
	@echo "  $(BOLD)Использование:$(RESET) make $(CYAN)<команда>$(RESET) [ENV=dev|prod]"
	@echo ""
	@echo "  $(BOLD)$(YELLOW)Docker:$(RESET)"
	@grep -E '^(build|up|down|stop|restart|logs|ps|shell):.*?## .*$$' $(MAKEFILE_LIST) \
	  | awk 'BEGIN {FS = ":.*?## "}; {printf "    $(CYAN)%-20s$(RESET) %s\n", $$1, $$2}'
	@echo ""
	@echo "  $(BOLD)$(YELLOW)Проект:$(RESET)"
	@grep -E '^(init|install|update):.*?## .*$$' $(MAKEFILE_LIST) \
	  | awk 'BEGIN {FS = ":.*?## "}; {printf "    $(CYAN)%-20s$(RESET) %s\n", $$1, $$2}'
	@echo ""
	@echo "  $(BOLD)$(YELLOW)Symfony:$(RESET)"
	@grep -E '^(console|cc|warmup):.*?## .*$$' $(MAKEFILE_LIST) \
	  | awk 'BEGIN {FS = ":.*?## "}; {printf "    $(CYAN)%-20s$(RESET) %s\n", $$1, $$2}'
	@echo ""
	@echo "  $(BOLD)$(YELLOW)База данных:$(RESET)"
	@grep -E '^(db-create|db-drop|db-reset|migrate|migration-diff|migration-status|fixtures):.*?## .*$$' $(MAKEFILE_LIST) \
	  | awk 'BEGIN {FS = ":.*?## "}; {printf "    $(CYAN)%-20s$(RESET) %s\n", $$1, $$2}'
	@echo ""
	@echo "  $(BOLD)$(YELLOW)Качество кода:$(RESET)"
	@grep -E '^(cs-check|cs-fix|phpstan|lint|test):.*?## .*$$' $(MAKEFILE_LIST) \
	  | awk 'BEGIN {FS = ":.*?## "}; {printf "    $(CYAN)%-20s$(RESET) %s\n", $$1, $$2}'
	@echo ""
	@echo "  $(BOLD)Примеры:$(RESET)"
	@echo "    $(CYAN)make init$(RESET)                    # Первый запуск проекта"
	@echo "    $(CYAN)make up$(RESET)                      # Запустить контейнеры"
	@echo "    $(CYAN)make console CMD=\"cache:clear\"$(RESET) # Symfony console"
	@echo "    $(CYAN)make migrate ENV=prod$(RESET)        # Миграции в prod"
	@echo ""

# ─── Docker ───────────────────────────────────────────────────────────────────

build: ## Собрать Docker-образы
	@echo "$(CYAN)▶ Сборка образов...$(RESET)"
	@$(COMPOSE) build
	@echo "$(GREEN)  ✔ Образы собраны$(RESET)"

up: ## Запустить контейнеры (detached)
	@echo "$(CYAN)▶ Запуск контейнеров...$(RESET)"
	@$(COMPOSE) up -d
	@echo "$(GREEN)  ✔ Контейнеры запущены$(RESET)"

down: ## Остановить и удалить контейнеры
	@echo "$(CYAN)▶ Остановка контейнеров...$(RESET)"
	@$(COMPOSE) down
	@echo "$(GREEN)  ✔ Готово$(RESET)"

stop: ## Остановить контейнеры (без удаления)
	@echo "$(CYAN)▶ Остановка...$(RESET)"
	@$(COMPOSE) stop
	@echo "$(GREEN)  ✔ Контейнеры остановлены$(RESET)"

restart: ## Перезапустить PHP-контейнер
	@echo "$(CYAN)▶ Перезапуск PHP...$(RESET)"
	@$(COMPOSE) restart php
	@echo "$(GREEN)  ✔ PHP перезапущен$(RESET)"

logs: ## Следить за логами контейнеров (Ctrl+C для выхода)
	@$(COMPOSE) logs -f

ps: ## Показать статус контейнеров
	@$(COMPOSE) ps

shell: ## Открыть sh-сессию в PHP-контейнере
	@$(COMPOSE) exec php sh

# ─── Project ──────────────────────────────────────────────────────────────────

init: ## Первый запуск: build + up + composer install
	@echo ""
	@echo "$(BOLD)$(GREEN)══════════════════════════════════════════$(RESET)"
	@echo "$(BOLD)$(GREEN)  ИНИЦИАЛИЗАЦИЯ ПРОЕКТА  [ENV=$(ENV)]$(RESET)"
	@echo "$(BOLD)$(GREEN)══════════════════════════════════════════$(RESET)"
	@echo ""

	@if [ ! -f .env ]; then \
		cp .env.example .env; \
		echo "$(GREEN)  ✔ Создан .env из .env.example$(RESET)"; \
		echo "$(YELLOW)  ! Проверьте .env и задайте APP_SECRET$(RESET)"; \
	fi

	@echo "$(CYAN)▶ [1/3] Сборка образов...$(RESET)"
	@$(COMPOSE) build
	@echo "$(GREEN)  ✔ Образы собраны$(RESET)"
	@echo ""

	@echo "$(CYAN)▶ [2/3] Запуск контейнеров (ожидание готовности MySQL)...$(RESET)"
	@$(COMPOSE) up -d
	@$(MAKE) _wait-db
	@echo ""

	@echo "$(CYAN)▶ [3/3] Установка зависимостей Composer...$(RESET)"
	@$(COMPOSER) install --no-interaction
	@echo "$(GREEN)  ✔ Зависимости установлены$(RESET)"
	@echo ""

	@echo "$(BOLD)$(GREEN)══════════════════════════════════════════$(RESET)"
	@echo "$(BOLD)$(GREEN)  ✔ ГОТОВО  →  https://localhost$(RESET)"
	@echo "$(BOLD)$(GREEN)══════════════════════════════════════════$(RESET)"
	@echo ""

install: ## Установить зависимости Composer
	@echo "$(CYAN)▶ composer install [ENV=$(ENV)]...$(RESET)"
	@if [ "$(ENV)" = "prod" ]; then \
		$(COMPOSER) install --no-dev --optimize-autoloader --no-interaction; \
	else \
		$(COMPOSER) install --no-interaction; \
	fi
	@echo "$(GREEN)  ✔ Зависимости установлены$(RESET)"

update: ## Обновить зависимости Composer
	@echo "$(CYAN)▶ composer update...$(RESET)"
	@$(COMPOSER) update --no-interaction
	@echo "$(GREEN)  ✔ Зависимости обновлены$(RESET)"

# ─── Symfony ──────────────────────────────────────────────────────────────────

console: ## Выполнить консольную команду: make console CMD="cache:clear"
	@$(CONSOLE) $(CMD)

cc: ## Очистить кеш Symfony
	@echo "$(CYAN)▶ Очистка кеша [APP_ENV=$(APP_ENV)]...$(RESET)"
	@$(COMPOSE) exec -e APP_ENV=$(APP_ENV) -e APP_DEBUG=$(APP_DEBUG) php php bin/console cache:clear
	@echo "$(GREEN)  ✔ Кеш очищен$(RESET)"

warmup: ## Прогреть кеш Symfony
	@echo "$(CYAN)▶ Прогрев кеша [APP_ENV=$(APP_ENV)]...$(RESET)"
	@$(COMPOSE) exec -e APP_ENV=$(APP_ENV) -e APP_DEBUG=$(APP_DEBUG) php php bin/console cache:warmup
	@echo "$(GREEN)  ✔ Кеш прогрет$(RESET)"

# ─── Database ─────────────────────────────────────────────────────────────────

db-create: ## Создать базу данных
	@echo "$(CYAN)▶ Создание БД...$(RESET)"
	@$(CONSOLE) doctrine:database:create --if-not-exists
	@echo "$(GREEN)  ✔ БД создана$(RESET)"

db-drop: ## Удалить базу данных
	@echo "$(CYAN)▶ Удаление БД...$(RESET)"
	@$(CONSOLE) doctrine:database:drop --force --if-exists
	@echo "$(GREEN)  ✔ БД удалена$(RESET)"

db-reset: ## Удалить Docker-том БД и пересоздать с нуля
	@echo "$(CYAN)▶ Сброс БД (удаление Docker-тома)...$(RESET)"
	@$(COMPOSE) down -v
	@echo "$(GREEN)  ✔ Том удалён — запустите make up && make migrate$(RESET)"

migrate: ## Выполнить миграции
	@echo "$(CYAN)▶ Миграции [APP_ENV=$(APP_ENV)]...$(RESET)"
	@$(COMPOSE) exec -e APP_ENV=$(APP_ENV) php php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
	@echo "$(GREEN)  ✔ Миграции выполнены$(RESET)"

migration-diff: ## Создать миграцию по изменениям в сущностях
	@echo "$(CYAN)▶ Создание миграции...$(RESET)"
	@$(CONSOLE) doctrine:migrations:diff
	@echo "$(GREEN)  ✔ Миграция создана$(RESET)"

migration-status: ## Статус миграций
	@$(CONSOLE) doctrine:migrations:status

fixtures: ## Загрузить фикстуры (только dev)
	@if [ "$(ENV)" = "prod" ]; then \
		echo "$(RED)  ✘ Фикстуры недоступны в prod$(RESET)"; exit 1; \
	fi
	@echo "$(CYAN)▶ Загрузка фикстур...$(RESET)"
	@$(CONSOLE) doctrine:fixtures:load --no-interaction
	@echo "$(GREEN)  ✔ Фикстуры загружены$(RESET)"

# ─── Code Quality ─────────────────────────────────────────────────────────────

cs-check: ## Проверить стиль кода PHP CS Fixer (dry-run)
	@echo "$(CYAN)▶ PHP CS Fixer (dry-run)...$(RESET)"
	@$(BIN)/php-cs-fixer fix --dry-run --diff --ansi; \
	  if [ $$? -eq 0 ]; then echo "$(GREEN)  ✔ Стиль кода в порядке$(RESET)"; \
	  else echo "$(RED)  ✘ Нарушения стиля. Запустите: make cs-fix$(RESET)"; exit 1; fi

cs-fix: ## Автоматически исправить стиль кода
	@echo "$(CYAN)▶ PHP CS Fixer (fix)...$(RESET)"
	@$(BIN)/php-cs-fixer fix --ansi
	@echo "$(GREEN)  ✔ Стиль кода исправлен$(RESET)"

phpstan: ## Статический анализ PHPStan
	@echo "$(CYAN)▶ PHPStan...$(RESET)"
	@$(BIN)/phpstan analyse --ansi --memory-limit=256M; \
	  if [ $$? -eq 0 ]; then echo "$(GREEN)  ✔ Статический анализ пройден$(RESET)"; \
	  else echo "$(RED)  ✘ PHPStan нашёл ошибки$(RESET)"; exit 1; fi

lint: ## Запустить все линтеры (cs-check + phpstan)
	@echo "$(BOLD)$(CYAN)  Линтеры:$(RESET)"
	@$(MAKE) cs-check
	@$(MAKE) phpstan
	@echo "$(BOLD)$(GREEN)  ✔ Все проверки пройдены$(RESET)"

test: ## Запустить тесты PHPUnit
	@echo "$(CYAN)▶ PHPUnit...$(RESET)"
	@$(BIN)/phpunit --colors=always; \
	  if [ $$? -eq 0 ]; then echo "$(GREEN)  ✔ Тесты пройдены$(RESET)"; \
	  else echo "$(RED)  ✘ Есть упавшие тесты$(RESET)"; exit 1; fi

# ─── Internal ─────────────────────────────────────────────────────────────────

_wait-db:
	@i=0; \
	until $(COMPOSE) exec -T db mysqladmin ping -h localhost --silent 2>/dev/null; do \
	  i=$$((i+1)); \
	  if [ $$i -ge 30 ]; then \
	    echo "$(RED)  ✘ MySQL не ответил за 30 секунд$(RESET)"; exit 1; \
	  fi; \
	  printf "$(YELLOW)    Ожидание MySQL... (%d/30)\r$(RESET)" $$i; \
	  sleep 1; \
	done; \
	echo "$(GREEN)  ✔ MySQL готов$(RESET)"
