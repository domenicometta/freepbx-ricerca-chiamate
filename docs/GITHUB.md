# Pubblicazione su GitHub

Usa l'archivio **sorgenti** per pubblicare il progetto. Ogni pacchetto `ricercachiamate-*.tgz` è destinato all'installazione sul centralino.

## Primo push

1. Estrai l'archivio sorgente sul PC da cui farai il push.
2. Crea su GitHub un repository vuoto, senza inizializzare README, licenza o .gitignore. Nome suggerito: `freepbx-ricerca-chiamate`.
3. Apri un terminale nella directory estratta e lancia:

```bash
git init -b main
git add .
git status --short
git commit -m "Prima versione di Ricerca chiamate per FreePBX"
git remote add origin https://github.com/TUO-UTENTE/freepbx-ricerca-chiamate.git
git push -u origin main
```

Se il tuo Git non accetta `git init -b main`, usa `git init` e rinomina il ramo dopo il commit con `git branch -M main`.

## Prima release

Verifica il sorgente, rigenera i pacchetti e aggiungi il tag:

```bash
php tests/offline.php
bash build.sh 16
bash build.sh 17
git tag -a v1.0.3 -m "Ricerca chiamate 1.0.3"
git push origin v1.0.3
```

In **Releases → Draft a new release**, seleziona il tag `v1.0.3` e allega i file `dist/ricercachiamate-16.0.3.tgz` e `dist/ricercachiamate-17.0.3.tgz`. Indica la versione 16.0.50 come verificata e la versione 17 come pacchetto da collaudare.

**Descrizione breve per il repository**

Modulo FreePBX in italiano per cercare i CDR, consultare il percorso delle chiamate e ascoltare o scaricare le registrazioni.

**Testo per la release**

Ricerca per data, numero, direzione ed esito. Tabella compatta con dettaglio dei rami e degli eventi CEL. Ascolto e download degli audio in originale o MP3. Esportazione CSV e vista A4 per il salvataggio in PDF dal browser.

Il sorgente esportato contiene codice e documentazione. Prima del push, controlla il contenuto mostrato da `git status`. Le registrazioni, i log, gli export del database e la configurazione locale vanno conservati sul centralino.
