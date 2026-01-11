.PHONY: up down build restart logs clean help ps stop start

COMPOSE = $(shell command -v docker-compose >/dev/null 2>&1 && echo docker-compose || echo docker compose)
DOCKER = docker

up: ## Start the server on port 8080
	$(COMPOSE) up -d
	@echo "✅ Server started at http://localhost:8080"

down: ## Stop the server
	$(COMPOSE) down
	@echo "✅ Server stopped"

build: ## Build Docker images
	$(COMPOSE) build
	@echo "✅ Images built"

restart: ## Restart the server
	$(COMPOSE) restart
	@echo "✅ Server restarted"

logs: ## View server logs
	$(COMPOSE) logs -f

clean: ## Stop and remove containers, volumes, and images
	$(COMPOSE) down -v --rmi all
	@echo "✅ Cleanup completed"

ps: ## Show running containers
	$(COMPOSE) ps

stop: ## Stop the server (alias for down)
	$(COMPOSE) stop

start: ## Start the server (without rebuild)
	$(COMPOSE) start
	@echo "✅ Server started at http://localhost:8080"

