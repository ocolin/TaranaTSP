## 2.0.0 - 2026-12-12

### Breaking
- Non-JSON responses (CSV, HTML, or an unexpected error page) are now
  returned as the raw string in `body` instead of `[]`.
- `submitMultiSectorCsv()` no longer accepts `format`. This shifts the
  positions of `options`, `operator` and `email`.

### Added
- `predictMultiSector( format: )` and `getResult( format: 'html' )` return
  the rendered HTML report.

### Fixed
- `getResult()` now sends the correct format parameter name for each endpoint.