<!-- phil-dev source-sha256=56172d51d91b79abc99248c66a18605f1dd95b35256047b57405c4216ef8c30f -->
# Tables et campagnes

Ce qu'un site ajoute à l'annonce et à la recherche : les outils de sécurité qu'il demande, les premiers pas d'une
personne nouvelle, les gabarits d'un meneur et les campagnes auxquelles les joueurs posent leur candidature.

## Outils de sécurité

`LookingForGroup` prend une `SafetyToolPolicy`, la réponse du site à la question de savoir si une table nomme un outil
de sécurité de `tilttek/table-safety`, comme StartPlaying en montre un sur chaque table ; l'option
`safety_tool_policy` la choisit :

| Politique | Une table sans outil |
|---|---|
| `Optional` | Est annoncée ; rien n'est dit. |
| `Recommended` | Est annoncée ; `suggestsSafetyTool()` est vrai, pour que le formulaire en suggère un. Par défaut. |
| `Required` | Est refusée par `post()`, `postFromTemplate()` et `edit()` avec `SafetyToolRequired`, avant que rien ne soit enregistré. |

Une annonce de joueurs ne mène aucune table : la politique ne s'y applique jamais.

## Premiers pas et demande inversée

Une personne nouvelle répond au questionnaire d'initiation, réuni dans `OnboardingAnswers` : les langues dans
lesquelles elle joue, combien viennent, où, et, quand elle le sait, les systèmes, les heures, les outils de sécurité et
le format qu'elle veut.

```php
use Phil\MatchmakingBundle\Domain\PlacePreference;
use Tilttek\LookingForGroupBundle\Domain\OnboardingAnswers;
use Tilttek\LookingForGroup\Seats;

$answers = new OnboardingAnswers(['fr'], Seats::of(2), PlacePreference::nearOrOnline('Montréal'), systems: ['srd-5.2']);
$tables = $lookingForGroup->onboard($newcomer, $answers);

if ($tables->isEmpty() && $newcomerAgrees) {
    $lookingForGroup->requestTable(ListingId::of('P-7'), $newcomer, Title::of('Two newcomers, Thursday evenings'), $answers, Location::online());
}
```

`onboard()` cherche les tables pour débutants qui conviennent aux réponses. Quand aucune ne convient, `requestTable()`
annonce et soumet les mêmes réponses comme une annonce de joueurs débutants — la demande inversée — que les meneurs
trouvent et à laquelle ils répondent. Elle nomme au moins un système : les meneurs répondent à une demande de partie,
et des réponses sans système sont refusées avec `InvalidPost`. Le bundle n'annonce jamais la demande de
lui-même : l'application la propose, et appelle `requestTable()` une fois que la personne accepte.

## Gabarits de table

Un `TableTemplate` est une table qu'un meneur annonce encore et encore : une clé, un titre et les détails d'une table.
`postFromTemplate()` l'annonce, aux heures du gabarit ou à celles données ; chaque annonce porte la clé sous le
critère `lfg.template`.

```php
use Tilttek\LookingForGroup\TableTemplate;

$template = TableTemplate::introductory('first-steps', Title::of('First steps in the SRD'), 'srd-5.2', ['fr'], Seats::of(5));
$lookingForGroup->postFromTemplate(ListingId::of('T-12'), $gameMaster, $template, Location::online(), $saturday);
```

`TableTemplate::introductory()` est une partie unique prête pour les personnes nouvelles : débutants bienvenus, lignes
et voiles pour poser les limites avant de jouer, et la carte X pour arrêter une scène pendant le jeu.
`otherTablesOf()` liste les autres tables annoncées à partir du gabarit d'une annonce auxquelles qui cherche peut
répondre, de la plus récente à la plus ancienne, jamais l'annonce elle-même.

Une clé vaut pour tout le site : deux meneurs qui emploient la même voient leurs tables listées ensemble. L'application y
met un préfixe propre au meneur, comme `gm42-first-steps`, pour les séparer.

## Annuaire de campagnes et candidatures

`TableDetails` dit si une table est une partie unique ou une campagne avec `GameFormat`. `campaigns()` liste les
campagnes auxquelles qui cherche peut poser sa candidature, par lieu, système et langue, de la plus récente à la plus
ancienne.

Une campagne reçoit des candidatures à moins que son auteur passe un autre `AcceptanceMode` à `post()` ; toute autre
annonce prend le mode du site. `edit()` garde le mode qu'avait l'annonce : une partie unique qui devient une campagne
continue d'accepter les réponses aussitôt, à moins de passer `AcceptanceMode::Application` à `edit()`.

`apply()` envoie la réponse avec un `ApplicationMessage` de 1 à 1 000 caractères, gardé
dans les `Contract\ApplicationMessages` du magasin sous l'identifiant de la réponse, et relu avec
`applicationMessage()`, qui ne vérifie aucun droit : l'application ne le montre qu'à la personne candidate et à l'auteur
de l'annonce. Accepter, refuser avec un motif et le délai d'une candidature sont des étapes de
`Matchmaking` ; ses événements, `PartnersIntroduced` et `ResponseDeclined`, sont la façon dont l'application avise la
personne candidate de la réponse.

`withdraw()` retire une réponse et supprime son message ; combien de temps restent les autres messages est dans
[Vie privée et conservation](privacy.md).

## Quand une écriture échoue

Avec le magasin « doctrine » sur la connexion de `phil/matchmaking-bundle`, `post()`, `edit()`, `requestTable()`,
`apply()` et `withdraw()` écrivent tout ou rien. Avec d'autres magasins, chacun est écrit seul :

- `post()` peut laisser un brouillon sans détails, qu'aucune recherche ne montre, et `edit()` une annonce dont les
  critères devancent les détails : refaire l'appel la complète ;
- `apply()` écrit le message d'abord et le supprime quand la réponse est refusée, pour qu'aucune candidature n'attende
  sans son message. Après toute autre panne, comme celle d'un écouteur, la réponse a pu partir : le message reste jusqu'à
  la purge.

Chaque candidature prend un nouvel identifiant de réponse : celui qu'une autre candidature a déjà est refusé avec
`InvalidPost`, même quand deux arrivent au même instant, et la première garde son message. Une fois ce message parti,
`phil/listings` refuse l'identifiant avec `ResponseRefused`.

Un événement de `Matchmaking` part avant que la transaction soit validée, celle d'`apply()` et de
`withdraw()` comme celle que l'application ouvre elle-même : un écouteur qui envoie un courriel ou écrit hors de la base
passe par une file de la même transaction, pour que rien ne soit annoncé quand elle est annulée.
