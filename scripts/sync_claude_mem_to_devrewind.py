#!/usr/bin/env python3
"""
Aide à la préparation de l'entretien annuel : extrait le travail pro (PMB Services) tracé
dans claude-mem et prépare un import DevRewind, sous revue humaine.

Deux modes, jamais mélangés dans une seule exécution :

  triage   (par défaut) Parcourt claude-mem en LECTURE SEULE (copie horodatée), liste les
           observations depuis --since par jour/projet, et signale les jours qui ont déjà
           une entrée DevRewind à proximité (± 3 jours). Ne rédige aucune description :
           ça reste un jugement humain (ou une session Claude Code) à partir des titres.
           Écrit un rapport JSON dans --out. N'écrit jamais dans DevRewind.

  apply    Importe un fichier d'entrées déjà validées (format devrewind_claudemem.json :
           liste de {date, type, description, tags}) et, optionnellement, un fichier SQL de
           mise à jour de tags, dans une seule transaction. Ne s'exécute qu'avec --apply
           explicite, jamais par défaut.

Exemples :
    sync_claude_mem_to_devrewind.py triage --since 2026-09-19
    sync_claude_mem_to_devrewind.py apply --entries devrewind_claudemem.json \\
        --tags-sql devrewind_tags_maj.sql --apply
"""

import argparse
import json
import shutil
import sqlite3
import sys
import tempfile
from pathlib import Path

DEFAULT_CLAUDE_MEM_DB = Path.home() / ".claude-mem" / "claude-mem.db"
DEFAULT_DEVREWIND_DB = (
    Path.home() / "script" / "Github" / "DevRewind" / "backend" / "database" / "devrewind.db"
)

# Projets personnels connus à exclure par défaut du triage (cf. périmètre défini avec Greg :
# domotique, Focus Forge, nightshift, Rust, Hermes/Raspberry Pi, carrière/perso).
DEFAULT_EXCLUDE_PROJECTS = {
    "nightshift", "hermes-agent", ".hermes", "hermes-data", "mcp-noctua",
    "OpenWebUi", "Darkmoon", "StreamDeck", "soundboard-jdr", "DndSort",
    "openclaw", "croccal", "Github",
}

VALID_TYPES = {"development", "satisfaction", "insatisfaction", "interest"}


def snapshot_claude_mem_db(src: Path) -> Path:
    """Copie claude-mem.db (+ WAL/SHM si présents) dans un dossier temporaire, lecture seule."""
    if not src.exists():
        sys.exit(f"claude-mem introuvable : {src}")
    tmp_dir = Path(tempfile.mkdtemp(prefix="claude-mem-snapshot-"))
    dest = tmp_dir / src.name
    shutil.copy2(src, dest)
    for suffix in ("-wal", "-shm"):
        sidecar = src.with_name(src.name + suffix)
        if sidecar.exists():
            shutil.copy2(sidecar, tmp_dir / sidecar.name)
    return dest


def open_ro(db_path: Path) -> sqlite3.Connection:
    conn = sqlite3.connect(f"file:{db_path}?mode=ro", uri=True)
    conn.row_factory = sqlite3.Row
    return conn


def cmd_triage(args: argparse.Namespace) -> None:
    snap = snapshot_claude_mem_db(Path(args.claude_mem_db))
    try:
        mem = open_ro(snap)
        exclude = set(args.exclude_projects.split(",")) if args.exclude_projects else DEFAULT_EXCLUDE_PROJECTS

        where = ["date(created_at_epoch/1000,'unixepoch','localtime') >= ?"]
        params = [args.since]
        if args.keywords:
            # Recherche plein texte ciblée (FTS5) plutôt qu'un balayage exhaustif : plus
            # efficace pour retrouver des activités rares (réunions, priorisation, estimation)
            # qu'un dump mensuel — cf. constat de la passe manuelle du 2026-09-21.
            mem_sql = """
                SELECT o.id, date(o.created_at_epoch/1000,'unixepoch','localtime') AS d,
                       o.project, o.title, o.subtitle
                FROM observations o
                JOIN observations_fts f ON f.rowid = o.id
                WHERE observations_fts MATCH ? AND {where}
                ORDER BY d
            """.format(where=" AND ".join(where))
            rows = mem.execute(mem_sql, [args.keywords] + params).fetchall()
        else:
            mem_sql = """
                SELECT id, date(created_at_epoch/1000,'unixepoch','localtime') AS d,
                       project, title, subtitle
                FROM observations
                WHERE {where}
                ORDER BY d
            """.format(where=" AND ".join(where))
            rows = mem.execute(mem_sql, params).fetchall()

        candidates = [r for r in rows if r["project"] not in exclude]
        mem.close()
    finally:
        shutil.rmtree(snap.parent, ignore_errors=True)

    dr = sqlite3.connect(args.devrewind_db)
    existing_dates = {
        r[0] for r in dr.execute("SELECT date FROM entries").fetchall()
    }
    dr.close()

    by_day: dict[str, dict] = {}
    for r in candidates:
        day = by_day.setdefault(r["d"], {"project_titles": [], "near_existing": False})
        day["project_titles"].append(f"[{r['project']}] {r['title']}")

    for day, info in by_day.items():
        from datetime import date as _date, timedelta
        d0 = _date.fromisoformat(day)
        info["near_existing"] = any(
            abs((d0 - _date.fromisoformat(ed)).days) <= 3 for ed in existing_dates
        )

    report = {
        "since": args.since,
        "excluded_projects": sorted(exclude),
        "days": [
            {
                "date": day,
                "near_existing_devrewind_entry": info["near_existing"],
                "observation_titles": info["project_titles"],
            }
            for day, info in sorted(by_day.items())
        ],
    }
    Path(args.out).write_text(json.dumps(report, ensure_ascii=False, indent=2), encoding="utf-8")
    print(f"{len(by_day)} jour(s) avec activité candidate depuis {args.since} -> {args.out}")
    print("Rappel : aucune description n'est générée ici — relire les titres, écarter le "
          "perso/hors-sujet, rédiger les entrées à la main (ou via une session Claude Code) "
          "avant d'utiliser le mode 'apply'.")


def cmd_apply(args: argparse.Namespace) -> None:
    if not args.apply:
        sys.exit("Mode apply : passer --apply explicitement pour confirmer l'écriture.")

    entries = json.loads(Path(args.entries).read_text(encoding="utf-8"))
    for e in entries:
        if e.get("type") not in VALID_TYPES:
            sys.exit(f"type invalide : {e.get('type')!r} (date {e.get('date')})")
        if not e.get("date"):
            sys.exit(f"date manquante pour une entrée : {e!r}")

    tags_sql = Path(args.tags_sql).read_text(encoding="utf-8") if args.tags_sql else None

    conn = sqlite3.connect(args.devrewind_db)
    try:
        conn.execute("BEGIN")
        for e in entries:
            conn.execute(
                "INSERT INTO entries (date, type, description, tags) VALUES (?, ?, ?, ?)",
                (e["date"], e["type"], e["description"], e.get("tags", "")),
            )
        if tags_sql:
            conn.executescript(tags_sql)
        integrity = conn.execute("PRAGMA integrity_check").fetchone()[0]
        if integrity != "ok":
            raise RuntimeError(f"integrity_check a échoué : {integrity}")
        conn.commit()
    except Exception:
        conn.rollback()
        raise
    finally:
        total = conn.execute("SELECT COUNT(*) FROM entries").fetchone()[0]
        conn.close()

    print(f"{len(entries)} entrée(s) importée(s). Total DevRewind : {total}.")


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("--claude-mem-db", default=str(DEFAULT_CLAUDE_MEM_DB))
    parser.add_argument("--devrewind-db", default=str(DEFAULT_DEVREWIND_DB))
    sub = parser.add_subparsers(dest="command", required=True)

    p_triage = sub.add_parser("triage", help="Liste l'activité claude-mem candidate (lecture seule, aucune écriture)")
    p_triage.add_argument("--since", required=True, help="Date de départ YYYY-MM-DD")
    p_triage.add_argument("--exclude-projects", help="Liste de projets à exclure, séparés par des virgules")
    p_triage.add_argument("--keywords", help="Requête FTS5 ciblée (ex: 'réunion OR visio OR priorité')")
    p_triage.add_argument("--out", default="triage_report.json")
    p_triage.add_argument("--dry-run", action="store_true", help="Ignoré : triage n'écrit jamais dans DevRewind")
    p_triage.set_defaults(func=cmd_triage)

    p_apply = sub.add_parser("apply", help="Importe un lot d'entrées validées dans DevRewind")
    p_apply.add_argument("--entries", required=True, help="Fichier JSON d'entrées validées")
    p_apply.add_argument("--tags-sql", help="Fichier SQL idempotent de mise à jour de tags (optionnel)")
    p_apply.add_argument("--apply", action="store_true", help="Confirme l'écriture (obligatoire)")
    p_apply.set_defaults(func=cmd_apply)

    args = parser.parse_args()
    args.func(args)


if __name__ == "__main__":
    main()
