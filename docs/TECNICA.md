# Architecture and testing

- `Ricercachiamate.class.php` integrates the module with FreePBX. Audio, event, and export requests use `admin/ajax.php`. Both the page and its endpoints require administrative access to CDR Reports and Ricerca chiamate.
- `Registro.php` uses the PDO connection from the FreePBX CDR module and parameterized read-only queries against the main CDR table. It groups legs by `linkedid`, falling back to `uniqueid`. Direction, outcome, and recording filters apply to the grouped call.
- Direction is inferred from recording filenames and recognized dialplan contexts. Custom dialplans may produce an unknown direction. A call with an answered leg is shown as answered, and each individual outcome remains in the call details.
- CEL events load on demand. The detail depends on the events, contexts, and applications recorded by Asterisk.
- The recording endpoint checks the source CDR again, resolves the real path, and serves only readable files within the configured directory. It supports both date-based directories and a flat directory. Header-only WAV files are excluded.
- Optional MP3 conversion uses a private temporary file, removed after sending, and is limited to 120 seconds of processing. The original remains intact.
- `Esportazione.php` provides a spreadsheet-safe CSV and a browser print layout with shared outcome styling. The print layout uses A4 landscape, repeats column headers, and skips recording and event details.
- Searches cover up to 31 days, examine up to 500 candidate calls, display 50 calls per page, and load up to 250 CEL events per call.

## Automated checks

```bash
find ricercachiamate tests -name '*.php' -exec php -l {} \;
node --check ricercachiamate/assets/page.js
php tests/offline.php
./build.sh 16
./build.sh 17
tar -tzf dist/ricercachiamate-16.0.3.tgz
```

## PBX acceptance checks

Test an inbound call, an outbound call, an unanswered call, and a ring group with a single answering extension. Verify recording playback, original and MP3 downloads, and the appropriate rejection of requests from unauthorized sessions. Verify that CSV and print exports use the active filters, include results from multiple pages, and omit audio links and event details.

For Incredible PBX, verify the underlying FreePBX version, PHP support, CDR schema, installed CDR module, recording paths, and web server permissions. A custom schema or dialplan should be checked against representative calls.
