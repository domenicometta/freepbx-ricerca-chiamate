# Guida all'uso

1. In FreePBX apri **Report → Ricerca chiamate**.
2. Scegli **Oggi**, **Ieri** o un intervallo fino a 31 giorni.
3. Inserisci il numero in **Numero (mittente o destinatario)** per cercarlo in entrambe le direzioni. Usa **Mittente** o **Destinazione** per limitarlo a un ruolo preciso.
4. Se necessario, seleziona direzione, esito e disponibilità dell'audio. Premi **Cerca**.

La tabella mostra subito data e ora, esito, direzione, mittente e destinazione. Sugli schermi stretti ogni riga dispone gli stessi campi su più righe con le relative etichette. Quando viene identificato dai CDR, compare anche l'interno che ha risposto. La durata riassuntiva è la durata massima riportata da un ramo della chiamata.

- **Apri percorso** mostra i rami separati. Esempio: tre interni squillano, due non rispondono e uno risponde.
- **Mostra eventi di Asterisk** apre gli eventi CEL. La risposta di un canale può riferirsi anche al menu vocale o alla segreteria. L'indicazione dell'interno che ha risposto compare solo se viene identificato un canale di destinazione compatibile.
- **Apri audio** mostra il lettore, che riproduce i formati compatibili con il browser. **Scarica originale** salva il file presente sul centralino.
- **Scarica MP3** è disponibile quando il server abilita la conversione e l'originale non è già un MP3. In caso di conversione troppo lunga o non riuscita, usa l'originale.
- **Scheda recuperata da fonti parziali** indica che almeno un ramo è stato ricostruito. Alcuni esiti e dati originali potrebbero mancare.

Per intervalli molto densi vengono analizzate al massimo 500 chiamate candidate. Se appare l'avviso, restringi le date o inserisci un numero.

## Esportazione dei risultati

Dopo la ricerca usa **Esporta CSV** o **Stampa / PDF**. Entrambe le opzioni comprendono tutte le pagine della ricerca applicata, entro il limite mostrato a schermo. Esportano data e ora, esito, direzione, mittente, destinazione, interno che risponde e durata. File audio, collegamenti e log degli eventi restano nel centralino.

Il CSV usa UTF-8 e il separatore punto e virgola. Per conservare gli zeri iniziali, importa le colonne telefoniche come testo nel foglio di calcolo. **Stampa / PDF** apre la vista di stampa in una nuova scheda. Seleziona **Stampa / Salva come PDF** e scegli **Salva come PDF** nel dialogo del browser.
