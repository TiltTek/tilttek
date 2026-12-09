<!-- phil-dev source-sha256=33bcd867d18a489c376574ef631494938aa95d05f556783555c5aefab6a47e0a -->
# Règles d'entrée

## Les participants

Un `Participant` est celui qui tient un titre d'accès de la partie, tel que le lisent les règles d'entrée : le titre
de phil/checkin avec lequel il entre, le participant tel que le connaît tilttek/larp-rules-quiz, le `Role` sous lequel
il vient (`Player`, `NonPlayer`, `Staff`), la faction de son personnage ou aucune, sa majorité et sa décharge signée ou
non. La bibliothèque ne garde aucun nom, aucune date de naissance et aucune note médicale.

```php
use Tilttek\LarpCheckin\Participant;
use Tilttek\LarpCheckin\Role;

Participant::of('ticket-ana', 'member:ana', Role::Player, 'Wolves', adult: true, waiver: true);
```

- Les identifiants font de 1 à 128 caractères ASCII imprimables sans espace, comme phil/checkin garde ceux d'un titre.
- Une faction fait de 1 à 40 lettres, chiffres, espaces, points, apostrophes, traits d'union ou soulignés, et commence
  et finit par une lettre ou un chiffre : elle ne contient ni guillemet ni barre oblique inverse, pour s'écrire telle
  quelle dans une règle.

L'application liste les participants d'une partie dans un `Contract\Roster` : un titre par participant, un
participant par titre. `Store\InMemoryRoster` les garde en mémoire et refuse un titre ou un participant en double.

## Ce que lisent les règles

`LarpAttributes` répond, pour chaque titre, ce que lisent les règles ; `CheckinBundle\LarpCredentialAttributes`, le
`CredentialAttributes` de phil/checkin-bundle, le donne au bundle sous `attributes['larp']` :

| Clé | Valeur |
|---|---|
| `known` | si le titre est l'un de ceux de la liste des participants |
| `participant` | l'identifiant du participant, ou null |
| `role` | `player`, `npc` ou `staff`, ou null |
| `faction` | la faction, ou null |
| `adult` | si le participant est majeur |
| `waiver` | si sa décharge est signée |
| `rules_quiz` | s'il a réussi le questionnaire sur la version en vigueur des règles |

Un titre de personne dans la partie a toutes les clés, `known` à faux et les autres à faux ou null : une règle les lit
sans avertissement, et refuse. Une nouvelle version des règles redemande le questionnaire : l'autorisation de
tilttek/larp-rules-quiz le dit, et `rules_quiz` la suit.

## Les règles d'un point de contrôle

`EntryRules` dit ce qu'il faut à un participant pour passer un point de contrôle. Toute règle demande un titre de la
partie ; chaque `with…()` ajoute une exigence et donne de nouvelles règles.

```php
use Tilttek\LarpCheckin\EntryRules;
use Tilttek\LarpCheckin\Role;

$camp = EntryRules::open()
    ->withRulesQuiz()
    ->withWaiver()
    ->withAdult()
    ->withRoles(Role::Player, Role::Staff)
    ->withFactions('Wolves', 'Ravens');

$camp->expression();
// attributes['larp']['known'] === true and attributes['larp']['rules_quiz'] === true and ...
```

- `withRoles()` nomme au moins un rôle, chacun une fois.
- `withFactions()` nomme de 1 à 20 factions, chacune une fois ; un participant sans faction reste dehors.
- L'expression s'écrit en 1 000 octets au plus, la plus longue règle que le bundle évalue : des règles dont les
  factions ne tiennent pas sont refusées dès leur construction.

`EntryRulebook` garde les points de contrôle d'une partie, jusqu'à 100, chacun par ses règles ;
`CheckinBundle\RulebookAdmissionRules` est l'`AdmissionRules` du bundle. `ruleFor()` donne l'expression d'un point de
contrôle, ou null pour un point qu'il ne garde pas, qui admet alors sur la seule politique d'admission. `with()`
remplace les règles d'un point déjà gardé ; `without()` les retire.

## Pourquoi quelqu'un reste dehors

Le bundle répond `wrong_checkpoint` quand une règle refuse. `EntryDesk` dit au bénévole pourquoi :

```php
use Phil\Checkin\CheckpointId;
use Tilttek\LarpCheckin\EntryDesk;

foreach (new EntryDesk($rulebook, $attributes)->refusals('ticket-ben', CheckpointId::of('wolves-camp')) as $refusal) {
    echo $refusal->explain(), "\n";
}
// The rules quiz is not passed on the current rules.
// This checkpoint does not admit this faction.
```

Les refus viennent dans l'ordre où la règle lit ses exigences : `UnknownParticipant` seul pour un titre de personne
dans la partie, puis `RulesQuiz`, `Waiver`, `Adult`, `Role` et `Faction`. Ils viennent des mêmes champs que
l'expression et sont toujours d'accord avec elle : les tests et la cible de fuzz évaluent les deux sur toutes les
sortes de participants. `EntryRefusal::explain()` donne une phrase en anglais ; une application traduit la valeur du
cas.
