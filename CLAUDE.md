# Claude instructions — suqo-sdk-php

## Syncing with be-suqo `/api/v1`

Every new or changed route ships complete in the same PR. A route is not done
until all of these are true:

1. **Code**:
   - `Endpoints.php` holds a const or template plus its interpolator (no URL
     literals anywhere else).
   - Params classes have `toWire()`, models have `fromWire()`, and a Resource
     method calls the endpoint.
2. **Tests**: `tests/Unit/<Resource>Test.php` covers the route, method, body,
   decoding and every response shape.
3. **Example**: every route has a call in a runnable script under `examples/`.
   - A new resource gets a new script.
   - A new method on an existing resource extends that resource's script. When
     a script covers several routes, give each route its own subcommand.
   - A route that needs files or creates real records still gets an example,
     taking the path or IDs as arguments.
   - `php -l` passes, and usage errors exit non-zero without a network call.
4. **Documentation**:
   - `docs/<resource>.md`: the method section, a link to the runnable example
     at the top, and a "Run it" row per operation when the script has
     subcommands.
   - `docs/README.md`: a Method map row, plus a Pages row for a new resource.
   - `docs/models.md`: the new models and params.
   - `docs/client.md`: client properties and options.
   - `docs/http.md`: transport, header or endpoint changes.
   - Root `README.md`: a quick-start section for a new resource, a row in the
     Examples table, and a run command.
   - `CHANGELOG.md`: an entry under `[Unreleased]`, marked MINOR unless a
     breaking case was flagged.
5. **Playground**: every route can be driven from `examples/playground/`.
   - Add a form or action on the resource's page, or a new page for a new
     resource. Wire the route in `index.php`, add a nav entry in
     `views/layout.php`, and add a row to the dashboard table.
   - Add a row to the "What's on each page" table in
     `examples/playground/README.md`.
   - Check every page with a fake `HttpClientInterface` in a scratch copy. Load
     each page and post each form: no PHP warnings, and the expected requests
     go out.
6. **Gates**: `composer test`, `composer invariants` and `composer lint` all
   pass locally. After pushing, the PR's CI must also be green on its head commit:
   - CI runs PHPStan on PHP 8.1–8.5, and PHPStan may not install locally.
   - Read the check runs and, for any failure, the job log. Fix the cause; never
     skip or disable a check.

Never mark a route "covered" in a PR description if any step above is missing.
