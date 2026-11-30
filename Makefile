RUN = docker compose run --rm app

.PHONY: build install test lint analyse serve shell
build:    ; docker compose build
install:  ; $(RUN) composer install
test:     ; $(RUN) vendor/bin/pest
lint:     ; $(RUN) vendor/bin/pint
analyse:  ; $(RUN) vendor/bin/phpstan analyse --memory-limit=1G
serve:    ; docker compose run --rm --service-ports app composer serve
shell:    ; $(RUN) bash
