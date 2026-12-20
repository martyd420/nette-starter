# Contributing

Bug reports and pull requests are welcome. For a larger change, open an issue
first so we can agree on the direction. The starter aims to stay small: a feature
belongs here only if nearly every application needs it.

Before opening a pull request, run:

```bash
composer phpstan
composer cs:check
composer tester
./latte-lint private/app
```

Integration tests are skipped unless you point them to a database of their own,
see [Tests](README.md#tests) in the README. Code, comments and commit messages
are in English; conventions are described in [CLAUDE.md](CLAUDE.md).
