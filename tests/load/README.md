# k6 Load Test

This test is for a staging environment only. It refuses to run unless `K6_TARGET_ENV=staging`.

```sh
K6_TARGET_ENV=staging \
K6_BASE_URL=https://staging.example \
K6_EMAIL=member@example.test \
K6_PASSWORD='staging-only-password' \
K6_DOWNLOAD_PATH=/member/documents/1/download \
k6 run tests/load/peak.js
```

The script ramps to 3,000 VUs, logs in once per VU, and exercises the dashboard, document list, optional document download, and request list. It reports request failure rate and p95 latency. Run it only against disposable or explicitly approved staging data. Do not place real credentials in the repository or command history.

The repository does not include a staging deployment, so this task does not claim that the target latency or error rate has been met.
