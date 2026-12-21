# User Stories – ADV: Securing Web Forms

**US-01 – Sichere Sitzung**
Als Mitarbeiter möchte ich, dass meine Sitzung geschützt ist, damit niemand sie übernehmen kann.
- Nach dem Login wird eine neue Session-ID vergeben.
- Das Session-Cookie ist für JavaScript nicht lesbar und wird nicht an fremde Seiten mitgeschickt.
- Beim Abmelden und beim Schließen des Browsers endet die Sitzung.

**US-02 – Schutz vor XSS**
Als Mitarbeiter möchte ich, dass eingegebene Texte nicht als Code ausgeführt werden, damit niemand über die Seite Schadcode einschleusen kann.
- Benutzereingaben werden bei der Ausgabe immer maskiert.

**US-03 – Schutz vor CSRF**
Als Mitarbeiter möchte ich, dass nur Formulare der Anwendung selbst etwas verändern können, damit fremde Seiten nicht in meinem Namen handeln.
- Jedes Formular (Login, Abstimmen, Mitarbeiter anlegen und löschen) enthält ein CSRF-Token.
- Eine Anfrage ohne gültiges Token wird abgelehnt.

**US-04 – Honeypot gegen Bots**
Als Betreiber möchte ich, dass automatische Anmeldeversuche erkannt werden, damit Bots das Login-Formular nicht missbrauchen.
- Das Login-Formular enthält ein für Menschen unsichtbares Feld.
- Ist das Feld ausgefüllt, wird die Anmeldung abgelehnt.


