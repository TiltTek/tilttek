<!-- phil-dev source-sha256=a45a05c72b5213c492f2b3ca62c754313ef1700fad1f28a6ea00f76f0a08c08b -->
# Base de données

Le bundle ajoute quatre tables au schéma que l'ORM génère pour sa connexion, par `TableSafetySchemaListener` :

| Table | Clé | Contient |
|---|---|---|
| `tilttek_table_safety_table` | `table_ref` | les réglages de chaque table, en JSON |
| `tilttek_table_safety_participation` | `table_ref`, `participant` | les lignes et voiles, la liste et la séance zéro de chaque participant, en JSON, le moment de leur première réponse et celui de leur dernier changement, et leur place dans l'accord et dans le pacte |
| `tilttek_table_safety_signal` | `id` | les signaux : table, genre, auditoire, le moment et sa microseconde, l'auteur d'un signal nominatif, le moment où il a été vu, le point d'étape auquel répond une réponse |
| `tilttek_table_safety_feedback` | `table_ref`, `session`, `participant` | les étoiles et souhaits de chaque participant pour chaque séance, en JSON, quand il en a donné pour la première fois et quand il les a changés pour la dernière, et leur place dans la séance |

Les participations et les étoiles et souhaits sont indexés par participant, pour un export ou un effacement ; les
signaux par table et microseconde, pour les derniers d'une table, par auteur, et par point d'étape et genre, pour
compter les réponses à un point d'étape sans les lire. Un index unique ne tient chaque place qu'une fois : par table
pour l'accord et le pacte, par table et séance pour les étoiles et souhaits. L'auteur d'un signal anonyme est null. Les
moments sont écrits en UTC, à la seconde près ; la microseconde garde l'ordre de deux signaux de la même seconde.
