# Changelog

All notable changes to this project are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- Entities of the standards Aktuality 2020-07-01, Nádoby na tříděný odpad 2022-04-19, Sběrné dvory 2022-04-19,
  Sportoviště 2020-07-01, Turistické cíle 2020-07-01, Události 2020-07-01, Úřední desky 2021-07-20 and of the shared
  standards they refer to.
- Enums `AccessibilityLevel`, `DayOfWeek` and `SortedWasteType` with items of official codelists.
- `JsonLdGenerator` for a single entity, a list and a list generated in parts.
- `Validator` with a list of all problems and `SchemaValidator`, which uses the official JSON schemas.
- Guide to cataloguing in the National Data Catalogue and an example of a local catalogue.
- `bin/update-ofn.php` downloads the official schemas, contexts and examples.
