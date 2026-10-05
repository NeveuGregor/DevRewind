# /ingest-rewind — MCP d'automatisation DevRewind

## Contexte

DevRewind est un journal d'activité local (PHP/SQLite + Vue 3). L'entretien
annuel approche et le journal n'est pas assez alimenté : trop d'activité
(sessions Claude Code, observations claude-mem) n'y est jamais reportée
faute d'un moyen rapide de le faire.

Objectif : une commande `/ingest-rewind`, utilisable depuis n'importe quel
projet (pas seulement DevRewind), qui regarde la dernière entrée du journal,
compose un brouillon de nouvelles entrées à partir de l'activité récente, et
les pousse après validation.

## Non-objectifs

- Pas d'authentification réseau : usage confirmé 100% local, même machine,
  backend Apache déjà loopback-only (cf. README).
- Pas de source git log ni de mode interactif de saisie comme source
  primaire — sources retenues : claude-mem + résumé de session en cours.
  L'étape de relecture du brouillon (§ Flux, étape 5) reste une validation
  humaine, pas une collecte interactive de données.
- Pas de nouveau contrat d'API PHP : `entries.php` ne change pas.
- Pas de déduplication automatique côté serveur.

## Architecture

```
DevRewind/
└── mcp/                      # nouveau — serveur MCP Node (stdio)
    ├── package.json          # dépendance: @modelcontextprotocol/sdk
    └── server.js             # 3 tools, appelle l'API HTTP existante

~/.claude/commands/ingest-rewind.md   # slash command, scope USER (global)
~/.claude.json (ou équivalent Hermes) # déclaration MCP, scope USER (global)
```

Le serveur MCP est un wrapper HTTP mince vers l'API PHP existante
(`http://localhost/DevRewind/backend/api/entries.php` via Apache — URL
configurable par variable d'environnement pour ne pas coder en dur
l'installation). Aucune logique de validation n'est dupliquée : `Entry.php`
reste l'unique source de vérité (types valides, longueurs, format de date).

Scope **user** (pas projet) pour le serveur MCP et la commande : le besoin
est de logguer l'activité globale de Grégor, pas seulement le développement
de DevRewind — la commande doit fonctionner en travaillant sur PMB ou tout
autre projet.

## Tools MCP exposés

### `get_last_entry()`
- Entrée : aucune.
- Sortie : la dernière entrée (`id`, `date`, `type`, `description`, `tags`)
  ou `null` si le journal est vide.
- Implémentation : `GET /api/entries.php?limit=1` (déjà trié par
  `date DESC, created_at DESC`).

### `list_entries({ dateFrom, type? })`
- Entrée : `dateFrom` (YYYY-MM-DD, obligatoire), `type` (optionnel, un des 4
  types valides).
- Sortie : tableau d'entrées depuis `dateFrom`.
- Implémentation : `GET /api/entries.php?dateFrom=...&type=...`.
- Usage : permet à l'agent de vérifier ce qui est déjà loggé avant de
  proposer un brouillon, pour éviter les doublons (logique côté prompt, pas
  côté serveur MCP).

### `create_entries({ entries: [{ date, type, description, tags? }, ...] })`
- Entrée : tableau de 1 à N entrées.
- Sortie : tableau des entrées créées (avec leur `id`), et la liste des
  entrées rejetées avec leur message d'erreur le cas échéant.
- Implémentation : une boucle de `POST /api/entries.php` par entrée (l'API
  existante ne prend qu'un objet ; pas de traitement batch côté PHP). Un
  échec sur une entrée n'annule pas les autres — chaque résultat est
  reporté individuellement à l'appelant.

## Flux de la commande `/ingest-rewind`

1. Appeler `get_last_entry` → date de départ (`dateFrom`). Si le journal est
   vide, demander à l'utilisateur une date de départ raisonnable.
2. Rassembler l'activité depuis cette date :
   - interroger claude-mem (observations depuis `dateFrom`) ;
   - résumer ce qui a été fait dans la session Claude Code / Hermes en
     cours.
3. Composer un brouillon d'entrées : chaque entrée a une `date`, un `type`
   parmi `development` / `satisfaction` / `insatisfaction` / `interest`, une
   `description`, des `tags` optionnels.
4. Appeler `list_entries` sur la période couverte par le brouillon et
   écarter/fusionner ce qui semble déjà loggé.
5. Afficher le brouillon complet à l'utilisateur et attendre validation ou
   correction — pas d'écriture silencieuse. C'est une donnée destinée à
   l'entretien annuel : une entrée mal catégorisée ou mal résumée coûte cher
   à corriger après coup.
6. Sur confirmation, appeler `create_entries` avec le brouillon validé.
7. Rapporter le résultat (créées / rejetées avec raison).

## Gestion des erreurs

- **API injoignable** (Apache down malgré la configuration permanente) : le
  tool renvoie une erreur explicite ; la commande informe l'utilisateur au
  lieu d'échouer silencieusement ou de perdre le brouillon.
- **Données invalides** (type hors liste, date mal formée, description >
  5000 caractères, tags > 500 caractères) : déjà rejetées par `Entry.php`
  avec code 400 et message — le serveur MCP relaie le message tel quel dans
  le résultat de `create_entries`, sans le réinterpréter.
- **Dédoublonnage** : approximatif et côté prompt uniquement (comparaison
  du brouillon avec `list_entries`). Pas de garantie stricte — acceptable
  vu l'usage personnel et la relecture humaine à l'étape 5.

## Sécurité

Rien ne change côté surface d'attaque : le serveur MCP communique en stdio
(lancé/arrêté par le process Claude Code ou Hermes, pas de nouveau port
réseau) et appelle une API déjà loopback-only. Aucune authentification
n'est ajoutée, cohérent avec le README existant ("scope local / single-user
by design").

## Tests

Composant fin (~100 lignes) qui relaie vers une API déjà couverte par
PHPUnit (`EntryTest.php`). Pas de suite de tests automatisés dédiée pour le
serveur MCP — vérification manuelle des 3 tools après implémentation (appel
direct depuis Claude Code ou MCP inspector) avant de considérer la tâche
terminée.

## Critères de succès

- Depuis n'importe quel projet, `/ingest-rewind` produit un brouillon
  cohérent avec l'activité réelle depuis la dernière entrée.
- Aucune entrée n'est écrite sans validation explicite.
- Une panne du backend DevRewind ne fait pas planter la commande
  silencieusement — l'erreur est visible.
