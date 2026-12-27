# Patokan Otomatis dari Riwayat Audit Adi & Ikram (Web, Mobile, Game)

## Format `floor1:mobile_only`
- Adi di docs/QA_REPORT.md & docs/audit_findings.json tetap aktif (open) dan wajib diselesaikan bersamaan
- Runtime APP_KEY vs .env: Cek backend-api/.env vs php artisan tinker
- Live HTTP E2E Security Probes (Salinan DB Temporer + LOG_CHANNEL=stderr): php -S 127.0.0.1:18937 + 11 skenario adversarial
- Admin Kelola Pemilihan, Paslon, Wilayah, Saksi & TPS: FAIL
- Input TPS Saksi Multi-Kotak & Draft Offline: FAIL
- Detail TPS & C1 Zoom Viewer: FAIL
- Rekap Berjenjang & Peta OSM: FAIL
- Bagan fl_chart & DrillChainBanner: FAIL
- Live API E2E (DB Salinan Aman): run_api_e2e.py (33 skenario end-to-end, sesi audit Iterasi 2
- Live Flutter Web UI Audit: node .../audit_ui_fast.mjs --workspace . --target mobile (20:27–20:28
- Mobile Static Audit Script: node .../audit_mobile_fast.mjs --workspace .
- Terbuka (Wajib Diperbaiki — VERDICT: FAIL
