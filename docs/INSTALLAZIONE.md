# Installazione

## Prerequisiti

- FreePBX 16 o 17 con il modulo **CDR Reports** attivo.
- PHP 7.4 o superiore e database CDR MySQL/MariaDB.
- File audio leggibili dall'utente del server web. Su FreePBX standard l'utente è `asterisk`.
- Per la funzione MP3, FFmpeg con encoder `libmp3lame`, GNU `timeout` e PHP con `proc_open` disponibile.

Usa il pacchetto della stessa versione principale di FreePBX. Collauda su una VM di prova qualsiasi distribuzione o versione non riportata come verificata nel README.

## Installazione e accesso

1. Apri **Admin → Module Admin → Upload Modules** e carica il file `ricercachiamate-16.0.3.tgz` o `ricercachiamate-17.0.3.tgz`.
2. In **Module Admin** seleziona **Ricerca chiamate**, scegli **Install** e conferma.
3. Per un profilo amministrativo con accesso limitato, abilita entrambe le sezioni **Ricerca chiamate** e **CDR Reports**. L'accesso a queste due sezioni consente di consultare tutti i CDR e gli audio disponibili sul centralino. L'account UCP con permessi per interno non abilita questa pagina.
4. Apri **Report → Ricerca chiamate**. Fai una ricerca breve e prova l'ascolto e i due tipi di download con una chiamata nota.

I pacchetti di questa release non hanno una firma FreePBX. L'indicazione **Unsigned** nel Gestore moduli è attesa. Mantieni attiva la verifica delle firme del centralino. Per ridistribuire il pacchetto a terzi, consulta la procedura di firma di FreePBX. [Guida Sangoma](https://sangomakb.atlassian.net/wiki/spaces/PG/pages/26477136)

## Configurazione facoltativa

Il modulo usa il database configurato nel CDR FreePBX e la directory `MIXMON_DIR`, oppure la sottocartella `monitor` di `ASTSPOOLDIR`. Per una VM che usa un percorso alternativo, un fuso personalizzato o un binario FFmpeg in un percorso diverso, crea `/etc/freepbx-ricerca-chiamate.php`. Imposta come proprietario root e concedi sola lettura al gruppo del web server.

```php
<?php
return [
    'timezone' => 'Europe/Rome',
    'recordings' => '/var/spool/asterisk/monitor',
    'ffmpeg' => '/usr/bin/ffmpeg',
];
```

Vanno incluse soltanto le chiavi da personalizzare. Il fuso predefinito viene ricavato da `/etc/localtime` quando questo punta a un fuso di sistema. Su sistemi in cui `/etc/localtime` è una copia anziché un collegamento simbolico, il modulo usa il fuso PHP salvo configurazione esplicita.

## Aggiornamento e disinstallazione

Carica il nuovo pacchetto dal Gestore moduli e seleziona **Upgrade**. Per rimuoverlo seleziona **Uninstall** o **Remove**. La disinstallazione non elimina CDR, CEL e registrazioni. L'eventuale configurazione in `/etc` può essere conservata per un'installazione futura.
