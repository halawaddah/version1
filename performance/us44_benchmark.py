#!/usr/bin/env python3
"""US-44 HTTP benchmark: 5 authenticated sessions, >=100 requests per endpoint.
Uses standard library only. No modifications to the application or database.
"""
import argparse
import concurrent.futures
import csv
import html
import http.cookiejar
import json
import math
import re
import statistics
import time
import urllib.error
import urllib.parse
import urllib.request
from datetime import datetime, timezone
from pathlib import Path


def percent(values, pct):
    seq = sorted(values)
    if not seq:
        return None
    idx = math.ceil(pct * len(seq)) - 1
    return round(seq[max(idx, 0)], 4)


def login(base, index, password, timeout):
    jar = http.cookiejar.CookieJar()
    opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
    with opener.open(base + '/login', timeout=timeout) as resp:
        body = resp.read().decode('utf-8', errors='replace')
    match = re.search(r'<input[^>]*name="_token"[^>]*value="([^"]+)"', body)
    if not match:
        match = re.search(r'<input[^>]*value="([^"]+)"[^>]*name="_token"', body)
    if not match:
        raise RuntimeError('Cannot find CSRF token on login form')
    payload = urllib.parse.urlencode({
        '_token': html.unescape(match.group(1)),
        'username': f'us44_reader_{index}', 'password': password,
    }).encode()
    req = urllib.request.Request(base + '/login', data=payload, method='POST')
    with opener.open(req, timeout=timeout) as response:
        response.read()
    with opener.open(base + '/risk-dashboard', timeout=timeout) as response:
        if response.status != 200 or '/login' in response.geturl():
            raise RuntimeError(f'Authentication check failed: user {index}, final URL {response.geturl()}')
        response.read()
    return opener


def request(opener, url, timeout, scenario, user):
    started = time.perf_counter()
    status = None
    error = ''
    try:
        with opener.open(url, timeout=timeout) as res:
            status = res.status
            final_url = res.geturl()
            body = res.read()
            if status != 200 or '/login' in final_url or not body:
                error = f'unexpected status / redirect / empty response: {status}, {final_url}'
    except Exception as exc:
        error = f'{type(exc).__name__}: {exc}'
    elapsed = time.perf_counter() - started
    return {'scenario': scenario, 'user': user, 'status': status, 'seconds': round(elapsed, 6), 'ok': not error, 'error': error}


def main():
    p = argparse.ArgumentParser(description='US44 authenticated HTTP load verification')
    p.add_argument('--base-url', default='http://127.0.0.1:8001')
    p.add_argument('--password', required=True, help='Dedicated benchmark-only account password')
    p.add_argument('--requests-per-interface', type=int, default=100)
    p.add_argument('--workers', type=int, default=5)
    p.add_argument('--timeout', type=float, default=30)
    p.add_argument('--out', default='performance/us44_results')
    args = p.parse_args()
    if args.requests_per_interface < 100 or args.workers != 5:
        p.error('Acceptance criteria require at least 100 requests per interface and exactly five workers.')
    base = args.base_url.rstrip('/')
    if not base.startswith('http://127.0.0.1:') and not base.startswith('http://localhost:'):
        p.error('For safety, only a localhost benchmark server is allowed.')
    endpoints = {
        'dashboard': '/risk-dashboard',
        'risk_matrix_drilldown': '/risk-dashboard?matrix_probability=3&matrix_impact=3',
    }
    # Dedicated login per user: these requests are excluded from latency measurement.
    openers = [login(base, index, args.password, args.timeout) for index in range(1, 6)]
    records = []
    for scenario, path in endpoints.items():
        url = base + path
        start = time.perf_counter()
        # Persistent five workers and distinct sessions. Each worker sends its own requests serially.
        def worker(i):
            return [request(openers[i], url, args.timeout, scenario, i + 1)
                    for number in range(args.requests_per_interface) if number % 5 == i]
        with concurrent.futures.ThreadPoolExecutor(max_workers=5) as pool:
            groups = list(pool.map(worker, range(5)))
        records += [r for group in groups for r in group]
        print(f'{scenario}: {args.requests_per_interface} measured HTTP requests; wall time {time.perf_counter()-start:.2f}s')

    summaries = []
    for scenario in endpoints:
        subset = [r for r in records if r['scenario'] == scenario]
        times = [r['seconds'] for r in subset]
        within = sum(r['ok'] and r['seconds'] <= 2.0 for r in subset)
        failures = sum(not r['ok'] for r in subset)
        pct = round(100 * within / len(subset), 2)
        summaries.append({
            'scenario': scenario, 'requests': len(subset), 'concurrent_users': 5,
            'successful_http': len(subset) - failures, 'failed_http': failures,
            'within_2s': within, 'within_2s_percent': pct,
            'min_seconds': round(min(times), 4), 'median_seconds': round(statistics.median(times), 4),
            'p95_seconds': percent(times, 0.95), 'max_seconds': round(max(times), 4),
            'criterion_met': failures == 0 and pct >= 95,
        })
    out = Path(args.out)
    out.parent.mkdir(parents=True, exist_ok=True)
    with open(str(out) + '.csv', 'w', newline='', encoding='utf-8') as file:
        writer = csv.DictWriter(file, fieldnames=['scenario', 'user', 'status', 'seconds', 'ok', 'error'])
        writer.writeheader()
        writer.writerows(records)
    report = {'generated_at_utc': datetime.now(timezone.utc).isoformat(),
              'environment': 'local HTTP benchmark; confirm server worker count and hardware separately',
              'base_url': base, 'threshold_seconds': 2.0, 'minimum_percent': 95,
              'summary': summaries, 'overall_pass': all(x['criterion_met'] for x in summaries)}
    with open(str(out) + '.json', 'w', encoding='utf-8') as file:
        json.dump(report, file, indent=2)
    print(json.dumps(report, indent=2))
    print('Saved:', str(out) + '.csv', 'and', str(out) + '.json')
    return 0 if report['overall_pass'] else 1


if __name__ == '__main__':
    raise SystemExit(main())
