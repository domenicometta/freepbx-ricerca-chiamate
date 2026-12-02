# Call Search for FreePBX

Search call detail records (CDRs), follow call routing, and play recordings from **Reports → Ricerca chiamate**. The module interface is in Italian.

![Illustrative preview of the Italian call search interface with fictional call data](docs/images/call-search-preview.png)

## Features

- Search by date, phone number, caller, destination, direction, outcome, and recording availability. The general number field searches both sides of the call and recognizes Italian country-code variants.
- See one result per correlated call, with the outcome in its own column. Expand the routing details to see individual call legs and, where available, Asterisk CEL events.
- Play browser-compatible recordings, download the original file, or download an MP3 when conversion is available.
- Export the filtered results as CSV or save an A4 print view as PDF from the browser.
- Use the existing FreePBX records and recordings through authenticated, read-only access.

## Compatibility

| Platform | Status |
|---|---|
| FreePBX 16.0.50 with PHP 7.4 and MariaDB | Installed and tested with CDRs, CEL, recording playback and downloads, MP3 conversion, exports, and access checks. |
| FreePBX 17 with PHP 8.x | A dedicated package is available. Test on a FreePBX 17 instance before production use. |
| Incredible PBX based on FreePBX 16 or 17 | Compatibility depends on the distribution's module manager, PHP version, CDR schema, and recording layout. |

## Documentation

- [Installation and upgrades](docs/INSTALLAZIONE.md)
- [User guide](docs/USO.md)
- [Architecture and testing](docs/TECNICA.md)
- [GitHub publishing guide](docs/GITHUB.md)
- [Changelog](CHANGELOG.md)

## Build

```bash
./build.sh 16
./build.sh 17
php tests/offline.php
```

Packages are written to `dist/`. The project is licensed under [GPL-3.0-or-later](LICENSE).
