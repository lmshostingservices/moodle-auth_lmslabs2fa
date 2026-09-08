## [v1.5.9] - 2026-09-08

### Changed
- Rebuilt the v1.5.8 web-service handling fix without internal release metadata in the public Moodle package.

## [v1.5.8] - 2026-09-08

### Fixed
- Authenticated Moodle web-service token requests now bypass the interactive Simple2FA redirect in both enforcement hooks when the existing Web service token requests setting is enabled.
- Ordinary browser logins still require 2FA, and invalid web-service tokens remain subject to Moodle's standard rejection.

## [v1.5.7] - 2026-08-29

### Changed
- RELEASE RECOVERY: Republished the reviewed authoritative source under a new immutable tag because the historical tag contained a different source tree. No functional changes.

# Changelog - auth_simple2fa

