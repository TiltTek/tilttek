<!-- phil-dev source-sha256=f6eeb47d5a2c9c711c9e5c7acb2519027c1cf365bb6666b9103d2e36816c603f -->
# Ce que le groupe partage

## La bourse

La bourse contient des pièces entières par devise : des nombres de la plus petite pièce du jeu sous une clé que choisit
l'application — `gp`, `sp`, `credits` —, jamais de l'argent réel. Une clé de devise suit la règle des clés et commence
par une lettre.

```php
$parties->deposit($party, 'gp', 250, $by);   // the purse after the deposit
$parties->withdraw($party, 'gp', 40, $by);   // never more than it holds
$parties->purse($party)->amount('gp');       // 210
```

Un montant va de 1 à 1 000 000 000 000 pièces, et une devise en contient au plus autant ; une bourse contient au plus
20 devises. Un retrait au-delà du solde est refusé avec `Refusal::NotEnoughFunds`. Une devise qui atteint zéro est
retirée ; `amounts()` lit les autres dans l'ordre où elles ont d'abord été déposées.

`Purse` est une valeur : `deposit()` et `withdraw()` donnent une nouvelle bourse, de sorte qu'une application peut
calculer avec elle avant d'écrire quoi que ce soit.

## Parts

`shares()` divise une devise également, en pièces entières, sans rien retirer ; `distribute()` retire les parts de la
bourse et renvoie le même `Split` :

```php
$split = $parties->distribute($party, 'gp');   // among the active members
$split->share;                                 // the coins each receives
$split->remainder;                             // fewer coins than members, kept in the purse
$split->shares();                              // ['character:12' => 70, 'character:13' => 70, ...]

$parties->shares($party, 'gp', [$ada, $bo]);   // among chosen members, active or away, each once
```

Par défaut, les membres actifs reçoivent une part, dans l'ordre du groupe ; une liste donnée à la place nomme des
membres du groupe, actifs ou en absence, chacun compté une fois dans l'ordre donné (`Refusal::NotMember` pour tout
autre). Sans personne pour recevoir une part, `Refusal::NoOneToShare`. Une part inférieure à une pièce laisse tout le
montant dans la bourse.

La bibliothèque ne garde que la bourse du groupe : l'application crédite chaque membre de sa part là où elle garde les
pièces propres des personnages.

## Butin

Les entrées de butin vivent sous des clés que donne l'application, chacune avec un nom de 1 à 100 caractères et une
quantité de 1 à 1 000 000. Une entrée est portée par un membre ou déposée dans la réserve :

```php
$parties->addLoot($party, 'loot.rope', 'Silk rope', 2);          // in the stash
$parties->giveLoot($party, 'loot.rope', $ada);                   // Ada carries it
$parties->giveLoot($party, 'loot.rope', null);                   // back in the stash
$parties->removeLoot($party, 'loot.rope', 1);                    // one used; null when none is left
```

Une clé contient une entrée (`Refusal::LootExists`) ; un groupe contient au plus `Limits::$lootPerParty` entrées
(`Refusal::TooMuchLoot`) ; un porteur appartient au groupe (`Refusal::NotMember`) ; retirer plus que la quantité est
refusé avec `Refusal::NotEnoughLoot`. `loot()` lit les entrées, la plus ancienne ajoutée en premier, les égalités par
clé. Le butin qu'un membre portait retourne à la réserve quand il quitte le groupe ou est effacé.

## Le journal

Chaque acte qui déplace des pièces ou du butin écrit une ligne dans le journal du groupe, pour que tous voient qui a
pris quoi :

```php
foreach ($parties->ledger($party, limit: 50) as $line) {   // the last written first
    $line->change;     // Deposited, Withdrawn, Distributed, LootAdded, LootGiven or LootRemoved
    $line->subject;    // 'gp', or 'loot.rope'
    $line->name;       // 'Silk rope', the name it had then; null for coins
    $line->quantity;   // the coins, or how many
    $line->member;     // who received the share or carries the loot, null for the purse or the stash
    $line->from;       // for loot given, who carried it before, null for the stash
    $line->by;         // who acted, as the application said
    $line->at;
}

$parties->ledger($party, 50, before: $line->number);       // the next page
```

Un partage écrit une ligne par membre qui a reçu une part. Le butin qui retourne à la réserve parce que son porteur
quitte le groupe est écrit comme `LootGiven`, sans membre. Un acte qui ne déplace rien — une part inférieure à une
pièce, du butin donné au membre qui le porte déjà — n'écrit aucune ligne. Un retrait ne nomme que la personne qui agit :
donnez `$by` pour savoir qui a pris les pièces.

Une page contient de 1 à `Parties::MAX_LEDGER_PAGE` lignes, soit 200. Un groupe garde ses `Limits::$ledgerPerParty`
dernières lignes ; les plus anciennes sont retirées, et les numéros des autres ne changent pas. C'est à l'application de
décider quels membres peuvent lire le journal.

Les lignes ne sont jamais modifiées, sauf quand un membre est effacé : sa référence disparaît de chaque ligne, `erased`
devient vrai, et ce qui a bougé reste. Une ligne dont `erased` est vrai a pu nommer une personne là où elle a maintenant
null.

## Notes

Un membre écrit une note sous une clé, de 1 à 5000 caractères UTF-8, non vide, les sauts de ligne et les tabulations
étant les seuls caractères de contrôle :

```php
$parties->writeNote($party, 'lead.mill', $ada, "The miller lies.\nAsk his daughter.");
$parties->editNote($party, 'lead.mill', 'The miller is innocent.', $by);
$parties->removeNote($party, 'lead.mill', $by);
```

L'auteur appartient au groupe (`Refusal::NotMember`) ; une clé contient une note (`Refusal::NoteExists`) ; un groupe
contient au plus `Limits::$notesPerParty` notes (`Refusal::TooManyNotes`). Une modification garde l'auteur et le moment
de l'écriture, et consigne le moment de la modification. `notes()` lit les notes, la plus ancienne écrite en premier,
les égalités par clé. Une note reste quand son auteur quitte le groupe, et perd son auteur quand ce membre est effacé.
