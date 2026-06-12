.PHONY: up down build shell migrate test analyse

up:
	docker compose up -d

down:
	docker compose down

build:
	docker compose build --no-cache

shell:
	docker compose exec app sh

migrate:
	docker compose exec app php artisan migrate

test:
	docker compose exec app composer test

analyse:
	docker compose exec app composer analyse

setup: build up
	docker compose exec app php artisan migrate
	docker compose exec app php artisan db:seed
