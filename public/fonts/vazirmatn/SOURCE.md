# Vazirmatn — local font source

| Field | Value |
|---|---|
| Family | Vazirmatn |
| Version | 33.003 (`v33.003`) |
| Source | https://github.com/rastikerdar/vazirmatn/releases/tag/v33.003 |
| File | `public/fonts/vazirmatn/Vazirmatn-variable.woff2` |
| Format | WOFF2, variable weight axis `wght` 100–900 (9 named instances) |
| Size | 111,152 bytes (108.5 KiB) |
| SHA-256 | `4e3fa217d38fdafc1fea4414ceb58ca5e662cf0ab5fa735a8c8c20e8b42cad92` |
| License | SIL Open Font License 1.1 — see `OFL.txt` |
| Authors | See `AUTHORS.txt` |

The file is the official `fonts/webfonts/Vazirmatn[wght].woff2` asset, renamed without
brackets for safe URL handling. It is committed locally; the application does not use Google
Fonts or any remote font CDN.

## Updating

1. Download the official release asset and the matching `OFL.txt` / `AUTHORS.txt`.
2. Verify the SHA-256 and the `wght` axis before replacing the file.
3. Bump `?v=` in `public/css/app.css` and the three layout preload links.
4. Record the new hash here.
