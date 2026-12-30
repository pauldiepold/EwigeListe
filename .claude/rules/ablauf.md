# Branches, Merge und Deploy

Der Name des Hauptbranches und der Deploy-Weg stehen im `CLAUDE.md` des Repos. Arbeitsbranch zum Aufräumen ist der Hauptbranch. Nennt das `CLAUDE.md` einen Integrations-Branch, tritt er hier überall an die Stelle des Hauptbranches, und der Hauptbranch bleibt unberührt.

- Jede Änderung, auch reine Doku, ohne Rückfrage auf einem eigenen Branch vom Hauptbranch und per PR (Skill `pr`). Ein Push auf den Hauptbranch deployt Produktion, deshalb landet dort nur der gemergte PR.
- Abschluss eines Tickets: alle Prüfungen aus `CLAUDE.md` grün, PR nach dem Hauptbranch, erst nach Pauls Abnahme mergen (Squash) und das Issue schließen.
- „Deploy“ heißt Staging; Produktion nur, wenn Paul sie ausdrücklich nennt.
