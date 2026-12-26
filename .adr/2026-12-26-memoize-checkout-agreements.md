# Memoize the active checkout agreements list

- Date: 2026-12-26
- Status: Accepted

## Context
`AgreementsRepository::getCheckoutAgreements()` ran the agreements search-criteria list query on every call. A single checkout render calls it from `AgreementsViewModel::allowRendering()`, `getJsData()` and `isValid()`, and from `AgreementsRepository::getValue()`, so the same query was executed several times.

## Decision
The repository keeps the result of the first `getCheckoutAgreements()` call in a private property and returns it on later calls. An empty result is memoized as well. The view model keeps delegating to the repository.

## Consequences
- Backward compatibility: the public API and the returned agreements are unchanged. No DI, config or schema change.
- The list is held per repository instance, which is per request. Agreements changed within the same request are not picked up by that instance.
- Saving agreement choices only writes agreement IDs to the checkout session and does not affect the cached list.

## Upgrade notes
None.
