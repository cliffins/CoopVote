# Release execution records

Executed on the isolated v1.1.0-rc.1 application snapshot on 10 December 2026. All accounts, elections, votes and precincts used in these checks were synthetic; email was disabled. Counts across suites are not an overall system pass rate.

The first new critical-integration harness used `required` instead of the precinct API’s `enabled` field. Three dependent assertions failed. The harness input was corrected and the disposable fixture reset; all eight targeted scenarios then passed. No application code or authorization rule was changed to obtain a pass. Raw initial execution remains in private build evidence.

Comprehensive regression and other limitations are recorded in RELEASE_VALIDATION.json. Historical project evidence is not included as final-version execution.
