# Umgebung der Laravel-Repos

Python gibt es nicht, Hilfsskripte mit `node`.

## Format und Prüfungen

- Nach jedem Edit/Write formatiert `.claude/hooks/post-edit.mjs` (Prettier, `php -l`, Pint). Dateien deshalb per Edit/Write ändern, nicht per Shell.
- Vor jedem Commit prüft `.githooks/pre-commit` das Format, auch bei Änderungen per Shell; `pnpm install` aktiviert den Hook.

## Staging-Deploy

Staging deployt nur manuell: ohne Rückfrage, wenn ein größeres Feature fertig und sein PR offen ist, sonst auf Pauls Wunsch. Kleine Änderungen nimmt Paul lokal ab.

`scripts/ci-deploy.sh [sha] [branch]` im Hintergrund starten: Es wartet auf die CI, deployt mit Prod-Dump und wartet aufs Ende. Danach Paul mit „deployed“ melden.

## Lokale Datenbank

`./db-sync.sh` (Git Bash) legt die lokale Datenbank neu an, importiert den neuesten Prod-Dump und migriert; lokale Daten gehen dabei verloren. `--uploads` holt auch die Uploads. Einstellungen in `.env` und `.claude/projekt.json` beschreibt der Kopf des Skripts. Der MySQL-Container gehört allen Laravel-Repos gemeinsam und wird im Home Repo unter `lokal/` verwaltet.

## Herd-Workspaces

- `herd workspace <name>` verknüpft den neuen Branch mit dem Hauptbranch auf `origin`. Ein nacktes `git push` würde dort landen und Produktion deployen. Im frischen Workspace deshalb sofort `git branch --unset-upstream` und beim ersten Push `git push -u origin <branch>`.
- `--database=clone` scheitert mit Fehler 1044, weil der MySQL-Benutzer keine Datenbanken anlegen darf. Der Workspace nutzt dann still die gemeinsame Datenbank: Schemaänderungen treffen die Hauptseite und andere Workspaces mit.
- Aufräumen nach dem Merge: aus dem Hauptordner `herd workspace:delete <name> --force`, statt den Worktree selbst zu löschen; Herd entfernt dabei auch Seite und Zertifikat. Vorher wie in `arbeitsweise.md` prüfen, dass alles gemergt und nichts uncommittet ist. Der Branch bleibt stehen, danach `git branch -D`.

## Cloud-Sessions

`.claude/hooks/cloud-setup.sh` richtet die Session beim Start ein. Herd, die MySQL-Datenbank und `db-sync.sh` gibt es in der Cloud nicht; Tests laufen dort wie in der CI gegen SQLite.

## Subagenten in Worktrees

Bekommen `docs/agents/implementer.md` als Grundlage.
