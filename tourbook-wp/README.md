# Tour Book (WordPress plugin)

Public tour book for pics.loriskaufmann.ch, built from the Tour Debrief app (`/debrief/`).
Source is in `tourbook/`. Build the installable zip with:

```sh
cd tourbook-wp && rm -f tourbook.zip && zip -rq tourbook.zip tourbook -x '*.DS_Store'
```

Install: WordPress admin → Plugins → Add New Plugin → Upload Plugin → choose `tourbook.zip` → Install → Activate.
Then Tour book → Start here.

Privacy rule: the importer (`includes/import.php`, `tourbook_debrief_public()`) only keeps date, name, region,
danger, avalanche problems, weather/snow, high point, distance, vertical and "turned back". Everything else in a
debrief is dropped while reading. Keep it that way when adding fields.
