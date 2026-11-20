# UIM — Disaster Recovery Acceptance Checklist

Status: NOT YET EXECUTED AGAINST REAL DEPLOYMENT

## Incident and authorization

- [ ] Incident recorded and recovery approved
- [ ] Failed host isolated
- [ ] Last known-good snapshot selected
- [ ] Recovery owner identified

## Clean environment

- [ ] Replacement server provisioned
- [ ] Trusted release identified
- [ ] PHP and Docker runtime verified
- [ ] Required credentials recovered securely
- [ ] Original Laravel APP_KEY recovered
- [ ] Queue and scheduler initially disabled

## Backup recovery

- [ ] Independent backup repository reachable
- [ ] Snapshot integrity checked
- [ ] Database export verified
- [ ] Uploaded documents verified
- [ ] Public assets verified
- [ ] Complete manifest validation passed

## Application restoration

- [ ] Database restored to isolated destination
- [ ] Storage recovered with correct permissions
- [ ] Document-to-record references reconciled
- [ ] All ten committees validated
- [ ] Authorization boundaries validated
- [ ] Login and requests validated
- [ ] Queue and scheduler validated
- [ ] Health checks passed
- [ ] Application logs reviewed

## Return to service

- [ ] Recovery accepted by authorized operator
- [ ] TLS and DNS configuration verified
- [ ] Previously intended service states restored
- [ ] Public traffic safely re-enabled
- [ ] Monitoring confirmed
- [ ] New backup after recovery verified

## Required evidence

Recovery date/time: TBD

Snapshot identifier: TBD

Release / commit: TBD

Recovery environment: TBD

Actual elapsed recovery time: TBD

Actual recoverable data age: TBD

Operator: TBD

Approval: TBD

Final verdict: NOT VERIFIED
