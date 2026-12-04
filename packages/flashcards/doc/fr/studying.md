<!-- phil-dev source-sha256=7293d95472749206caec2c6da3aca2561148429bf6302856179fdd895e2ec722 -->
# Étude

`Study` mène l'étude d'un paquet par un apprenant sur les horaires de `phil/spaced-repetition`. Il ne garde rien entre
deux appels et s'emploie sans risque dans un worker de longue durée. Il prend un `Scheduler`, avec les paramètres de
l'apprenant ou du cours — la rétention visée, les étapes d'apprentissage, les poids entraînés —, ou celui par défaut.

## Une session

`Study::session($deck, $schedules, $now, $reviewLimit = 200, $newLimit = 20)` donne les cartes à montrer à `$now` :

1. les cartes en apprentissage et en réapprentissage qui sont échues, la plus ancienne d'abord ;
2. les cartes de révision qui sont échues, les plus susceptibles d'être oubliées d'abord, jusqu'à `$reviewLimit` ;
3. les cartes neuves, dans l'ordre du paquet, jusqu'à `$newLimit`.

`$schedules` sont les horaires de l'apprenant pour les cartes du paquet, des `Card` de `phil/spaced-repetition` sous les
identifiants des cartes. Une carte sans horaire est neuve, échue sur-le-champ. L'horaire d'une carte que le paquet ne
contient plus est laissé de côté. Une carte avec deux horaires est refusée avec `StudyRefused`, tout comme des limites
hors de 0 à `Study::MAX_LIMIT` (10 000) et plus de `Study::MAX_SCHEDULES` (100 000) horaires.

La `StudySession` contient les `StudyItem` dans l'ordre — chacun une `Flashcard` et son horaire, `isNew()` pour une
première vue —, `first()`, et deux comptes pour la page : `due`, les cartes déjà vues et échues maintenant, et
`unseen`, les cartes jamais révisées, les deux dans les limites ou non. Les jours manqués n'entraînent aucune pénalité
et il n'y a aucune série à perdre : une carte en retard se révise quand elle arrive.

## Une réponse

`Study::answer($item, $rating, $now, $durationMs)` donne un `ReviewOutcome` : le nouvel horaire de la carte et le
journal de la révision, avec le temps qu'a pris l'apprenant quand il est donné. L'application garde les deux.

`Study::waits($item, $now)` donne l'attente en secondes que donnerait chaque réponse, indexée par la valeur de la note
de Again (1) à Easy (4) : `[1 => 60, 2 => 330, 3 => 600, 4 => 604800]` pour une carte neuve avec les paramètres par
défaut.

`Study::item($deck, $id, $schedule, $now)` donne l'élément d'une carte hors session, à partir de son horaire ou neuve ;
l'horaire d'une autre carte est refusé avec `StudyRefused`.

## Des réponses saisies

`AnswerCheck::check($typed, $expected)` compare une réponse saisie au verso d'une carte, et `checkCard($card, $typed,
$locale)` au verso que voit un lecteur d'une locale. Les deux textes sont réduits à leurs mots — décomposés à leur
forme de compatibilité Unicode, leurs accents retirés, la casse repliée, chaque suite de ce qui n'est ni une lettre ni
un chiffre devenue une espace —, puis :

| Verdict | Quand | Réponse proposée |
|---|---|---|
| `Verdict::Exact` | Les mêmes mots. | Good |
| `Verdict::Close` | Les mêmes nombres, dans le même ordre, et des lettres qui diffèrent d'au plus quelques modifications. | Hard |
| `Verdict::Wrong` | Tout le reste, une réponse vide ou un texte qui n'est pas en UTF-8. | Again |

`AnswerCheck::slips()` donne les modifications permises par la longueur de la réponse attendue : aucune jusqu'à trois
caractères, de sorte que `d6` n'est jamais proche de `d8` ; une par tranche de six caractères à partir de quatre ;
cinq au plus. Les réponses de plus de `AnswerCheck::MAX_CHARS` (200) caractères ne sont comparées qu'exactement, de
sorte qu'une vérification coûte 200 × 11 étapes au plus. `Verdict::rating()` donne la réponse à proposer ; l'apprenant
la choisit toujours.

## Les horaires à garder

L'application garde, pour chaque apprenant et chaque carte :

- l'horaire, `Card`, dans les colonnes ou le JSON de `phil/spaced-repetition`, retrouvé par l'apprenant et
  l'identifiant de la carte ;
- les journaux de révision, `ReviewLog`, pour les rejouer avec des poids entraînés ;
- facultativement l'empreinte de la carte au dernier enregistrement de l'horaire, pour voir quelles cartes ont changé
  depuis.

`Study::forget($schedules, $changed, $now)` remet à neuf les horaires des cartes modifiées, leurs comptes gardés, pour
que l'application les stocke de nouveau.
