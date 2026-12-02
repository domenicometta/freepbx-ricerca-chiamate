# Ricerca chiamate per FreePBX

Modulo in italiano per trovare le chiamate per numero, vedere come sono state instradate e riascoltare l'audio. Nel menu FreePBX compare sotto **Report → Ricerca chiamate**.

## Funzioni

- Ricerca per data, numero in entrambe le direzioni, mittente, destinazione, direzione, esito e disponibilità dell'audio.
- Riconoscimento dei prefissi italiani `+39` e `0039` e delle varianti nazionali. Il filtro del numero è a corrispondenza esatta dopo normalizzazione.
- Una scheda per chiamata correlata, con il dettaglio dei singoli rami. Gli eventi CEL mostrano, quando presenti, ingressi in conversazione, chiusure, trasferimenti e altri passaggi.
- Esportazione di tutti i risultati filtrati in CSV e vista di stampa A4 con salvataggio PDF dal browser.
- Ascolto nel browser per WAV compatibili, MP3 e Ogg, download in formato originale e conversione facoltativa in MP3.
- Lettura dello storico FreePBX e degli audio esistenti, con accesso riservato ai profili autorizzati.

## Compatibilità

| Piattaforma | Stato |
|---|---|
| FreePBX 16.0.50, PHP 7.4, MariaDB e Asterisk | Pacchetto installato su una VM di produzione. Verifiche tecniche eseguite su CDR, CEL, audio, conversione e permessi. |
| FreePBX 17, PHP 8.x | Pacchetto con metadati dedicati. Da collaudare su una VM FreePBX 17 prima dell'uso in produzione. |
| Incredible PBX basato su FreePBX 16 o 17 | Compatibilità attesa con PHP supportato, Gestore moduli e schema CDR di FreePBX. Da verificare per ogni distribuzione. |

Il modulo usa PHP 7.4 o superiore, il modulo CDR di FreePBX e un database MySQL o MariaDB con schema FreePBX. Per i dettagli del percorso serve anche il registro CEL. L'opzione MP3 richiede FFmpeg con `libmp3lame` e GNU `timeout`.

## Documentazione

- [Installazione, aggiornamento e disinstallazione](docs/INSTALLAZIONE.md)
- [Guida per chi usa il modulo](docs/USO.md)
- [Architettura, compatibilità e collaudo](docs/TECNICA.md)
- [Creazione del repository e della prima release su GitHub](docs/GITHUB.md)

## Compilazione

```bash
./build.sh 16
./build.sh 17
php tests/offline.php
```

I pacchetti vengono salvati in `dist/`. Licenza [GPL-3.0-o-successiva](LICENSE).
