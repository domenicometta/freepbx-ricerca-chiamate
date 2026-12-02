# Architettura e collaudo

## Come funziona

- `Ricercachiamate.class.php` collega il modulo a FreePBX. Le richieste audio ed eventi passano da `admin/ajax.php`. Sia la pagina sia queste richieste richiedono una sessione amministrativa con accesso a CDR Reports e Ricerca chiamate.
- `Registro.php` usa il collegamento PDO fornito dal modulo CDR e interroga la tabella CDR principale con query parametrizzate in lettura. Usa `linkedid` per raggruppare i rami, ripiegando su `uniqueid`. I filtri per direzione, esito e audio si applicano alla scheda raggruppata.
- La direzione deriva dal nome del file o dai contesti conosciuti del piano di numerazione. Su un dialplan personalizzato può risultare **Indeterminata**. Se un ramo riporta una risposta, la scheda aggregata mostra **Risposta**. Gli esiti per singolo ramo rimangono nel dettaglio.
- La correlazione con CEL è su richiesta. Passaggi come code, menu vocali o trasferimenti dipendono da quali eventi, applicazioni e contesti sono stati registrati da Asterisk. La vista mostra l'informazione presente nel database e non ricostruisce eventi mancanti.
- L'audio viene ricercato per nome esatto derivato dal record CDR, sia nelle sottocartelle per data sia in una directory piatta. L'endpoint ricontrolla il record, risolve il percorso reale e serve soltanto file leggibili all'interno della directory autorizzata. I WAV di sola intestazione restano esclusi.
- La conversione MP3 usa un file temporaneo privato, eliminato dopo l'invio, e ha un limite di 120 secondi di elaborazione. L'originale resta integro. L'elenco e il dettaglio non scrivono record nel database.
- Sono previsti 31 giorni per ricerca, 500 chiamate candidate, 50 schede per pagina e 250 eventi per scheda. I limiti contengono il carico sulle installazioni con molto storico.

## Verifiche ripetibili

```bash
find ricercachiamate tests -name '*.php' -exec php -l {} \;
node --check ricercachiamate/assets/page.js
php tests/offline.php
./build.sh 16
./build.sh 17
tar -tzf dist/ricercachiamate-16.0.3.tgz
```

Su un centralino di collaudo verifica almeno una chiamata entrante, una uscente, una non risposta e una in cui un gruppo di squillo fa rispondere un singolo interno. Controlla che l'audio originale si possa ascoltare e scaricare e che il download MP3 sia riproducibile, se abilitato. Apri gli stessi URL in una sessione priva dei permessi e verifica che gli audio e i CEL non siano restituiti.

Prima di adattare il pacchetto a Incredible PBX controlla versione FreePBX, PHP, presenza del modulo CDR, schema e nomi dei campi, percorso delle registrazioni e accesso del server web. Le varianti con tabelle CDR personalizzate o una versione FreePBX diversa richiedono un collaudo dedicato.
