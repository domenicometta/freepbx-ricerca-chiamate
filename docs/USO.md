# User guide

The module's on-screen labels are in Italian.

1. Open **Reports → Ricerca chiamate**.
2. Select **Oggi** (today), **Ieri** (yesterday), or a date range of up to 31 days.
3. Enter a number in **Numero (mittente o destinatario)** to search both directions. Use **Mittente** (caller) or **Destinazione** (destination) to narrow the match.
4. Optionally select the direction, outcome, or recording availability, then click **Cerca**.

The results table shows the time, outcome, direction, caller, destination, answering extension when identified, and duration. On smaller screens the same fields wrap with their labels. The summary duration is the longest duration reported by an individual call leg.

- **Apri percorso** opens the individual call legs. For example, a ring group can show two extensions that did not answer and one that did.
- **Mostra eventi di Asterisk** opens the available CEL timeline. A channel can be answered by an IVR or voicemail, which does not by itself identify an answering extension.
- **Apri audio** opens the player and download options. **Scarica originale** downloads the existing file. **Scarica MP3** appears when conversion is enabled and the original is not already MP3.
- **Scheda parziale** indicates that at least one call leg was reconstructed. Some original fields may be missing.

## Export results

**Esporta CSV** and **Stampa / PDF** export all result pages for the applied filters, within the displayed search limit. They include the date and time, outcome, direction, caller, destination, answering extension, and duration. Recording files, links, and event logs are excluded.

The CSV uses UTF-8 and a semicolon separator. Import phone number columns as text to preserve leading zeroes. **Stampa / PDF** opens the print view in a new tab. Click **Stampa / Salva come PDF** and choose **Save as PDF** in the browser dialog.

If a search hits the 500-candidate limit, shorten the date range or search for a specific number.
