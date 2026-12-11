<!-- phil-dev source-sha256=50f76694862dfe08ff8b6f1c8cd6bf6ab993ca3f9853b1af97111aee6a2e815e -->
# Gabarits

## Fonctions Twig

| Fonction | Renvoie |
|---|---|
| `tilttek_quests_board('member:44')` | L'état de chaque quête, sauf les duels, pour le membre : une liste de `QuestStatus` |
| `tilttek_quests_status('member:44', 'winter-reading')` | Le `QuestStatus` d'une quête |
| `tilttek_quests_duel('duel:812')` | Un duel et l'avancement de chaque camp : un `DuelStanding` |
| `tilttek_quests_drawn('member:44', 'tonight')` | Les quêtes du jour du membre tirées d'un groupe : un `DrawnQuests` ; null sans tirage |
| `tilttek_quests_domain()` | Le domaine de traduction des gabarits |

## La liste

```twig
{{ include('@TilttekQuests/list.html.twig', {statuses: tilttek_quests_board('member:44')}) }}
```

Chaque quête ouverte ou accomplie, avec son nom, son genre, son état, les étapes faites et la date de fermeture. Les
quêtes fermées sans avoir été accomplies et les quêtes verrouillées sont omises.

## Le détail

```twig
{{ include('@TilttekQuests/detail.html.twig', {status: tilttek_quests_status('member:44', 'winter-reading')}) }}
```

Le nom et la description de la quête, son état, son équipe, chaque étape avec une barre de progression (dans une liste
numérotée quand les étapes sont ordonnées), ses récompenses, jusqu'à quand son occurrence est ouverte (l'heure où une
quête quotidienne revient, dans son fuseau) et le moment où elle a été accomplie.

## Traductions

Les gabarits sont fournis avec leurs textes en anglais et en français, sous le domaine `tilttek_quests`. L'application
écrit les noms de ses quêtes dans le même domaine : `quests.<code>.name`, `quests.<code>.description`,
`quests.<code>.steps.<step>`, et les récompenses sous `rewards.<kind>` avec `%code%` et `%amount%`. Les gabarits ne
fournissent aucun CSS : leurs classes suivent `tilttek-quests-list__…` et `tilttek-quests-detail__…`.
