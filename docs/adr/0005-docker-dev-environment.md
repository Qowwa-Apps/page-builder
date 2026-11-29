# ADR-0005: Docker-based development environment

**Status:** accepted · 2026-11-26

## Context
Neither PHP nor Composer is installed on the main development machine; Docker is.

## Decision
`docker/Dockerfile` (PHP 8.3 CLI + Composer + Node 22), `compose.yaml` and a `Makefile` wrap every command (`make test|lint|analyse|serve|shell`). The Workbench app (Testbench) is the manual test harness at `http://localhost:8000/admin` with two sample site themes.

## Consequences
+ Reproducible for the whole team; CI mirrors the same commands.
− First build downloads images. Filament assets must be published (`testbench filament:assets`, part of `composer serve`).
