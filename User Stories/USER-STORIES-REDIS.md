# User Stories – Redis

**US-01 – Admin-Übersicht über Redis**
Als Admin möchte ich, dass die Übersicht aus einem Zwischenspeicher geladen wird, damit nicht bei jedem Aufruf die Datenbank abgefragt werden muss.
- Liegt für den ausgewählten Wochenendtag nichts Gültiges in Redis, werden die Daten aus der Datenbank geladen und in Redis gespeichert. Sonst kommen sie direkt aus Redis.
- Nach einer neuen Stimme oder dem Anlegen oder Löschen eines Mitarbeiters zeigt die Übersicht sofort den aktuellen Stand.
- Gespeicherte Daten sind höchstens 10 Minuten gültig.
- In Redis stehen nur ID, Benutzername und Stimme, keine Passwörter.
