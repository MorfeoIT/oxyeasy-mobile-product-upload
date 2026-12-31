# OxyEasy Mobile Product Upload

Plugin WordPress per caricare articoli su **WooCommerce dal telefono**: una
schermata sola, foto alleggerite prima dell'invio, niente bacheca.

Serve a chi mette a catalogo roba tutti i giorni — usato, magazzino, banco del
mercato — e a cui wp-admin su uno schermo da 6 pollici fa perdere più tempo di
quanto ne faccia risparmiare.

*Add WooCommerce products from your phone: one screen, photos shrunk before upload.*

<img src="wporg-assets/screenshot-1.jpg" alt="La schermata di caricamento sul telefono: foto, titolo, prezzo, quantità e un pulsante" width="360">

Zip da installare: [Releases](https://github.com/MorfeoIT/oxyeasy-mobile-product-upload/releases/latest). WordPress 6.0+, WooCommerce, PHP 7.4+.

## Installazione

Costruisci lo zip e installalo da **Plugin → Aggiungi nuovo → Carica plugin**:

```powershell
powershell -ExecutionPolicy Bypass -File .\build.ps1
```

Oppure copia la cartella in `wp-content/plugins/oxyeasy-mobile-product-upload/` e attiva.

Dopo l'attivazione: **WooCommerce → OxyEasy** mostra l'indirizzo della schermata
(`iltuosito.it/carica`) e le impostazioni. Apri quell'indirizzo dal telefono e
aggiungilo alla schermata home: da lì si apre a tutto schermo come un'app.

Dalla bacheca ci si arriva da **WooCommerce → Carica un articolo** o dalla voce
**OxyEasy** nella barra in alto, presente anche sul lato pubblico del sito.

Il manuale per chi carica gli articoli è in
[docs/manuale-utente.md](docs/manuale-utente.md).

## Come funziona

```
telefono                          plugin (dentro WordPress)          WooCommerce
--------                          -------------------------          -----------
apre /carica ───────────────────► sessione WordPress
                                  capability edit_products
scatta foto
 └ compressione nel browser
   1600px, JPEG adattivo ──POST─► /wp-json/wp-easy/v1/products
                                   ├─ media_handle_upload ─────────► libreria media
                                   └─ WC_Product_Simple ──────────► prodotto
```

Niente chiavi API, niente segreti da conservare, niente account separati: il
plugin gira dentro il sito e usa la sessione dell'utente. È la differenza
rispetto a un servizio esterno, che per fare le stesse cose avrebbe bisogno di
quattro credenziali per negozio e di un posto dove tenerle.

### File

| Percorso                              | Cosa fa                                                     |
| ------------------------------------- | ----------------------------------------------------------- |
| `oxyeasy-mobile-product-upload.php`    | Intestazione del plugin, attivazione, regole di riscrittura. |
| `includes/class-wp-easy.php`          | Opzioni, permessi, avviso se manca WooCommerce.              |
| `includes/class-wp-easy-screen.php`   | Indirizzo `/carica`, controllo accessi, manifest.            |
| `includes/class-wp-easy-rest.php`     | Endpoint REST: crea l'articolo, elenca lo storico.           |
| `includes/class-wp-easy-settings.php` | Pagina in bacheca sotto WooCommerce.                         |
| `templates/screen.php`                | La pagina HTML della schermata.                              |
| `assets/app.js`                       | Compressione delle foto e invio.                             |
| `assets/app.css`                      | Stile della schermata.                                       |
| `languages/`                          | `.pot`, `.po`, `.mo` e `.l10n.php` delle traduzioni.         |
| `dev-mock.html`                       | Prova dell'interfaccia senza WordPress (fuori dallo zip).    |

### Scelte da sapere

- **La schermata non carica il tema.** Su un negozio vero il tema porta header,
  menu, banner dei cookie e chat: tutta roba che sul telefono si mette tra
  l'utente e il pulsante «Carica».
- **Le foto si comprimono nel browser, non sul server.** Il collo di bottiglia è
  la rete mobile in salita, non la CPU del server: comprimere dopo l'invio non
  risolverebbe il problema vero.
- **Se una foto fallisce, quelle già caricate vengono rimosse.** Meglio niente
  che immagini orfane nella libreria media di un negozio in produzione.
- **La quantità vuota significa magazzino non gestito**, non «zero pezzi».

## Traduzioni

Il plugin segue la procedura standard di WordPress: **i testi sorgente sono in
inglese** e il text domain coincide con lo slug, l'italiano è una traduzione come le altre. Lingue incluse: inglese
(sorgente), italiano, spagnolo, francese, tedesco, portoghese del Brasile.

I testi che compaiono nel JavaScript non stanno in `app.js`: arrivano già
tradotti da PHP dentro `DATA.i18n` (vedi `WP_Easy_Screen::js_strings()`), così
finiscono nel `.pot` insieme a tutti gli altri. I segnaposto `%s`, `%d` e
`%1$s` li sostituisce la funzione `fmt()` di `app.js`.

Dopo aver aggiunto o cambiato una stringa nel codice, il ciclo è questo (i
comandi `wp i18n` richiedono WP-CLI):

```bash
wp i18n make-pot . languages/oxyeasy-mobile-product-upload.pot --domain=oxyeasy-mobile-product-upload
```

Poi si traducono le nuove voci nei `.po` e si ricompila:

```bash
wp i18n make-mo languages languages && wp i18n make-php languages
```

I `.l10n.php` sono la cache introdotta da WordPress 6.5: senza, funziona
comunque, con, le traduzioni si caricano più in fretta.

Per aggiungere una lingua basta copiare un `.po`, cambiare l'intestazione
`Language:` e il nome del file (`oxyeasy-mobile-product-upload-<locale>.po`).

### Punti di aggancio per gli add-on

Questo plugin è gratuito e completo: non contiene codice bloccato che si
sblocca pagando. Le funzioni aggiuntive vivono in un **plugin separato** che si
aggancia qui. Questi sono i punti previsti perché non debba duplicare codice.

| Gancio                       | Quando                | Serve a                                                        |
| ---------------------------- | --------------------- | -------------------------------------------------------------- |
| `oxyeasy_capability`         | filtro                | Cambiare chi può caricare (default `edit_products`).            |
| `oxyeasy_publish_capability` | filtro                | Cambiare chi può pubblicare (default `publish_products`).       |
| `oxyeasy_app_data`           | filtro                | Aggiungere dati al JavaScript: elenchi, testi, articolo da modificare. |
| `oxyeasy_head`               | azione, in `<head>`   | Caricare fogli di stile propri (non c'è `wp_head()`).           |
| `oxyeasy_form_fields`        | azione, in fondo ai campi | Stampare campi propri nel modulo.                           |
| `oxyeasy_before_save`        | azione                | Toccare il prodotto prima del salvataggio (categorie, codice).  |
| `oxyeasy_product_created`    | azione                | Notifiche, registri, code di approvazione.                      |
| `oxyeasy_create_response`    | filtro                | Aggiungere dati alla risposta che torna alla schermata.         |
| `oxyeasy_history_items`      | filtro                | Cambiare cosa si vede nello storico.                            |
| `oxyeasy_footer`             | azione, fine pagina   | Stampare script propri (non c'è `wp_footer()`).                 |

Fino alla 1.5.1 questi ganci si chiamavano `wp_easy_*`. I nomi vecchi valgono
ancora e WordPress li segnala come deprecati: il prefisso `wp_` è di WordPress,
e un plugin non lo deve usare.

Lato browser: un campo stampato da `oxyeasy_form_fields` viene inviato **solo se
porta l'attributo** `data-wp-easy-field="nome"`; dopo un caricamento riuscito
viene azzerato da solo. Sono disponibili tre eventi sul `document`:
`wp-easy:created` (con la risposta del server), `wp-easy:reset` e
`wp-easy:photos-rendered`, che serve agli add-on che disegnano comandi sopra le
miniature: quelle vengono ricostruite da capo a ogni cambiamento, quindi i
comandi vanno riapplicati a ogni evento.

## Stato

Provato su un WordPress vero (7.0.3, con WooCommerce). Verificati il giro completo di caricamento con due foto, la galleria, il
magazzino gestito e non gestito, i permessi negati a un utente senza diritti, lo
storico e le sei lingue.

Non ancora fatto: modifica di un articolo già caricato, categorie, varianti,
SKU, coda offline per quando manca campo.
