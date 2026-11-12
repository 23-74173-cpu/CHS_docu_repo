"""Phase 8.10 F2-04 / F-05: independent recomputation of Batch A witness evidence. OFFLINE ONLY.

Run as ``/usr/bin/python3 -I scripts/qa/qa3316-witness-recompute.py EVIDENCE.json [--previous EARLIER.json]``.
It reads evidence files only: no database, network, credentials or repository PHP. It recomputes,
in a second implementation, the runner's baseline fingerprint
(sha256 of PHP ``json_encode($snapshot, JSON_UNESCAPED_SLASHES)``) and the ledger digest, checks
the evidence is internally consistent, and with --previous checks that every earlier ledger row
is unchanged and the ledger only grew. It prints the recomputed values for the owner and
approves nothing: the owner compares and records the approval separately.
"""

import hashlib
import json
import re
import sys

FORMAT = 'uim-qa3316-audit-witness-v1'
PHASES = {'pre-run': 'apply-and-test', 'post-run': 'verify-existing'}
NOT_APPROVED = 'NOT APPROVED: the owner approves only an independently recomputed value'
KEYS = ['format', 'phase', 'for_mode', 'collected_at', 'identity', 'snapshot', 'ledger', 'baseline_fingerprint', 'approval']
HEX = re.compile(r'[a-f0-9]{64}')


def require(condition):
    if not condition:
        raise ValueError('guard')


def php_json(value):
    """PHP json_encode(JSON_UNESCAPED_SLASHES) for the types the evidence allows."""
    if isinstance(value, bool) or value is None:
        return json.dumps(value)
    if isinstance(value, int):
        return str(value)
    if isinstance(value, str):
        # Both escape ", \\, \\b \\f \\n \\r \\t, other controls and non-ASCII as lowercase \\uXXXX,
        # and leave "/" and DEL unescaped.
        return json.dumps(value, ensure_ascii=True)
    if isinstance(value, list):
        return '[' + ','.join(php_json(item) for item in value) + ']'
    if isinstance(value, dict):
        # An empty PHP array encodes as [], and a sequential one as a list: refuse both shapes here.
        require(value and list(value.keys()) != [str(i) for i in range(len(value))])
        return '{' + ','.join(php_json(key) + ':' + php_json(item) for key, item in value.items()) + '}'
    raise ValueError('type')


def no_float(value):
    require(not isinstance(value, float))
    if isinstance(value, list):
        for item in value:
            no_float(item)
    elif isinstance(value, dict):
        for item in value.values():
            no_float(item)


def ledger_digest(rows):
    context = hashlib.sha256(b'uim-qa3316-ledger-v1\n')
    for row in rows:
        require(isinstance(row, list) and len(row) == 2 and type(row[0]) is int and row[0] > 0)
        require(isinstance(row[1], str) and HEX.fullmatch(row[1]) is not None)
        context.update(('%d:%s\n' % (row[0], row[1])).encode('ascii'))
    return context.hexdigest()


def load(path):
    with open(path, 'rb') as handle:
        raw = handle.read(16 * 1024 * 1024 + 1)
    require(len(raw) <= 16 * 1024 * 1024)
    evidence = json.loads(raw.decode('utf-8'), object_pairs_hook=pairs)
    require(isinstance(evidence, dict))
    no_float(evidence)
    # Byte-for-byte canonical: the file is exactly what the collector encoded.
    require(raw == (php_json(evidence) + '\n').encode('ascii'))
    return evidence


def pairs(items):
    keys = [key for key, _ in items]
    require(len(keys) == len(set(keys)))
    return dict(items)


def check(evidence):
    require(list(evidence.keys()) == KEYS and evidence['format'] == FORMAT)
    require(PHASES.get(evidence['phase']) == evidence['for_mode'] and evidence['approval'] == NOT_APPROVED)
    identity = evidence['identity']
    require(identity['account'] == 'uim_qa3316_audit_ro@%' and identity['schema'] == 'test_uim_qa3316_audit')
    snapshot = evidence['snapshot']
    require(list(snapshot.keys()) == ['schema', 'counts', 'migrations'])
    require(list(snapshot['schema'].keys()) == sorted(snapshot['schema'].keys()) == list(snapshot['counts'].keys()))
    fingerprint = hashlib.sha256(php_json(snapshot).encode('ascii')).hexdigest()
    require(fingerprint == evidence['baseline_fingerprint'])
    has_ledger = 'security_audit_events' in snapshot['schema']
    require(has_ledger == (evidence['phase'] == 'post-run') == (evidence['ledger'] is not None))
    if has_ledger:
        ledger = evidence['ledger']
        rows = ledger['row_digests']
        ids = [row[0] for row in rows]
        require(ids == sorted(set(ids)) and ledger['count'] == len(rows) == snapshot['counts']['security_audit_events'])
        require(ledger['max_id'] == (ids[-1] if ids else 0) and ledger['min_id'] == (ids[0] if ids else 0))
        require(ledger['digest'] == ledger_digest(rows))
    return fingerprint


def main(arguments):
    require(len(arguments) in (1, 3) and (len(arguments) == 1 or arguments[1] == '--previous'))
    evidence = load(arguments[0])
    fingerprint = check(evidence)
    report = {'phase': evidence['phase'], 'for_mode': evidence['for_mode'], 'recomputed_baseline_fingerprint': fingerprint}
    if evidence['ledger'] is not None:
        report['ledger'] = {key: evidence['ledger'][key] for key in ('count', 'min_id', 'max_id', 'digest')}
    if len(arguments) == 3:
        previous = load(arguments[2])
        check(previous)
        require(previous['ledger'] is not None and evidence['ledger'] is not None)
        before = previous['ledger']['row_digests']
        # Every earlier row unchanged and still present, in order; the ledger only grew.
        require(evidence['ledger']['row_digests'][:len(before)] == before)
        require(all(row[0] > previous['ledger']['max_id'] for row in evidence['ledger']['row_digests'][len(before):]))
        report['earlier_rows_unchanged'] = {'max_id': previous['ledger']['max_id'], 'count': len(before)}
    report['approval'] = 'NONE: compare this value with the runner-independent record before signing A-5 / A-7'
    print(json.dumps(report, indent=2, sort_keys=True))


if __name__ == '__main__':
    try:
        main(sys.argv[1:])
    except (OSError, ValueError, KeyError, TypeError, IndexError, UnicodeError):
        print('Refusing: witness evidence is missing, malformed, inconsistent or changed (details withheld).', file=sys.stderr)
        sys.exit(2)
