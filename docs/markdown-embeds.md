# Markdown-Embeds (benannte Textbausteine)

In gerendertem Markdown (News, FAQ, Termin-Vorlagen, Termine, Rollen, Snippets, …)
können benannte Textbausteine mit `{{KEY:args}}` eingefügt werden. Sie werden
serverseitig in HTML umgewandelt (`Olz\Common\Utils\EmbedUtils`, eingebunden über
`HtmlUtils::postprocess()`).

## Syntax

- `{{KEY}}`
- `{{KEY:arg1,arg2}}`
- Steht der Baustein allein auf einer Zeile (eigener Absatz), wird er als Block
  dargestellt; andernfalls wird er inline ersetzt.
- Unbekannte Keys oder ungültige Argumente werden als sichtbarer Fehler-Hinweis
  gerendert und geloggt, damit nichts stillschweigend verschwindet.

## Verfügbare Keys

### `{{GRAPH:…}}`

Zeichnet ein SVG-Diagramm aus Messreihen (`measurements`).

- `{{GRAPH:num_members}}`
- `{{GRAPH:Richterswil=num_members_in_8805+num_members_in_8833}}`
  (`Label=Name1+Name2` fasst mehrere Messreihen zu einer Linie zusammen)
- Mehrere Serien werden mit Komma getrennt.

### `{{RESSORT:username}}`

Zeigt ein Ressort (Rolle) mit den verantwortlichen Personen.

- `{{RESSORT:vorstand-role}}`
- `username` ist der Rollen-Benutzername (Fallback: alter Benutzername).

### `{{PHOTOS:sammlung}}`

Zeigt eine Foto-Matrix.

- `{{PHOTOS:training}}`, `{{PHOTOS:ol}}`, `{{PHOTOS:verein}}`
- Die Sammlungen sind vorerst in `EmbedUtils::getPhotoCollection()` definiert.

### `{{TODO:text}}`

Sichtbarer Hinweis für noch zu erledigende Anpassungen – insbesondere in
Termin-Vorlagen. Der Hinweis bleibt im Text und erscheint auch im daraus
erstellten Termin, bis er ersetzt wird.

- `{{TODO:Datum prüfen}}`
- `{{TODO}}` (Standardtext)
