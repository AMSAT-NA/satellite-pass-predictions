# Test fixtures

- `fake-predict`: stand-in for the AMSAT predict build. Logs its arguments and prints canned passes and tracks (see the script header).
- `predict.tle`: minimal elements file for the stand-in (its contents aren't read).
- `satellites.json`: the satellite list from dallas190's `objects.php` (Nov 2026), used by the tests and the local stack.
- `banner.md`: a site banner, mounted into the frontend image by CI's smoke test.
- `gp-feed.json`: a synthetic GP feed in the AMSAT feed's format for the feed-sync tests. It has 30 usable OMM records (more than stock predict's 24-satellite limit) and 3 that must be skipped: no NORAD number, no elements, and a repeated name. The ISS record reproduces the well-known 2008 ISS example TLE, so its converted lines can be checked exactly.
