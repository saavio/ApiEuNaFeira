.PHONY: up down build logs shell artisan migrate fresh test

up:            ## Sobe a stack (build na primeira vez)
	docker compose up -d --build

down:          ## Derruba a stack
	docker compose down

build:         ## Rebuild das imagens
	docker compose build --no-cache

logs:          ## Logs do app (Ctrl+C para sair)
	docker compose logs -f app

shell:         ## Shell dentro do container do app
	docker compose exec app bash

artisan:       ## Uso: make artisan c="route:list"
	docker compose exec app php artisan $(c)

migrate:       ## Roda migrations
	docker compose exec app php artisan migrate

fresh:         ## Recria o banco do zero
	docker compose exec app php artisan migrate:fresh

test:          ## Testes do Laravel
	docker compose exec app php artisan test
