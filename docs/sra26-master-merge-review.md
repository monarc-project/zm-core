# SRA-26 merge of master: resolution and compatibility

Reviewed on 2026-12-07. The active branch is `feature/SRA-26`; the incoming
master revision is `2c62ec4dea9c9e231fe0b3a583d3405248dd22e0`.

## Resolved conflicts

- `config/module.config.php` retains Scenario capability, optional authentication
  and catalogue/package table registrations. It uses master's attribute mapping,
  new table classes and autowired services. Registrations for the removed
  `Model\Db`, `Model\DbCli` and their factories were removed.
- `AuthenticationService` retains Scenario logout revocation and the updated
  RobThree 3 constructor with `Algorithm::Sha1`. Existing UTC expiry and sliding
  token behaviour remain in place.
- The test bootstrap preserves `TESTS_DIR` and its working directory, supports
  `MONARC_TEST_APP_DIR`, and loads master's runtime mapping helper and testing
  environment settings. Its timezone follows master's Europe/Luxembourg setting;
  session code continues to use UTC explicitly.

## Additional corrections

- Converted `ScenarioTemplatePackageLink` to Doctrine attributes. With master's
  `AttributeDriver`, its former annotations would leave the entity undiscovered.
  Column types, lengths, nullability and both unique constraints are preserved.
  The mapping regression uses the actual module driver configuration.
- Kept PSR container interfaces in both entity-manager table factories.
- Declared `endroid/qr-code: ^6.1.3`, matching application master. Core constructs
  its Endroid provider directly; a standalone core installation previously
  lacked this dependency. Older Endroid 4 produces PHP 8.4 nullable-parameter
  deprecations, so it is not used for this merge.
- Aligned PHPUnit's declared version with the existing PHPUnit 10 configuration
  and master application dependencies. Fixed the Scenario package data provider
  and the new 2FA test's authentication constructor arguments.
- Added authentication regression coverage for optional Scenario revocation,
  revocation failure, unknown tokens, sliding expiry, the default core binding
  and an office authentication override through Laminas autowiring.
- Excluded master's migration-only `GuideMigrationTest` from the merged result,
  following workspace instruction 16. Application, entity and table tests remain.

## Validation

Using PHP 8.4.28 and PHPUnit 10.5.67, the full core suite passes:
**283 tests, 1112 assertions**, with no warnings or deprecations.

Composer validation, PSR-2 checks for the resolution/correction files and
`git diff --check` pass. All 133 configured core service/controller registrations
resolve to existing classes. All core PHP files, including migrations, pass
syntax validation. Core's ignored local Composer lock/vendor installation was
updated for these checks; the library still follows its existing policy of not
tracking `composer.lock`.

## Application integration still requires aligned repositories

The core merge is resolved, but this workspace's currently checked-out
FrontOffice and app branches are not yet a compatible PHP 8.4 application set:

- `zm-client` is on `feature/SRA-26` and still uses the removed
  `Monarc\Core\Model\DbCli`, `Model\Table\AbstractEntityTable`,
  `Entity\AbstractEntity`, `Controller\AbstractController` and legacy service
  factories. Direct class-loading checks reproduce the missing `DbCli` and
  `AbstractController` parents.
- FrontOffice `AnrService`/`AnrModelService` still inject the former core question
  tables. `ScenarioMethodContextService` uses the former FrontOffice question
  table, `saveEntity()` and the old `findByAnr()` flow. Reconcile these consumers
  against the refactored FrontOffice master when merging that repository.
- FrontOffice entities still use annotations. Its master entity/table changes
  must accompany the core switch to attributes so inherited mappings and
  controller/service contracts agree.
- The active `zm-backoffice` checkout is `stage`, not its Scenario development
  line. Merge/reconcile the BackOffice development branch with its master before
  validating BackOffice Scenario routes.
- The active `MonarcAppFO` and `MonarcAppBO` development Dockerfiles still install
  PHP 8.1. Core now requires PHP `>=8.4.28 <8.5.0`; those images and the app
  dependency installations need their corresponding master changes.

No application branches, deployment files or databases were changed for this
core-only resolution. No app-container rebuild, migration execution or live
FrontOffice/BackOffice acceptance result is claimed. Perform those checks once
the corresponding office/application branches are aligned. Keep the incoming
`DropUnusedGuideAnrColumns` migration for the normal local migration run.

The merge commit is left to the operator; no commit is created by this review.
