# Incident report — accidental DDoS (template)

Fill and provide this to your supervisor / lab IT team if you accidentally generated disruptive traffic.

## Summary
- Date/time (UTC):
- Reporter: (name, email)
- Test host (attacker): (hostname, IP, VM name)
- Target host: (hostname, IP, service)
- Duration of activity: (start - stop)

## Chronology
1. [HH:MM UTC] Action performed: (brief description of command/tool used) — REDACT exact attack parameters if requested by IT, but keep private copy.
2. [HH:MM UTC] Observed effect: (service errors, high load, downtime)
3. [HH:MM UTC] Action taken to stop: (Ctrl+C, pkill, disconnected network, VM snapshot)

## Artifacts collected (stored locations)
- Local attacker logs: (path on Kali/host)
- Target logs: (webserver logs, DB logs) (paths)
- Snapshots/backups created: (VM snapshot id/path)
- Resulting archives provided to IT: (path to zip)

## Quick triage results
- Webserver status after event: (running / crashed / restarted)
- Database status: (ok / corrupted / needs restore)
- Data exposure: (any evidence of data exfiltration?)

## Remediation actions taken or proposed
- Immediate: (stopped process, isolated network, archived logs)
- Short term: (restore from snapshot, rotate credentials)
- Long term: (apply rate limiting, review testing policy)

## Contact & next steps
- Who to contact for follow-up: (IT contact, supervisor)
- Attachments included: (list archive names)

---
Fill this form truthfully and attach the archived logs and snapshots. If the incident affected systems beyond your lab, follow institutional incident response procedures and do not publish details publicly.
