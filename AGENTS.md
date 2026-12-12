# AI Contribution Guidelines

Guidelines for AI assistants and LLMs working on the Splash Sync Plugin for Sylius.
`CLAUDE.md` and `llms.txt` point to this file: keep every guideline here.

## Project

- Package `splash/sylius-splash-plugin`: the [Splash Sync](https://www.splashsync.com) connector for
  [Sylius](https://sylius.com), the eCommerce framework built on Symfony.
- Shares Sylius data with every other application of a Splash account (ERP, CRM, accounting, marketplaces...).
- Built on `splash/php-bundle` (Symfony bundle of the Splash protocol), `splash/phpcore` (fields, dictionaries,
  helpers) and `splash/scopes` (standard field templates & scopes).
- Supported: PHP 8.1+, Sylius 1.14 and 2.x (Gen 3 of the connector, branch `3.0`).

## Splash Objects

| Object | Class | Sylius entity |
|---|---|---|
| `ThirdParty` | `src/Objects/ThirdParty.php` | Customer |
| `Address` | `src/Objects/Address.php` | Address |
| `Product` | `src/Objects/Product.php` | Product variant (+ parent product) |
| `Category` | `src/Objects/Category.php` | Taxon (products categories) |
| `Order` | `src/Objects/Order.php` | Order |
| `Invoice` | `src/Objects/Invoice.php` | Order, read only |

Order & Invoice share `src/Objects/AbstractOrder.php`.

## Source Layout

```
src/
├── AiTools/              # Splash AI tools (#[AsStandaloneAiTool]), e.g. payment methods capability
├── DependencyInjection/  # Bundle configuration tree (splash_sylius_splash)
├── Dictionary/           # Constants & default mappings (payment methods, shipment states...)
├── EventListener/        # Doctrine listeners: commit changes to Splash
├── Helpers/              # Stateless helpers
├── Models/Locator/       # Locator traits, one per domain
├── Objects/              # Splash objects, one sub-folder of traits per object
├── Phpunit/              # Reusable test traits
├── Resources/config/     # Symfony services
├── Resources/docs/       # User documentation (en & fr)
└── Services/             # Business logic, one folder per domain
    ├── Address/  Category/  Customer/  Order/  Product/
    ├── System/           # Configuration, channels, taxes, units, payments
    └── SyliusSplashLocator.php
tests/Core/               # PHPUnit unit tests (UnitXX...Test.php)
```

## Architecture Rules

- **Objects stay thin**: object classes are built from traits (`CoreTrait`, `CrudTrait`, `ObjectsListTrait`...),
  one trait per group of fields. Business logic goes to a manager in `src/Services/{Domain}/`.
- **Services Locator**: objects reach managers through `SyliusSplashLocator` (`$this->locator->getXxxManager()`),
  defined by the traits of `src/Models/Locator/`. A new manager gets a getter in the matching locator trait.
  Keep object constructors to their repository, entity manager & locator.
- **Bundle configuration**: read only through `Services/System/ConfigurationManager`.
  Default mappings live in `src/Dictionary/` and the user configuration is merged over them (`array_replace`).
  Optional behaviours go under `features` (`logistic`, `multi_shipments`).
- **Field templates first**: create fields from `splash/scopes` templates (`createFromTemplate()`).
  Do not override what a template defines (type, microdata, choices).
  Use `toolkit` MCP tools `listFieldTemplates` / `getFieldTemplate` / `getScope` to find them.
- **Microdata is a contract**: changing a field id, type or microdata breaks users' mappings.
  Flag every such change explicitly.
- **Splash dictionaries**: use `splash/phpcore` dictionaries (order & shipment statuses, payment methods) and
  helpers (e.g. `ShipmentContentsHelper` for parcels contents). Never hardcode reusable strings.
- **Multi-versions**: the same code runs on Sylius 1.14 and 2.x. Use interfaces available on all versions
  (e.g. `OrderItemUnit::getShippable()`), and check on every container.

## Coding Standards

- PSR-12, strict typing of parameters, returns and properties.
- Every PHP file starts with the Splash Sync license header.
- Every method and property has a multi-line PHPDoc (`@inheritDoc` when overriding).
- Members ordered by visibility: public, then protected, then private.
- Visual separators `//====================================================================//` for blocks.
- Code, comments and docs in English. User docs are written in English and French.
- YAML values aligned in columns.

## Development Environment

Docker Compose starts one Sylius container per supported version, plus a Splash toolkit:

| Container | Sylius |
|---|---|
| `latest.sylius.local` | latest (2.3) |
| `v2-2.sylius.local` | 2.2 |
| `v2-0.sylius.local` | 2.0 |
| `v1-14.sylius.local` | 1.14 |
| `toolkit.sylius.local` | Splash toolkit (MCP server `toolkit`) |

The module sources are mounted in each container. Inside a container, `make` lists the commands:

- `make module`: install the module from local sources (+ test configuration);
- `make db`: reset the RAM database from the image template;
- `make test`: run the complete Splash test suite (fresh database first).

From the host, `make module` and `make test` run in all running containers.
Fast local tests only, in a container:

```bash
make db; APP_ENV=test APP_DEBUG=0 php -d error_reporting="E_ALL & ~E_DEPRECATED" vendor/bin/phpunit --testsuite Local --no-coverage
```

## Quality

GrumPHP via `badpixxel/php-sdk`, suites `travis` (lint, phpcs, phpmd, phpcpd), `csfixer` and `phpstan`.
All must be green before any commit. Auto-fix code style with:

```bash
php vendor/bin/php-cs-fixer --allow-risky=yes --config=vendor/badpixxel/php-sdk/phpcs/cs.splashsync.php fix
```

## Tests

- `tests/Core/UnitXX{Name}Test.php`: unit tests, extend `KernelTestCase`, use `src/Phpunit/` traits.
- Native assertions as `Assert::assert*()`, custom ones as `$this->assert*()`.
- `make test` also runs the Splash validator & bundle suites: every object & field is tested for read/write.
- A change is done when tests are green on all 4 Sylius versions.

## Documentation

- User docs: `src/Resources/docs/` (`*.en.md` and `*.fr.md`, front matter required), published on
  [GitHub Pages](https://splashsync.github.io/Sylius-Bundle/).
- Layout: `1-overview` sells the connector (benefits in short paragraphs, compatibility table, no technique);
  `start/` holds the installation and the main configuration parameters only; `doc/` has one page per topic
  (products, categories, customers, orders, payments, shipping, invoices), with fields, behaviours & detailed
  configuration, then the complete configuration reference (`doc/8-configuration`). Format & tone rules: `splash-connector` skill, `references/module-documentation.md`.
- `en` and `fr` are both native: never add `translation:` keys to their front matter.
- Update the configuration table (`start/2-configuration.*.md`), the configuration reference
  (`doc/8-configuration.*.md`) and the matching `doc/` page with every configuration change.

## Git

- Never commit or push on your own: prepare the changes, run quality and tests, stage them, then report.
- No AI attribution in commits, merge requests or code.
