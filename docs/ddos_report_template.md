# Load-test / DDoS (lab) report template

Use this template to record controlled load-testing performed for the TA/paper. Do not include raw sensitive data (redact where necessary).

## Title
Controlled load-testing of `vulnerable-shop` (lab instance)

## Authors
- Name, affiliation, contact

## Test environment
- Target host: `http://127.0.0.1:8000` (local VM)
- Date/time (UTC): YYYY-MM-DD HH:MM:SS
- Hardware: CPU, RAM, Storage
- Software: PHP version, web server (built-in/PHP-FPM+Nginx), MySQL version
- Isolation: network (host-only / NAT), snapshots taken: yes/no (location)

## Tools & scripts
- k6 (version X.Y) — scripts: `load-tests/k6-smoke.js`, `k6-spike.js`, `k6-stress.js`
- Runner script: `load-tests/run-all-tests.ps1`

## Test plan
- Purpose: measure application response under increasing load and spikes
- Tests executed: smoke, spike, stress
- Endpoints targeted: `/`, `/products.php`, `/product_detail.php?id={rand}`
- State-changing endpoints intentionally excluded

## Commands executed
Record the exact commands you ran (redact local usernames/paths if needed):
```
# Example (PowerShell)
$env:BASE_URL='http://127.0.0.1:8000'
.\load-tests\run-all-tests.ps1
```

## Results (summary)
- Smoke: failure rate = X%, p(95) latency = Y ms, requests/sec = Z
- Spike: failure rate = ..., recovery time = ...
- Stress: breakpoint observed at N concurrent users (describe symptoms)

Attach or reference JSON output files (redact sensitive fields). Example file paths:
- `load-tests/results/k6-smoke-YYYYMMDD_HHMMSS.json`

## Resource graphs
- Attach CPU, Memory, Disk I/O graphs captured during tests (screenshots). Note time ranges and sampling rate.

## Observations
- Describe observed failures, server errors (5xx), connection resets, DB errors, or application-level slowdowns.

## Mitigation recommendations
- Short term: run behind Nginx+PHP-FPM, enable rate limiting, increase listen/backlog, limit per-IP connections.
- Medium term: caching, WAF rules, autoscaling if cloud-hosted, network ACLs.
- Long term: harden code (prepared statements, output escaping) and improve observability/alerts.

## Appendix
- List of archived artifacts (JSON results, logs, screenshots) and their storage location.
