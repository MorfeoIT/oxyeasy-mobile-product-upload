# OxyEasy Mobile Product Upload — manuale d'uso

OxyEasy Mobile Product Upload serve a mettere un articolo in vendita sul tuo negozio **dal telefono**,
in un minuto: fai la foto, scrivi due righe, metti il prezzo, invii.

Non devi entrare nella bacheca di WordPress e non devi imparare WooCommerce.

---

## 1. La prima volta

### Aprire la schermata

Il tuo negozio ha un indirizzo dedicato, di solito:

```
iltuosito.it/carica
```

(se chi ha installato il plugin ha scelto un indirizzo diverso, te lo avrà detto)

Aprilo dal browser del telefono. Ti verrà chiesto **nome utente e password**:
sono gli stessi con cui entri in WordPress. Dopo il primo accesso il telefono ti
riconosce e non li chiede più per un mese.

### Tenerla come app

Conviene aggiungerla alla schermata home: diventa un'icona come le altre e si
apre a tutto schermo, senza le barre del browser.

- **iPhone (Safari)** — tocca il pulsante Condividi (il quadrato con la freccia
  in su) → *Aggiungi a Home*.
- **Android (Chrome)** — tocca i tre puntini in alto a destra → *Aggiungi a
  schermata Home* (o *Installa app*).

### Se sei al computer

Dalla bacheca di WordPress ci arrivi in due modi:

- il menu **WooCommerce → Carica un articolo**;
- la voce **OxyEasy** nella barra nera in alto, che c'è in ogni pagina.

---

## 2. Come è fatta

In basso ci sono tre schede:

| Scheda | A cosa serve |
| --- | --- |
| **Carica** | Il modulo per il nuovo articolo. È quello che userai sempre. |
| **Articoli** | L'elenco di quelli che hai già caricato, con il collegamento alla scheda sul sito. |
| **Altro** | Chi sei, il collegamento alla bacheca e l'uscita. |

---

## 3. Caricare un articolo

### Le foto

Tocca **Scatta foto** per usare la fotocamera, oppure **Dalla galleria** per
prendere foto già fatte (puoi sceglierne più di una in un colpo solo).

- La **prima foto è la copertina**: è quella che si vede nell'elenco del
  negozio. Le altre finiscono nella galleria della scheda prodotto.
- Per cambiare la copertina, togli le foto che vengono prima toccando la **×**
  in alto a destra della miniatura, e rimettile dopo.
- Sotto le miniature vedi quanto stai per inviare: le foto vengono **rimpicciolite
  dal telefono** prima di partire, quindi una foto da 5 MB parte a circa 300 KB.
  È voluto: serve a non farti aspettare quando non hai il wifi.

### I dati

| Campo | Cosa scrivere |
| --- | --- |
| **Titolo** | Obbligatorio. Come lo cercherebbe un cliente: «Sedia vintage in noce», non «Art. 4471». |
| **Descrizione** | Facoltativa, ma è quella che vende: condizioni, misure, difetti, cosa è incluso. |
| **Prezzo** | Obbligatorio. Puoi scrivere sia `129,90` che `129.90`. Senza simbolo dell'euro. |
| **Quantità** | Quanti pezzi hai. **Se la lasci vuota il pezzo non finisce mai**: usala vuota per le cose che rifornisci sempre, mettila per il pezzo unico (scrivi `1`). |

### Bozza o pubblicato

L'ultimo campo decide cosa succede all'invio:

- **Salva come bozza** — l'articolo finisce sul sito ma **non è visibile ai
  clienti**. Qualcuno lo controlla e lo pubblica dalla bacheca. È la scelta
  giusta se carichi in fretta e sistemi dopo.
- **Pubblica subito** — è online e acquistabile nel momento in cui l'invio
  finisce.

Se il tuo utente non ha il permesso di pubblicare, la scelta non compare e va
tutto in bozza: è normale.

### Invio

Tocca **Carica sul negozio**. La barra viola mostra l'avanzamento: finché sale,
sta inviando le foto. Alla fine compare il messaggio verde con il collegamento
**Apri sul sito** per controllare com'è venuto.

> Non chiudere la schermata mentre la barra sale: l'invio si interrompe e devi
> ricominciare.

---

## 4. Consigli per le foto

- **Luce**: vicino a una finestra, mai il flash frontale.
- **Sfondo**: un muro chiaro o un telo. Sfondo pulito = articolo che sembra più
  caro di quanto sia.
- **Inquadratura**: la prima foto intera e centrata, le altre per i dettagli
  (etichetta, difetti, retro).
- **In verticale va benissimo**: l'orientamento viene mantenuto, la foto non
  esce coricata.
- Non serve pulire o ritagliare prima: puoi caricare così com'è.

---

## 5. Dopo il caricamento

L'articolo è un normale prodotto WooCommerce. Da OxyEasy Mobile Product Upload non si modifica: per
cambiare prezzo, aggiungere categorie, varianti o codici, si passa dalla
bacheca, come sempre. Nella scheda **Articoli** ogni riga ha il collegamento
diretto alla sua pagina sul sito.

---

## 6. Se qualcosa non va

**Mi rimanda alla pagina di accesso.**
La sessione è scaduta (succede dopo un mese, o se hai cambiato password). Rifai
il login: torni da solo sulla schermata.

**Dice che non hai il permesso di caricare articoli.**
Il tuo utente non è amministratore né responsabile negozio. Chi gestisce il sito
deve cambiarti il ruolo.

**L'indirizzo dà «pagina non trovata».**
Chi ha installato il plugin deve andare in *Impostazioni → Permalink* e premere
Salva. Capita quando un altro plugin sovrascrive gli indirizzi.

**L'invio si ferma o dice che la connessione è caduta.**
Rete troppo debole. Rimettiti sotto copertura e ritocca *Carica sul negozio*:
i dati che avevi scritto sono ancora lì, le foto pure.

**Ho caricato lo stesso articolo due volte.**
Cancella quello di troppo dalla bacheca, in *Prodotti*: OxyEasy Mobile Product Upload non controlla i
doppioni.

**Le foto sono venute sgranate.**
Chi gestisce il sito può alzare la qualità in *WooCommerce → OxyEasy*, ma più
alzi e più lunga è l'attesa quando invii da fuori.

---

## 7. Per chi installa il plugin

Le impostazioni sono in **WooCommerce → OxyEasy**: l'indirizzo della schermata,
se gli articoli nascono in bozza o pubblicati, quante foto per articolo e la
qualità delle immagini. Possono usare OxyEasy Mobile Product Upload gli utenti con il permesso di
gestire i prodotti (amministratore e responsabile negozio).

I dettagli tecnici stanno nel [README](../README.md).
