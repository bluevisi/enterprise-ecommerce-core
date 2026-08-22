# Contributing

Thanks for taking the time to contribute. Please read through this guide before opening a pull request or issue.

---

## Local Setup

**Requirements:** Docker, Docker Compose

```bash
git clone https://github.com/bluevisi/enterprise-ecommerce-core.git
cd enterprise-ecommerce-core
cp .env.example .env
docker compose up -d
```

The API will be available at `http://localhost:8080`.

To install PHP dependencies for local tooling (linting, tests outside Docker):

```bash
composer install
```

---

## Branch Naming

| Type | Pattern | Example |
|------|---------|---------|
| New feature | `feature/<short-description>` | `feature/order-cancellation` |
| Bug fix | `fix/<short-description>` | `fix/stock-decrement-race` |
| Documentation | `docs/<short-description>` | `docs/api-reference` |
| Chore / tooling | `chore/<short-description>` | `chore/update-phpunit` |

Branch off `main` and keep your branch short-lived.

---

## Running Tests

All pull requests must pass the full test suite before review.

```bash
composer test
```

If you add new behaviour, add a corresponding test. If you fix a bug, add a test that would have caught it.

---

## Submitting a Pull Request

1. Fork the repository and create your branch from `main`.
2. Make your changes and ensure `composer test` passes.
3. Write a clear PR title using [Conventional Commits](https://www.conventionalcommits.org/) format — `feat:`, `fix:`, `docs:`, `chore:`.
4. Describe *what* changed and *why* in the PR body.
5. Open the pull request against `main`.

A maintainer will review within a few days. Please be patient and responsive to feedback.

---

## Reporting Issues

Open an issue and apply the relevant label:

- `bug` — something is broken or behaving unexpectedly
- `enhancement` — a new feature or improvement to existing behaviour
- `good first issue` — well-scoped tasks suitable for first-time contributors
- `question` — not sure if something is a bug or expected behaviour

When reporting a bug, include:
- Steps to reproduce
- Expected vs actual behaviour
- PHP version and environment (Docker / local)

---

## Code Style

- `declare(strict_types=1)` in every PHP file
- PSR-4 autoloading — class names match file names exactly
- No commented-out code, no `var_dump`, no `dd()`
- Keep methods small and focused — if it needs a long comment to explain what it does, consider breaking it up

---

## License

By contributing, you agree that your contributions will be licensed under the [MIT License](LICENSE).
