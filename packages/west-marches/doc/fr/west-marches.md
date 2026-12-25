<!-- phil-dev source-sha256=cfe4496e1c70a08dfc93dbc3ab0ea7de2119adfced8079a13185ab295e02ceda -->
# Campagnes ouvertes

## Le groupe de meneurs

Une campagne ouverte n'a pas de meneur unique propriétaire du monde : il appartient au groupe. `addGameMaster()` ajoute
un membre au groupe, ou ramène un meneur qui s'était retiré ; `retireGameMaster()` en laisse un se retirer. Le groupe
garde au moins un meneur actif, et un meneur passe chaque sortie qu'il tient avant de se retirer. Un meneur retiré
reste inscrit, puisque les comptes rendus le nomment.

`load()` dit, pour chaque meneur dans l'ordre où il est arrivé, combien de sorties prévues il tient et combien il en a
menées. Avec `maxScheduledPerGameMaster`, le service refuse une sortie à un meneur qui en tient déjà autant, pour que la
charge se répartisse sur le groupe.

`rewards()` dit, dans le même ordre, ce que chaque meneur a donné dans ses comptes rendus : l'or gagné et les niveaux
gagnés. L'or dépensé ou perdu par les personnages n'y compte pas. Comparez `goldPerCharacter()` et
`levelsPerCharacter()`, puisque les totaux grandissent avec les sorties menées. Ces chiffres viennent de résultats que
les joueurs lisent dans les comptes rendus : l'application décide de les montrer à tous ou aux meneurs seulement.

## Le tableau

Un joueur propose une `Outing` : son titre, son but, le moins et le plus de joueurs de son groupe, de 1 à 12. Elle
arrive au tableau proposée, sans meneur ni groupe.

| Action | Permise quand | Devient |
|---|---|---|
| `take()` | La sortie est proposée, le membre est un meneur actif qui ne joue pas dans son groupe, n'y attend pas de place et tient moins de sorties que la limite, s'il y en a une, et la date est au moment de la proposition ou après. | Prévue, avec son meneur et sa date. |
| `handOver()` | La sortie est prévue, et il en va de même pour le nouveau meneur. | Prévue, avec le nouveau meneur, à la même date ou à une nouvelle. |
| `reschedule()` | La sortie est prévue, et la date est au moment de la proposition ou après. | Prévue à la nouvelle date. |
| `cancel()` | La sortie est ouverte ; par qui l'a proposée tant qu'aucun meneur ne l'a prise, sinon par un meneur actif. | Annulée. |
| `report()` | La sortie est prévue, et le compte rendu est de son meneur. | Jouée. |

`board()` donne les sorties ouvertes : les prévues par date, puis les proposées, de la plus ancienne à la plus récente.
`Outing::isReady()` dit si le groupe a son minimum de joueurs, `Outing::isFull()` s'il a son maximum.

Une sortie peut conseiller des niveaux : `minLevel`, `maxLevel`, les deux ou aucun, de 1 à 30. C'est un conseil : un
personnage d'un autre niveau s'inscrit quand même. `Outing::suits()` dit si un niveau est dans la plage, pour que le
tableau avertisse le joueur.

```php
$marches->propose(new Outing('crypt', 'marches-1', 'member-ben', 'Open the crypt', $now, maxPlayers: 4, minLevel: 3, maxLevel: 6));

$advised = $marches->outing('crypt')->suits($marches->character('brienne')->level);
```

## Des tables changeantes

`signUp()` ajoute un personnage au groupe d'une sortie ouverte ; `withdraw()` l'en retire. Un personnage s'inscrit s'il
est actif et sur aucune autre sortie ouverte, si son joueur n'a pas d'autre personnage dans le groupe et ne mène pas la
sortie. Chaque `Signup` garde le joueur du personnage à ce moment-là. Avant le compte rendu, retirez les personnages
dont le joueur n'est pas venu : le compte rendu donne un résultat à chaque personnage du groupe. Une sortie au groupe
vide n'a pas de compte rendu : annulez-la.

## La liste d'attente

Une fois le groupe complet, `joinWaitingList()` met un personnage sur la liste d'attente de la sortie, 50 au plus, un
par joueur ; `leaveWaitingList()` l'en retire. Attendre ne retient personne : le personnage peut attendre une place dans
plusieurs sorties, et s'inscrire à une autre entre-temps.

Quand une place se libère, personne ne l'obtient à la vitesse : `signUp()` est refusé tant que d'autres attendent. Le
meneur lit `waitingList()` et donne la place avec `admit()` à qui il choisit. Tant que la sortie est seulement proposée,
n'importe quel meneur actif peut le faire.

```php
// The party of "barrow" is full, "brienne" in it, and "member-ana" runs it.
$marches->joinWaitingList('barrow', 'odo', $now);
$marches->withdraw('barrow', 'brienne');

foreach ($marches->waitingList('barrow') as $waiting) {
    // $waiting->character, $waiting->since, $waiting->lastPlayedAt, $waiting->available
}

$marches->admit('barrow', 'odo', 'member-ana', $now);
```

`lastPlayedAt` est la dernière sortie où le joueur a joué, avec n'importe quel personnage, pour qu'un nouveau personnage
ne le fasse pas passer pour quelqu'un qui n'a jamais joué ; il est nul s'il n'en a joué aucune. La liste garde l'ordre
d'arrivée. `available` est faux pour un personnage parti sur une autre sortie ouverte, ou mort depuis : `admit()` le
refuse. Un tel personnage compte encore comme en attente : retirez-le pour que `signUp()` rouvre quand personne n'attend
plus.

La liste est vidée quand la sortie est jouée ou annulée. Pour prévenir ceux qui attendaient, lisez `Outing::$waiting`
avant.

## Le compte rendu

Rien ne compte avant que le meneur qui a mené la sortie écrive son `OutingReport` : un résumé, un `CharacterOutcome`
par personnage du groupe — or gagné ou dépensé, niveaux gagnés, mort —, les régions trouvées, et des notes pour les
meneurs seulement. Le service vérifie que les résultats correspondent exactement au groupe, que les régions existent
dans la campagne, et que l'or d'aucun personnage ne tombe sous 0 ni son niveau ne dépasse 30 ; puis le magasin garde
d'un seul coup le compte rendu, la sortie jouée et les personnages qui en reviennent.

`reportOf()` et `reports()` donnent les comptes rendus, dans l'ordre où les sorties ont été jouées ; les joueurs les
lisent sans leurs notes. `outingsOf()` donne les sorties qu'un personnage a jouées, chacune avec le joueur qui le jouait
alors.

## Le registre

Le registre garde chaque personnage tel qu'il est après sa dernière sortie. `addCharacter()` ajoute un personnage neuf
et actif ; `retireCharacter()` le retire pour de bon ; `transferCharacter()`, par un meneur, le passe à un autre joueur
quand le sien quitte la campagne. Un personnage inscrit à une sortie ouverte s'en retire d'abord, et un personnage sur
une liste d'attente la quitte. Ni le retrait ni le passage ne changent les groupes des sorties passées.

## La carte commune

Les meneurs préparent chaque `Region` avec une description et un secret. `map()` donne aux meneurs chaque région avec
son secret et la sortie qui l'a trouvée la première, s'il y en a une ; aux joueurs, seulement les régions trouvées, sans
leur secret.

## Corriger un texte

N'importe quel meneur actif du groupe corrige une coquille, ou retire le nom d'une personne réelle, quel que soit l'état
de l'enregistrement. Un texte laissé nul reste tel quel ; un texte vide efface un but, une description, un secret ou des
notes.

| Action | Corrige | Ne change jamais |
|---|---|---|
| `correctCharacter()` | Le nom. | Le joueur, le niveau, l'or, l'état. |
| `correctRegion()` | Le nom, la description, le secret. | La sortie qui l'a trouvée. |
| `correctOuting()` | Le titre, le but. | Sa date, son meneur, son groupe, sa liste d'attente, ses niveaux conseillés. |
| `correctReport()` | Le résumé, les notes. | L'or, les niveaux, les morts et les régions trouvées, déjà comptés. |

Passez la révision que le meneur a lue, gardée dans le formulaire : si quelqu'un d'autre a enregistré entre-temps, la
correction est refusée par une `MarchesConflict`, et n'efface rien. Une inscription fait aussi avancer la révision d'une
sortie.

```php
$read = $marches->region('old-hills');
$marches->correctRegion('old-hills', 'member-ana', $read->revision, description: 'Barrows, heather and standing stones.');
```

## Écrire par-dessus une lecture périmée

Chaque `Character`, `Outing`, `Region` et `OutingReport` porte sa révision. `Contract\WestMarchesStoreInterface` n'en
enregistre un que par-dessus la révision lue, pour que deux auteurs ne prennent jamais tous deux la dernière place d'un
groupe ; le second reçoit une `MarchesConflict` et relit. Une inscription fait aussi avancer la révision du personnage :
deux sorties ne le prennent jamais toutes deux, et il n'en rejoint pas une pendant qu'il est retiré ou passé à un autre
joueur.

Le groupe de meneurs et les bornes d'une campagne n'ont pas de révision : ils sont lus, puis écrits. Deux meneurs qui se
retirent au même instant peuvent laisser le groupe vide, un meneur qui se retire en prenant une sortie la garde, et deux
sorties prises en même temps peuvent dépasser la limite d'une. `addGameMaster()` et `handOver()` réparent les deux
premiers cas ; une application qui n'en veut aucun exécute ces actions une à la fois par campagne.

## Qui peut demander

Le service vérifie le meneur nommé dans `take()`, `handOver()`, `transferCharacter()`, `cancel()`, `admit()`,
`report()`, `correctCharacter()`, `correctRegion()`, `correctOuting()` et `correctReport()`. Il ne sait pas qui est
connecté : l'application passe ce membre-là, jamais un membre lu dans la requête, et décide qui peut appeler
`addGameMaster()`, `retireGameMaster()`, `addRegion()`, `handOver()`, `reschedule()`, `signUp()`, `withdraw()`,
`joinWaitingList()`, `leaveWaitingList()` et `retireCharacter()`. `waitingList()` dit quand chaque joueur a joué pour la
dernière fois : gardez-la pour les meneurs. `addCharacter()` garde le niveau et l'or qu'on lui donne, et `propose()` le
membre qui pourra annuler la sortie : l'application décide des deux, jamais la requête seule. `region()` donne le secret
d'une région : gardez-la pour les meneurs, et montrez `map()` aux joueurs.

## Les données d'un membre

Pour un export, filtrez par membre ce que donnent `gameMasters()`, `roster()` et `reports()`, et les `outings()` du
magasin : qui a proposé chaque sortie, qui la mène, les joueurs de son groupe et ceux qui attendent une place. `board()`
et `outingsOf()` ne suffisent pas : aucun des deux ne donne une sortie annulée, et le registre ne nomme plus le membre
sur un personnage passé à un autre joueur.

La bibliothèque n'efface rien : les groupes et les comptes rendus sont l'histoire commune, et nomment les membres par
leur identifiant. Donnez-lui un identifiant qui ne dit rien de la personne, jamais un nom, pour que fermer un compte
hors de la bibliothèque ne laisse aucun nom ici. Les noms des personnages, les titres, les buts et les comptes rendus
sont du texte libre : l'application demande à ses membres de n'y nommer aucune personne réelle, et un meneur retire
un tel nom par les [corrections](#corriger-un-texte).
