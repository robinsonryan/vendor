# Implementation Queue

> Deferred work, captured mid-session, picked up deliberately. Managed by `/queue`;
> convention: `$CLAUDE_HARNESS_DIR/notes/implementation-queue.md`. Hand-editing is fine.

## Queued

### Support Pest 5 / PHPUnit 13 / PHP 8.4+ in the constraint matrix
- **Added**: 2026-08-07 · harness health & efficiency session — apps are queued to upgrade to Pest 5 for Tia; consuming apps can't move until this package allows it
- **Tier**: SOLO
- **Why deferred**: harness-wide decision made first; per-package constraint widening is independent work
- **Context**: current: php ^8.3, pest ^3.0|^4.0. Widen composer constraints to include pest ^5 / phpunit ^13 / php 8.4+ and run the suite on the new matrix. Research + decisions: $CLAUDE_HARNESS_DIR/notes/harness-health-research-2026-08.md

### Three domain assertions fail now that the suite actually runs
- **Added**: 2026-09-13 · Pact build (feat/pact) — the suite had never executed here, so these were invisible
- **Tier**: LIGHT
- **Why deferred**: they are vendor/taxon domain behaviour, not the Pact shape work that surfaced them
- **Context**: `tests/Feature/VendorTest.php` — (1) and (2) "has default type of supplier" / "has default status of active" fail because `VendorFactory` never applies the tag attributes; `VendorData`'s defaults only apply through `CreateVendor`. (3) "can be created as a service provider" fails because taxon stores `service_provider` as `service-provider` (`Str::slug` eats the underscore) — the same underscore bug taxon carries on `fix/underscore-tag-values-in-query-scopes`. Decide per case whether the factory or the assertion is wrong, and whether this package should wait on the taxon fix.

## Blocked

## Archive

### ~~Take taxon 0.5.0, then sweep this package for UUID7 violations~~ — RESOLVED 2026-09-15
- **Resolved by**: `178f923` — the canonical HasUuidPrimaryKey trait lets PostgreSQL generate the key, an upgrade migration sets the uuidv7() default on 0.1.x installs, and taxon is consumed by tag at ^0.6.0. First released in 0.2.0; this entry was filed on a branch that never merged, so it is archived as found done.

- **Added**: 2026-08-17 · UUID7 compliance build, fleet survey. Source contract:
  `~/dev/sites/modern/afwd/docs/plans/uuid7-compliance.md` (§1 fleet state, §2 canonical trait)
- **Tier**: SOLO. One model, one trait line — but the package has never been installed, so
  budget for getting the suite to run at all before the fix itself.
- **Why deferred**: taxon 0.5.0 is being cut in a different repository on the same day this was
  filed. Nothing here can move until it is tagged and pushed.
- **Current state**: `robinsonryan/taxon` `@dev` — an unbounded dev constraint, with **no
  `composer.lock` and no `vendor/` directory**. Nothing here has ever resolved, so the two test
  files in `tests/` have never executed. There is no locked taxon version to report because
  there is no lock.

#### What changed upstream, and why it matters here

**taxon 0.5.0 stops generating primary keys in PHP.** Until now taxon's
`ConfiguresIdentifiers` concern minted a UUID with `Str::uuid7()` on a `creating` hook, so the
`uuidv7()` column default on `tags.id` and `taggables.id` never fired. From 0.5.0 taxon leaves
the key unset and lets PostgreSQL produce it, reading the value back through
`INSERT ... RETURNING`. It also fixes the ordering bug that made a tag attribute unusable
inside a factory `definition()` — the pivot row was written before the model had an id. This
package's tag definitions are taxon-backed, so that ordering fix is the half that will actually
show up in its tests once they run.

Because the constraint here is `@dev`, this package takes whatever is on taxon's default
branch. It will pick 0.5.0 up automatically; pin it deliberately instead.

The version number is the intended target of work in progress on **2026-08-17**. If you find a
different number on the remote, the number here is wrong and the intent is right — take
whatever release carries the database-generated-key change.

#### Breaking change — check this before you upgrade

**Any database whose `tags.id` or `taggables.id` column lacks a `uuidv7()` default will fail on
the very next tag insert once taxon 0.5.0 is installed.** Nothing generates the key any more.
taxon 0.5.0 ships an upgrade migration that adds the defaults to existing installs.

Check the live columns wherever this package's suite (or a host app that installs it) has a
database — the migration file is not evidence:

```bash
ddev psql -c "SELECT table_name, column_name, column_default
              FROM information_schema.columns
              WHERE table_name IN ('tags','taggables') AND column_name = 'id';"
```

Both rows must show `uuidv7()` in `column_default`. A `NULL` means run taxon's upgrade
migration before any code writes a tag. The AFWD shop-management app
(`~/dev/sites/modern/afwd`) installs this package as `robinsonryan/vendor: ^0.1.1` — that is
the host application to check first.

#### Upgrade steps

1. Pin `robinsonryan/taxon` in `composer.json` to `^0.5.0` instead of `@dev`.
2. `ddev composer install` — this is the step that has never been done. Expect to have to
   resolve the toolchain first; the queue entry above this one ("Support Pest 5 / PHPUnit 13 /
   PHP 8.4+ in the constraint matrix") is a prerequisite, not a parallel task.
3. Run the column check above once a test database exists.
4. Run the full gate: **`ddev composer quality`** — that is `pint --test`, `phpstan analyse`,
   `rector process --dry-run`, and `pest`, in that order. Expect the first honest result this
   package has ever produced.

#### Before fixing anything: launch scouts across the whole package

> Launch parallel read-only scout agents to sweep this entire package for violations of the
> UUID7 convention, then fix every violation found. This is a hard constraint on every
> Laravel/Postgres codebase, not a cleanup preference — a project found in violation is fixed,
> not documented.
>
> What counts as a violation, each with the grep that finds it:
>
> - **A model trait or boot hook generating a key in PHP.**
>   `grep -rn --include='*.php' -E "Str::uuid7?\(|Ramsey\\\\Uuid|Uid\\\\Uuid|newUniqueId" src database`
>   and any `creating` hook that assigns the model's key.
> - **Laravel's `Illuminate\Database\Eloquent\Concerns\HasUuids` trait on any model.**
>   `grep -rn --include='*.php' -E "use HasUuids|Concerns\\\\HasUuids" src`
> - **`$incrementing = false` (or `getIncrementing(): false`) on a model whose table has a
>   `uuidv7()` default.** This is exactly why `create()` hands back a null key.
>   `grep -rn --include='*.php' -E '\$incrementing\s*=\s*false|getIncrementing\(\)' src`
> - **A hand-rolled `performInsert()` / `insertAndSetId()` override that fetches the key back.**
>   The framework already does this.
>   `grep -rn --include='*.php' -E 'function (performInsert|insertAndSetId)' src`
> - **`$table->id()` or `foreignId()` in a migration.** This is a Postgres package; those are
>   bigints. They should be `$table->uuid('id')->primary()->default(DB::raw('uuidv7()'))` and
>   `foreignUuid()`. `grep -rn --include='*.php' -E '\$table->id\(\)|foreignId\(' database`
>   — **zero hits today.**
> - **A table whose model expects a database-generated key but whose `id` column has no
>   default.** Check the live schema, not just the migration:
>   `ddev psql -c "SELECT table_name, column_default FROM information_schema.columns WHERE column_name='id' AND table_schema='public' ORDER BY table_name;"`
>
> The correct shape is the canonical trait quoted verbatim in
> `~/dev/sites/modern/afwd/docs/plans/uuid7-compliance.md` §2. Copy it; do not re-derive it. In
> short: `$incrementing = true` and `$keyType = 'string'`, set from a trait initializer, and
> nothing else. `$incrementing = true` does **not** mean auto-increment — in Eloquent it means
> "the database assigns the key", which is what makes Eloquent compile the insert with
> PostgreSQL's `returning "id"` clause and hydrate the generated UUID back onto the model.

#### What this package is known to have — verified, 2026-08-17

This package is in the **PHP-side generation** shape from the contract's fleet table, and the
table names it correctly.

- `src/Models/Vendor.php:39` — `use HasUuids;`, Laravel's stock trait. It generates the key in
  PHP on a `creating` hook and sets `$incrementing = false`, so the `uuidv7()` column default
  never fires and Eloquent never reads a generated key back. It is the only model in the
  package, so the fix is one trait swap plus a check that the `vendors` table's `id` column
  carries the default.
- Nothing else in `src/` mints a key: no `Str::uuid7()`, no `performInsert` override, no
  `$table->id()` or `foreignId()` in `database/`.
- Because the suite has never run, **there is no test proving a `Vendor` round-trips at all**.
  Whoever fixes the trait should add that test rather than assume the swap worked.

Files actually read for the above: `composer.json` (no `composer.lock` exists),
`src/Models/Vendor.php`, `QUEUE.md`, and the directory listing showing no `vendor/`.
