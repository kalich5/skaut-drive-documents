# AGENTS.md

Guidance for coding agents (Codex, Gemini, Copilot and others) working in this repository.

The full guidance is in **[CLAUDE.md](CLAUDE.md)**: the project, the layout, the commands and the coding rules. The details are in [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md), [docs/TESTING.md](docs/TESTING.md) and [docs/I18N-AND-RELEASE.md](docs/I18N-AND-RELEASE.md).

The rules that matter most:

- `dist/` is the build output. PHPUnit and PHPStan run against it, so run `npm run build` before `npm run test` or `npm run lint`. Never edit or commit `dist/`.
- PHP 8.3+ with `declare( strict_types = 1 );`. phpcs (WPCS + Slevomat, cognitive complexity ≤ 12), PHPStan level 8 and PHPMD must pass.
- Third-party PHP classes are only used with the `Sgdd\Vendor\` prefix.
- Every Google Drive ID coming from a block attribute or a request goes through `Drive::check_path()`.
- PHPUnit tests need `@covers` and use `Drive_Fixtures`, never real requests to Google.
- After changing user-facing strings, run `npm run i18n:update` and translate the new entries in `languages/skaut-drive-documents-cs_CZ.po`.
