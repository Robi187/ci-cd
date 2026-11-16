# ADV-Modul: Designing for Privacy by Default

Projekt: **Stage Staff** – Verfügbarkeitsplanung für Barmitarbeiter (Symfony 7.3, Doctrine, Twig, SQLite)

---

## 1. Worum geht es?

**Privacy by Design and by Default** steht in **Art. 25 DSGVO**.

- **by Design:** Datenschutz wird schon beim Entwickeln eingeplant – nicht nachträglich angeflickt.
- **by Default:** Die Voreinstellung ist immer die datenschutzfreundlichste. Der Benutzer muss nichts
  „abschalten", um geschützt zu sein.

Wichtig: Auch die Stimmen („Ja", „Nein", „Wenn nötig") sind **personenbezogene Daten**, weil sie
einer bestimmten Person zugeordnet sind.

### Die Grundsätze im Überblick

| Grundsatz | Bedeutung | Merksatz |
|---|---|---|
| Datenminimierung | nur speichern, was wirklich gebraucht wird | „Was ich nicht speichere, kann nicht verloren gehen." |
| Zweckbindung | Daten nur für den erhobenen Zweck nutzen | Stimmen sind für den Dienstplan, nicht zur Leistungskontrolle. |
| Datenschutzfreundliche Voreinstellungen | Standard = sicherste Option | Neue Konten sind User, nicht Admin. |
| Zugriffsbeschränkung (Need-to-know) | jeder sieht nur, was er braucht | Mitarbeiter sehen nur ihre eigenen Stimmen. |
| Speicherbegrenzung | löschen, wenn nicht mehr gebraucht | Stimmen werden nach 90 Tagen gelöscht. |
| Transparenz & Betroffenenrechte | informieren, Auskunft, Löschung | Datenschutz-Seite, Lösch-Funktion. |

---

## 2. Umsetzung im Projekt – was steht wo?

### 2.1 Datenminimierung

**Gespeichert wird nur:**

| Entity | Felder |
|---|---|
| `src/Entity/Mitarbeiter.php` | Benutzername, Rollen, Passwort-**Hash** |
| `src/Entity/Verfuegbarkeit.php` | Mitarbeiter, Tag, Status (`ja` / `wenn_noetig` / `nein`) |

Keine E-Mail, keine Telefonnummer, kein Geburtsdatum – und auch **kein separater Anzeigename**:
überall (Navigation, Übersicht, Mitarbeiterliste) wird der Benutzername angezeigt. Ein zweites Feld
für denselben Zweck (die Person erkennen) wäre doppelte Datenhaltung.

> **Zum Erzählen:** Die erste Version hatte bei Abwesenheiten ein Feld „Grund" (z. B. „Krank").
> Das wären **Gesundheitsdaten** – besonders geschützt nach **Art. 9 DSGVO**. Die aktuelle Version
> speichert bewusst nur Ja/Nein/Wenn nötig, ohne Begründung.

### 2.2 Zugriffsbeschränkung (Need-to-know)

| Was | Wo |
|---|---|
| User bekommt nur die eigenen Stimmen aus der DB – andere werden **gar nicht geladen** | `src/Controller/UebersichtController.php` → `findBy(['mitarbeiter' => $this->getUser()])` |
| User kann nur für sich selbst abstimmen (Server ignoriert das Feld `mitarbeiter`) | `src/Controller/UebersichtController.php` → `$mitarbeiter = $this->getUser()` |
| Admin kann die Stimmen **nur lesen**, nicht ändern – ein POST vom Admin wird mit `403` abgelehnt | `src/Controller/UebersichtController.php` → `createAccessDeniedException()` |
| Admin zählt nicht als Mitarbeiter: steht nicht in der Übersicht, nicht in der Zählung und stimmt nicht ab | `src/Controller/UebersichtController.php` → `array_filter(… !$m->isAdmin())` |
| Mitarbeiterverwaltung nur für Admins | `config/packages/security.yaml` → `access_control` **und** `#[IsGranted('ROLE_ADMIN')]` in `src/Controller/MitarbeiterController.php` |
| Getrennte Ansichten | `templates/uebersicht/meine.html.twig` (User) / `templates/uebersicht/index.html.twig` (Admin) |

**Wichtig:** Daten nur im Template auszublenden reicht nicht – im HTML-Quelltext oder über
manipulierte Requests wären sie trotzdem erreichbar. Darum filtert der **Controller**.

### 2.3 Datenschutzfreundliche Voreinstellungen (der Kern von „by Default")

| Voreinstellung | Wo |
|---|---|
| Admin-Checkbox ist standardmäßig **nicht** angehakt | `templates/mitarbeiter/index.html.twig` |
| Ohne weitere Rolle ist jeder nur `ROLE_USER` | `src/Entity/Mitarbeiter.php` → `getRoles()` |
| Keine Selbstregistrierung – nur Admins legen Konten an | es gibt schlicht keine Registrierungs-Route |
| Session-Cookie von Anfang an abgesichert | `config/packages/framework.yaml` |

### 2.4 Speicherbegrenzung

**Konfiguration – eine einzige Stelle:**

```yaml
# config/services.yaml
parameters:
    app.aufbewahrung_tage: 90
```

**Verwendet in:**

| Datei | Aufgabe |
|---|---|
| `src/Command/AlteStimmenLoeschenCommand.php` | holt den Wert per `#[Autowire('%app.aufbewahrung_tage%')]` und löscht alles vor dem Stichtag |
| `src/Repository/VerfuegbarkeitRepository.php` → `loescheAelterAls()` | DELETE-Query: `v.tag < :stichtag` |
| `src/Controller/DatenschutzController.php` | zeigt **denselben** Wert auf der Datenschutz-Seite an – Text und Realität können nicht auseinanderlaufen |

**Ausführen:**

```bash
docker compose exec -u www-data app php bin/console app:alte-stimmen-loeschen
```

Ausgabe z. B.: `[OK] 2 Stimme(n) vor dem 11.08.2026 gelöscht (Aufbewahrung: 90 Tage).`

> Im echten Betrieb läuft der Befehl automatisch per **Cronjob**, z. B. jede Nacht um 3 Uhr:
> `0 3 * * * php /var/www/html/bin/console app:alte-stimmen-loeschen`

### 2.5 Recht auf Löschung (Art. 17 DSGVO)

| Was | Wo |
|---|---|
| Route `POST /mitarbeiter/{id}/loeschen` (nur Admin) | `src/Controller/MitarbeiterController.php` → `loeschen()` |
| Alle Stimmen des Mitarbeiters werden mitgelöscht | `src/Repository/VerfuegbarkeitRepository.php` → `loescheVonMitarbeiter()` |
| Lösch-Button pro Zeile, nicht beim eigenen Konto | `templates/mitarbeiter/index.html.twig` |

Details:
- Löschen nur per **POST** – ein GET (Link) darf nie Daten verändern. GET auf die URL → `405`.
- Ein Admin kann sich **nicht selbst** löschen (sonst sperrt er sich aus).

> **Wichtiger Fund – gut für die Präsentation:**
> In `Verfuegbarkeit.php` steht `onDelete: 'CASCADE'`. Eigentlich sollte die Datenbank die Stimmen
> automatisch mitlöschen. **SQLite setzt Fremdschlüssel aber standardmäßig nicht durch**
> (`PRAGMA foreign_keys = 0`). Ohne eigenen Code wären die Stimmen als verwaiste Daten liegen
> geblieben – ein Datenschutz-Verstoß. Darum löscht `loescheVonMitarbeiter()` sie ausdrücklich.
>
> Prüfen:
> ```bash
> docker compose exec -u www-data app php bin/console dbal:run-sql "SELECT * FROM pragma_foreign_keys()"
> ```

### 2.6 Transparenz (Art. 13 DSGVO)

| Was | Wo |
|---|---|
| Datenschutz-Seite `/datenschutz` | `src/Controller/DatenschutzController.php`, `templates/datenschutz/index.html.twig` |
| Ohne Login lesbar (man muss es **vor** der Anmeldung lesen können) | `config/packages/security.yaml` → `{ path: ^/datenschutz, roles: PUBLIC_ACCESS }` |
| Link in der Navigation und auf der Login-Seite | `templates/base.html.twig` |

Die Seite beantwortet: **Was** wird gespeichert, **wozu**, **wer** sieht es, **wie lange**,
welche **Cookies** gibt es, welche **Rechte** habe ich.

### 2.7 Cookies und Dritte

```yaml
# config/packages/framework.yaml
framework:
    session:
        cookie_httponly: true   # JavaScript kann das Cookie nicht auslesen (Schutz vor Diebstahl per XSS)
        cookie_samesite: lax    # fremde Seiten bekommen das Cookie bei POST-Anfragen nicht mitgeschickt
        cookie_secure: auto     # bei HTTPS nur verschlüsselt übertragen
        cookie_lifetime: 0      # Cookie verschwindet beim Schließen des Browsers
```

- Das Session-Cookie ist das **einzige** Cookie und technisch notwendig → **kein Cookie-Banner nötig**.
- Keine externen Inhalte (keine Google Fonts, kein CDN, kein Analytics) → die IP-Adresse geht an
  niemanden außer den eigenen Server. Prüfbar in `templates/base.html.twig`: keine einzige externe URL.
- Bei `http://localhost` fehlt das `secure`-Flag – das ist korrekt, `auto` setzt es nur bei HTTPS.

### 2.8 Passwörter und Login

| Was | Wo |
|---|---|
| Passwörter nur als bcrypt-Hash, auch der Admin kann sie nicht lesen | `src/Controller/MitarbeiterController.php` → `$hasher->hashPassword()` |
| Login-Fehler verrät nicht, ob der Benutzername existiert | `templates/security/login.html.twig` → „Benutzername oder Passwort falsch." |

---

## 3. Live-Demo für die Präsentation

1. **Ohne Login** `http://localhost/datenschutz` öffnen → Seite ist lesbar.
2. Als **User** (`anna`) einloggen → nur „Meine Verfügbarkeit", keine fremden Namen.
   Rechtsklick → *Seitenquelltext*: auch dort keine fremden Daten.
3. **Cookie zeigen:** F12 → *Application/Speicher* → *Cookies* → `PHPSESSID` mit `HttpOnly` und `SameSite=Lax`, kein Ablaufdatum.
4. Als **Admin** (`chef`) einen Testmitarbeiter anlegen → Admin-Checkbox ist leer (Default).
5. Mit dem Testmitarbeiter abstimmen, dann als Admin **löschen** → Stimmen sind weg:
   ```bash
   docker compose exec -u www-data app php bin/console dbal:run-sql "SELECT * FROM verfuegbarkeit"
   ```
6. **Speicherbegrenzung** zeigen: alte Test-Stimme einfügen und den Befehl laufen lassen:
   ```bash
   docker compose exec -u www-data app php bin/console dbal:run-sql "INSERT INTO verfuegbarkeit (mitarbeiter_id, tag, status) VALUES (3, '2026-01-10', 'ja')"
   docker compose exec -u www-data app php bin/console app:alte-stimmen-loeschen
   ```

---

## 4. Was ich dem Lehrer sagen kann (Kurzfassung)

> „Ich habe Datenschutz von Anfang an eingeplant. Ich speichere nur Benutzername,
> Passwort-Hash, Rolle und die Stimmen – das Feld ‚Grund' habe ich bewusst entfernt, weil das
> Gesundheitsdaten wären. Ein Mitarbeiter sieht nur seine eigenen Daten; die anderen werden im
> Controller gar nicht erst geladen. Die Voreinstellungen sind die sichersten: neue Konten sind
> User, nicht Admin, und es gibt keine Selbstregistrierung. Stimmen werden nach 90 Tagen gelöscht –
> die Frist steht an einer einzigen Stelle in `services.yaml` und wird auch auf der Datenschutz-Seite
> angezeigt. Ein Admin kann Mitarbeiter samt aller Stimmen löschen. Dabei habe ich festgestellt,
> dass SQLite `ON DELETE CASCADE` standardmäßig ignoriert, darum lösche ich die Stimmen explizit.
> Es gibt nur ein technisch notwendiges Session-Cookie, abgesichert mit HttpOnly und SameSite,
> und keine externen Inhalte – deshalb braucht die Seite keinen Cookie-Banner."

### Mögliche Fragen

| Frage | Antwort |
|---|---|
| Warum kein Cookie-Banner? | Nur ein technisch notwendiges Session-Cookie, kein Tracking, keine Dritten → keine Einwilligung nötig. |
| Warum 90 Tage? | Für die Dienstplanung braucht man nur kommende und kürzlich vergangene Wochenenden. Die Zahl ist in `config/services.yaml` an einer Stelle änderbar. |
| Warum Daten im Controller filtern statt im Template? | Was im Template nur versteckt wird, steht trotzdem im HTML oder ist per manipuliertem Request erreichbar. |
| Was passiert mit den Stimmen, wenn ein Mitarbeiter gelöscht wird? | Werden explizit mitgelöscht (`loescheVonMitarbeiter()`), weil SQLite Fremdschlüssel standardmäßig nicht durchsetzt. |
| Kann der Admin Passwörter sehen? | Nein, gespeichert ist nur ein bcrypt-Hash. |
| Was fehlt noch? | siehe Abschnitt 5 |

---

## 5. Grenzen / Was noch fehlt (ehrlich sagen)

1. **Löschung alter Stimmen ist nicht automatisch** – der Befehl muss gestartet werden. Im Betrieb
   bräuchte es einen **Cronjob**. Auf der Datenschutz-Seite steht „automatisch gelöscht" – das stimmt
   nur mit Cronjob.
2. **Löschen ohne Rückfrage und ohne CSRF-Token** – ein Klick löscht sofort. `samesite=lax` schützt
   teilweise, weil fremde Seiten das Cookie bei POST nicht mitschicken.
3. **Auskunft / Datenübertragbarkeit (Art. 15 / 20)** nur über den Admin – ein Export
   „Meine Daten herunterladen" (z. B. JSON) fehlt.
4. **Kein HTTPS** in der lokalen Umgebung – im Betrieb Pflicht, damit Passwort und Cookie
   verschlüsselt übertragen werden.

---

## 6. Alle beteiligten Dateien

| Datei | Neu / geändert | Inhalt |
|---|---|---|
| `config/services.yaml` | geändert | Parameter `app.aufbewahrung_tage` |
| `config/packages/framework.yaml` | geändert | Session-Cookie-Einstellungen |
| `config/packages/security.yaml` | geändert | `/datenschutz` öffentlich, Zugriffsregeln |
| `src/Command/AlteStimmenLoeschenCommand.php` | neu | Speicherbegrenzung |
| `src/Controller/DatenschutzController.php` | neu | Datenschutz-Seite |
| `src/Controller/MitarbeiterController.php` | geändert | Aktion `loeschen()` |
| `src/Controller/UebersichtController.php` | – | User sieht nur eigene Daten (aus früherem Schritt) |
| `src/Repository/VerfuegbarkeitRepository.php` | geändert | `loescheVonMitarbeiter()`, `loescheAelterAls()` |
| `templates/datenschutz/index.html.twig` | neu | Text der Datenschutz-Seite |
| `templates/mitarbeiter/index.html.twig` | geändert | Lösch-Button |
| `templates/base.html.twig` | geändert | Datenschutz-Link |
