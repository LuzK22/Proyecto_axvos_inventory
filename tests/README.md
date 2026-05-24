# Suite de QA — AXVOS Inventory

Sprint 3 establece la base de tests automatizados antes de refactorizar módulos críticos
(ActaController, BaseAssetController, etc.).

## Cómo ejecutar

```bash
# Todos los tests
php artisan test

# Solo seguridad (prioridad alta — deben pasar siempre)
php artisan test --filter=Security
php artisan test tests/Feature/Security

# Solo módulos (smoke happy-path)
php artisan test tests/Feature/Modules

# Solo unit tests
php artisan test --testsuite=Unit

# Un test específico
php artisan test --filter=BackupDownloadTest
php artisan test --filter=SignatureEndpointTest::test_throttle_blocks_after_10_requests_per_minute

# Cobertura (requiere Xdebug o PCOV instalado)
php artisan test --coverage --min=60

# Modo paralelo (acelera ~3x con pcov, requiere brianium/paratest)
php artisan test --parallel
```

## Estructura

```
tests/
├── Concerns/                      # Traits reusables (ActsAsRole, alias SeedsRolesAndPermissions)
├── Feature/
│   ├── Auth/                      # Tests de login throttle (LoginThrottleTest pasa)
│   │                              # Otros (AuthenticationTest, RegistrationTest, ProfileTest)
│   │                              # son scaffolding Breeze — rutas no existen en este AdminLTE.
│   ├── Modules/                   # Smoke CRUD: Asset, Collaborator, Assignment
│   └── Security/                  # ⭐ Suite crítica — debe pasar al 100%
│       ├── ActaPermissionsTest
│       ├── AssetIdorTest          # IDOR cross-categoría TI/OTRO
│       ├── BackupDownloadTest
│       ├── GlobalSearchPermissionTest
│       ├── OnlyOfficeCallbackTest
│       ├── SignatureEndpointTest
│       └── UserPolicyTest         # Anti-escalada de privilegios (Sprint 2)
├── Unit/
│   ├── Models/                    # ActaSignatureTest, CollaboratorTest
│   └── Support/                   # SafeHttpTest (SSRF guard)
├── SeedsRolesAndPermissions.php   # Helpers makeUser/makeAsset/makeCollaborator/...
└── TestCase.php
```

## Configuración del entorno de tests

Definida en `phpunit.xml` (override sobre `.env`):

| Variable | Valor | Por qué |
|---|---|---|
| `APP_ENV` | testing | Activa branches "if testing" |
| `APP_URL` | http://localhost | Evita prefijo `/axvos-inventory/public` que rompe URLs en tests |
| `DB_CONNECTION` | sqlite | Aislamiento total |
| `DB_DATABASE` | :memory: | Migraciones en RAM, fresh por test (RefreshDatabase) |
| `BCRYPT_ROUNDS` | 4 | ~30x más rápido que prod (12) — sigue siendo seguro para tests |
| `CACHE_STORE` | array | Sin escribir en disco |
| `SESSION_DRIVER` | array | Sin escribir en disco |
| `QUEUE_CONNECTION` | sync | Jobs ejecutan inline |
| `MAIL_MAILER` | array | `Mail::fake()` por defecto |
| `AXVOS_DATA_PEPPER` | test-pepper-... | Pepper estable para hashes deterministas |

## Helpers principales

### `Tests\SeedsRolesAndPermissions` (trait)
- `seedRolesAndPermissions()` — siembra `PermissionsSeeder` + `RolesSeeder` + invalida caché.
- `makeUser(?string $role = null, array $overrides = [])` — usuario con consent registrado.
- `makeBranch()`, `makeAssetType()`, `makeAsset()`, `makeCollaborator()`, `makeAssignment()`, `makeActa()`.

### `Tests\Concerns\ActsAsRole` (trait)
- `actingAsRole(string $role, array $extraPerms = [])` — crea, asigna rol, autentica y devuelve el User.

## Factories disponibles

- `UserFactory`, `BranchFactory`, `StatusFactory`, `AssetTypeFactory` (`->ti()`, `->otro()`),
  `AssetFactory`, `CollaboratorFactory`, `AssignmentFactory`, `ActaFactory`,
  `ActaSignatureFactory` (`->expired()`, `->signed()`).

> Nota: la mayoría de los tests existentes usan los helpers `make*` del trait porque
> garantizan datos canónicos (Status por nombre, branch único). Las factories están
> disponibles para tests futuros con `Model::factory()`.

## Tests pre-existentes que fallan (fuera de scope Sprint 3)

Tests de scaffolding Breeze que asumen rutas `/login`, `/register`, `/profile` que este
AdminLTE no expone. Marcados como TODO para limpiar:

- `tests/Feature/Auth/AuthenticationTest.php`
- `tests/Feature/Auth/EmailVerificationTest.php`
- `tests/Feature/Auth/PasswordConfirmationTest.php`
- `tests/Feature/Auth/PasswordResetTest.php`
- `tests/Feature/Auth/PasswordUpdateTest.php`
- `tests/Feature/Auth/RegistrationTest.php`
- `tests/Feature/ProfileTest.php`

## CI

`.github/workflows/tests.yml` ejecuta la suite en push/PR a `main` con matriz PHP 8.2/8.3.
