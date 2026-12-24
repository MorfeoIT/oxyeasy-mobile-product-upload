# Immagini del listing di wordpress.org

**Questa cartella non entra nello zip del plugin** (vedi `build.ps1`). Su
wordpress.org le immagini della scheda vivono in una cartella `assets/` dentro
il repository SVN, accanto a `trunk/` e `tags/`, e non vengono scaricate da chi
installa il plugin.

Al momento dell'invio i file vanno copiati così:

```
svn/
├── assets/          ← il contenuto di questa cartella
├── trunk/           ← il plugin
└── tags/1.3.0/
```

| File | Cosa è |
| --- | --- |
| `banner-1544x500.png` | Banner della scheda. |
| `banner-772x250.png` | Stesso banner per schermi piccoli: è la versione ridotta di quello grande, non un disegno diverso. |
| `icon-256x256.png` | Icona della scheda e dei risultati di ricerca. |
| `icon-128x128.png` | Icona piccola. |
| `screenshot-1.jpg` | La schermata di caricamento sul telefono. |
| `screenshot-2.jpg` | Le impostazioni, sotto WooCommerce. |

Le didascalie delle schermate stanno nel `readme.txt`, sezione `== Screenshots ==`,
**nell'ordine dei file**: la prima riga descrive `screenshot-1`, la seconda
`screenshot-2`. Se se ne aggiunge una in mezzo vanno rinumerati entrambi.
