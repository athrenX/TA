"""
WAF Simulator (benign + optional attack mode)

Safe testing helper to simulate normal user traffic against a local web
application and optionally send known "trigger" payloads when you have
explicit permission. The script records per-request status, latency,
and whether the request was considered blocked by status code.

IMPORTANT:
- Default mode is BENIGN (no attack payloads). To run ATTACK mode you
  must set ALLOW_ATTACK = True in the configuration below and only run
  this against hosts you own or staging environments with explicit
  permission from owners/IT.
- Do NOT use this against public/third-party targets.

Outputs:
- JSON summary: results-summary-<timestamp>.json
- CSV per-request log: results-<timestamp>.csv

Usage:
    python load.py

Configuration: edit TARGET_URL, PATHS, and other values below.
"""

import requests
import time
import random
import csv
import json
import os
from datetime import datetime
from urllib.parse import urljoin, urlencode

# ---------------- CONFIGURATION ----------------
TARGET_URL = "https://hackazon.shop"  # change to your target (ensure you have permission)

# Paths to sample pages on your site (do not include state-changing endpoints)
PATHS = [
    "/",
    "/about.php",
    "/contact.php",
    "/products.php",
    "/product_detail.php?id=1",
    "/search.php?q=buku",
]

HEADERS = {
    # User-Agent Chrome Asli Anda
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36",
    
    # Tiket VIP (Cookie) yang baru Anda ambil
    "Cookie": "PHPSESSID=3f7d933b5ec30c8b1572a79b5f23bcd0; cf_clearance=fWt6rYREFiUUUM.r10SH542y8lb.9Ri2kAOnhp0EnYs-1764252912-1.2.1.1-Z_SKhjRSxPL3BfzW9oQC2b4O1hIw7ITOKYu6bGRBjtVzD3P7H3RTe9Ykh44JgUzYYkayVGLiRaWhzyU5NdFzi.r3dWDv6jh9HxqrXL9ZZ6dfl4nyDgvuEJGIlI8JzY3iZzlX.560hmwfgf9InDAuuqtosCC5xmHJxF5W8Nr_p.ereRb_dYmCym9HhoIHlPntUdH9.3BaWMHxplnPZc1oFQfkwUMHl8hlUDn5hkLmgbCqwSbRfDKYnQI.N5IGlu.b",
    
    # Header pelengkap agar makin meyakinkan
    "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8",
    "Accept-Language": "en-US,en;q=0.9",
    "Upgrade-Insecure-Requests": "1",
    "Connection": "keep-alive",
    "Sec-Fetch-Dest": "document",
    "Sec-Fetch-Mode": "navigate",
    "Sec-Fetch-Site": "none",
    "Sec-Fetch-User": "?1"
}

# Status codes considered "blocked" by WAF (customize if your WAF uses others)
BLOCK_CODES = [403, 406, 429]

# How many requests to send (per run). Use small numbers for first tests.
TOTAL_REQUESTS = 100

# Random sleep between requests to mimic human behavior (in seconds)
SLEEP_MIN = 1.0
SLEEP_MAX = 3.0

# Attack payloads (only used when ALLOW_ATTACK is True). These are
# example, non-exfiltrating payloads commonly used to trigger detection.
# You must NOT enable attack mode without permission.
ATTACK_PAYLOADS = [
    "<script>alert(1)</script>",
    "' OR '1'='1",
    "<svg/onload=alert(1)>",
]

# Safety switch: must be explicitly set to True to run in attack mode.
ALLOW_ATTACK = False

# Safety switch for mixed mode: mixed mode can complicate analysis. Keep False for research.
ALLOW_MIXED = False

# Mode: 'benign', 'attack', or 'mixed'
MODE = 'benign'
# -------------------------------------------------


def now_ts():
    return datetime.utcnow().strftime('%Y%m%d_%H%M%S')


def is_blocked(status):
    return status in BLOCK_CODES


def send_request(full_url, headers, timeout=10):
    start = time.time()
    try:
        r = requests.get(full_url, headers=headers, timeout=timeout)
        latency = (time.time() - start) * 1000.0
        return r.status_code, latency, None
    except requests.exceptions.RequestException as e:
        latency = (time.time() - start) * 1000.0
        return None, latency, str(e)


def build_attack_url(base, path, payload):
    # Try to append payload as a query param or inside an existing query
    if '?' in path:
        return urljoin(base, path + '&' + urlencode({'p': payload}))
    else:
        return urljoin(base, path + '?' + urlencode({'p': payload}))


def run_simulation():
    timestamp = now_ts()
    # Determine results directory. If a sibling folder named 'load test' exists
    # (as shown in user's screenshot), prefer storing results there. Otherwise
    # fall back to the repo-local 'load-tests/results' directory.
    base_dir = os.path.abspath(os.path.dirname(__file__))
    sibling_load_test = os.path.abspath(os.path.join(base_dir, '..', 'load test'))
    if os.path.isdir(sibling_load_test):
        results_dir = os.path.join(sibling_load_test, 'results')
    else:
        results_dir = os.path.join(base_dir, 'results')

    csv_file = os.path.join(results_dir, f"results-{timestamp}.csv")
    summary_file = os.path.join(results_dir, f"summary-{timestamp}.json")

    # ensure results directory exists
    os.makedirs(os.path.dirname(csv_file), exist_ok=True)

    total = 0
    accepted = 0
    blocked = 0
    errors = 0
    latencies = []

    per_path = {}

    print(f"[*] Starting simulation: MODE={MODE}, TARGET={TARGET_URL}")
    # Safety checks
    if MODE == 'attack' and not ALLOW_ATTACK:
        print("[!] ATTACK mode requested but ALLOW_ATTACK is False. Aborting.")
        return
    if MODE == 'mixed' and not ALLOW_MIXED:
        print("[!] MIXED mode is disallowed by ALLOW_MIXED=False.\n    Recommendation: Run two separate sessions: MODE='benign' then MODE='attack' (with ALLOW_ATTACK=True). Aborting.")
        return

    with open(csv_file, 'w', newline='', encoding='utf-8') as cf:
        writer = csv.DictWriter(cf, fieldnames=['timestamp','mode','path','url','status','latency_ms','blocked','error'])
        writer.writeheader()

        for i in range(TOTAL_REQUESTS):
            total += 1
            chosen = random.choice(PATHS)
            chosen_mode = MODE

            # If mixed, randomly choose benign or attack per request
            if MODE == 'mixed':
                chosen_mode = 'attack' if random.random() < 0.2 else 'benign'

            if chosen_mode == 'attack':
                payload = random.choice(ATTACK_PAYLOADS)
                url = build_attack_url(TARGET_URL, chosen, payload)
            else:
                url = urljoin(TARGET_URL, chosen)

            status, latency, error = send_request(url, HEADERS)

            blocked_flag = False
            if status is None:
                errors += 1
            else:
                latencies.append(latency)
                if is_blocked(status):
                    blocked_flag = True
                    blocked += 1
                else:
                    accepted += 1

            ts = datetime.utcnow().isoformat()
            writer.writerow({
                'timestamp': ts,
                'mode': chosen_mode,
                'path': chosen,
                'url': url,
                'status': status if status is not None else 'ERR',
                'latency_ms': round(latency,2),
                'blocked': blocked_flag,
                'error': error or ''
            })

            # per-path stats
            p = per_path.setdefault(chosen, {'total':0,'accepted':0,'blocked':0,'errors':0,'latencies':[]})
            p['total'] += 1
            if status is None:
                p['errors'] += 1
            else:
                p['latencies'].append(latency)
                if blocked_flag:
                    p['blocked'] += 1
                else:
                    p['accepted'] += 1

            # sleep to mimic human behaviour
            sleep_t = random.uniform(SLEEP_MIN, SLEEP_MAX)
            time.sleep(sleep_t)

    # Summary
    avg_latency = sum(latencies)/len(latencies) if latencies else None
    summary = {
        'timestamp': timestamp,
        'target': TARGET_URL,
        'mode': MODE,
        'total_requests': total,
        'accepted': accepted,
        'blocked': blocked,
        'errors': errors,
        'avg_latency_ms': round(avg_latency,2) if avg_latency is not None else None,
        'per_path': {}
    }

    for path, v in per_path.items():
        summary['per_path'][path] = {
            'total': v['total'],
            'accepted': v['accepted'],
            'blocked': v['blocked'],
            'errors': v['errors'],
            'avg_latency_ms': round(sum(v['latencies'])/len(v['latencies']),2) if v['latencies'] else None
        }

    with open(summary_file, 'w', encoding='utf-8') as sf:
        json.dump(summary, sf, indent=2)

    print('\n--- Simulation complete ---')
    print(f"Total: {total}, Accepted: {accepted}, Blocked: {blocked}, Errors: {errors}")
    if avg_latency is not None:
        print(f"Avg latency (ms): {round(avg_latency,2)}")
    print(f"CSV log: {csv_file}")
    print(f"Summary JSON: {summary_file}")


if __name__ == '__main__':
    # Basic interactive prompt to confirm attack mode
    if MODE == 'attack' or MODE == 'mixed':
        print('[!] WARNING: attack mode enabled in MODE config.')
        if not ALLOW_ATTACK:
            print('[!] ALLOW_ATTACK is False. Change ALLOW_ATTACK=True in the script only if you have permission and understand the risks.')
            raise SystemExit(1)

    # Run with a global try/except to capture unexpected exceptions to a file
    try:
        run_simulation()
    except Exception as e:
        # Ensure results directory exists
        try:
            fallback_dir = os.path.join(os.path.abspath(os.path.dirname(__file__)), 'results')
            os.makedirs(fallback_dir, exist_ok=True)
            exc_file = os.path.join(fallback_dir, 'load_exception.log')
            import traceback
            with open(exc_file, 'w', encoding='utf-8') as ef:
                ef.write('Exception during run_simulation:\n')
                traceback.print_exc(file=ef)
            print(f"[!] Exception captured to {exc_file}")
        except Exception:
            # If even writing the file fails, re-raise so user sees console traceback
            raise
