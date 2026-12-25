<!-- phil-dev source-sha256=42c352d8a28e13bf34b1dfcfab623d0243e145abc7b4f70619d59da8d8ddf94c -->
# Relations

## Personnages

Un `Party` est un bout d'un lien : un personnage d'un joueur (`Party::character()`) ou du meneur (`Party::npc()`), dans
une campagne, avec un nom. Ses secrets sont les identifiants de secrets de tilttek/player-knowledge qu'un lecteur doit
tous connaître pour voir le personnage : l'espion que personne n'a encore démasqué est un personnage avec le secret
`spy-unmasked`.

`Relationships::addParty()` garde un nouveau personnage, jusqu'à 2 000 par campagne ; `updateParty()` le renomme ou
change ses secrets, dans sa campagne, et le remplace en entier. Un personnage est gardé à une `version`, 1 au début et
une de plus à chaque enregistrement. `updateParty()` refuse un personnage lu à une autre version que celle qui est
gardée, avec un `RelationshipConflict`, pour qu'un renommage n'efface jamais un secret ajouté entre-temps par un autre
meneur. Une page qui modifie un personnage renvoie sa version :

```php
$ash = $relationships->party('ash'); // the page shows the name, and keeps $ash->version in a hidden field

// when the form comes back, with the version the page was read at
$relationships->updateParty($relationships->party('ash')->with(name: 'Ash the smith', version: $versionOfThePage));
```

Ne donnez pas l'identifiant d'un personnage retiré à un nouveau : une page encore ouverte sur le premier s'enregistrerait
par-dessus le second, dont la version repart à 1.

`removeParty()` efface un personnage avec chacun de ses liens, et rend ces liens, pour que l'application range ce qui
pointait vers eux et qu'aucun lien ne reste avec un bout manquant.

## Liens

`Relationships::link()` commence un lien entre deux personnages d'une campagne, avec son premier `Change`. Sa
`Direction` dit comment il est ressenti :

- `Direction::OneWay` : ce que le premier bout ressent envers le second. Le second peut ressentir autre chose, dans un
  lien orienté à lui : Wren fait confiance à Ash, Ash se méfie de Wren.
- `Direction::Mutual` : ressenti de même par les deux bouts : frère et sœur, alliés jurés, une dette partagée.

Deux personnages ont soit un lien réciproque, soit un lien orienté dans chaque sens ; tout autre lien entre eux est
refusé. Un lien peut nommer ses propres secrets, en plus de ceux de ses bouts : Bo hait le duc, ce que personne ne sait
encore.

`Relationships::replaceSecrets($id, $secrets, $read)` donne d'autres secrets à un lien, et garde son historique : elle
cache un lien que tout le monde connaissait, en montre un de nouveau avec une liste vide, ou oublie un secret effacé de
tilttek/player-knowledge. `$read` contient les secrets que le lien avait sur la page qui les modifie, dans n'importe quel
ordre : si un autre meneur les a changés depuis, un `RelationshipConflict` est lancé et rien n'est gardé. Une attitude
notée entre-temps n'est pas un conflit, et reste.

## Attitudes et historique

Une `Attitude` est une étiquette que la campagne choisit — un slug comme `friend`, `rival` ou `owes-a-debt`, traduit
par l'application — et un degré de -3, hostile, à +3, dévoué. `isFriendly()` et `isHostile()` lisent le signe.

Chaque `Change` garde l'attitude prise, quand, le membre qui l'a notée, la séance où elle est arrivée quand elle est
arrivée en jeu, et une note. `Relationships::change()` en ajoute un à l'historique d'un lien, au moment du dernier ou
après ; `Relationship::history` les garde tous, du plus ancien au plus récent, jusqu'à 500. `attitude()` est l'actuelle,
`attitudeAt()` celle d'un moment, `since()` le début du lien et `changedAt()` son dernier changement.

Un lien n'a pas d'horloge : un changement daté par erreur dans le futur fait refuser tout changement daté avant lui.
Refusez une telle date dans l'application. Quand quelqu'un d'autre a changé ou fini le lien depuis sa lecture,
`change()` lance un `RelationshipConflict` et ne garde rien : rappelez-la, sur le lien tel qu'il est maintenant.

L'historique garde l'identifiant du membre qui a noté chaque changement, et sa note, jusqu'à ce que le lien soit effacé.
Donnez à `Change` un identifiant qui ne dit rien par lui-même, pour que l'application puisse effacer la personne
derrière, et gardez les détails personnels hors des notes.

`Relationships::attitude($from, $to)` dit ce qu'un personnage ressent envers un autre — d'après un lien orienté de l'un
vers l'autre, ou un lien réciproque entre eux — maintenant ou à un moment : ce qu'un PNJ lit avant d'accueillir
quelqu'un. Elle lit comme le meneur : elle sert au jeu, pas à une page.

`Relationships::unlink()` met fin à un lien, efface son historique et rend le lien tel qu'il a été effacé ; pour garder
le souvenir d'une amitié brisée, changez plutôt son attitude.

## Visibilité

Un lien est visible au niveau le plus restreint de ses deux bouts. `Visibility` prend le `KnowledgeSnapshot` d'un
lecteur, de tilttek/player-knowledge, et :

- `sees($party)` : le personnage est de la campagne de l'instantané, et le lecteur connaît chacun de ses secrets ;
- `seesRelationship($relationship, $from, $to)` : le lecteur connaît chaque secret des deux bouts et du lien lui-même ;
- `Visibility::secretsOf()` : ces secrets, chacun une fois.

L'instantané du meneur connaît chaque secret, et voit tout. L'instantané d'un joueur à la table peut en savoir plus que
celui de son personnage : l'application choisit la perspective de la page.

Seuls `explore()`, `exploreCampaign()` et `Visibility` vérifient le lecteur. Toute autre méthode de `Relationships` sert
au meneur et au jeu : `party()`, `relationship()`, `relationshipsOf()` et `attitude()` lisent ce qui est caché, et le
message d'un `addParty()` ou d'un `link()` refusé nomme un personnage ou un lien qui l'est. Vérifiez dans l'application
qui les appelle.

## L'explorateur en graphe

`Relationships::explore($root, $snapshot, $depth, $at, $maxParties)` donne le `Graph` autour d'un personnage, tel que
le lecteur de l'instantané peut le voir :

- la racine, puis les personnages atteints à un lien, puis à deux, jusqu'à `$depth`, de 1 à 3 ;
- un personnage n'est atteint que si le lecteur le voit, et par un lien que le lecteur voit, si bien qu'un personnage
  caché ne se montre jamais, pas même comme un trou qu'un chemin contourne ;
- les liens entre deux personnages déjà atteints sont dessinés, ceux de la dernière distance compris ;
- à un moment donné, les liens se montrent avec l'attitude qu'ils avaient alors, et ceux commencés plus tard sont
  laissés de côté ;
- au plus `$maxParties` personnages, 100 par défaut et 200 au plus ; `truncated` dit si certains ont été laissés de
  côté.

Une racine qui n'existe pas, ou que le lecteur ne peut pas voir, lance le même `PartyNotFound`, qui ne dit rien d'un
personnage caché.

### Toute la campagne

`Relationships::exploreCampaign($snapshot, $at, $maxParties)` donne le `Graph` de chaque lien de la campagne de
l'instantané, sans personnage de départ :

- les mêmes personnages et liens sont cachés que dans `explore()` : un lien ne se montre que si le lecteur voit ses deux
  bouts et connaît ses propres secrets ;
- un personnage qu'aucun lien visible ne touche est laissé de côté, qu'il n'ait aucun lien ou seulement des liens
  cachés : le graphe ne dit pas lequel ;
- à un moment donné, les liens se montrent avec l'attitude qu'ils avaient alors, et ceux commencés plus tard sont
  laissés de côté ;
- au plus `$maxParties` personnages, 200 par défaut et 2 000, une campagne entière, au plus. Au-delà de la limite, les
  personnages qui ont le plus de liens vus du lecteur sont gardés, avec les liens entre eux, et `truncated` est vrai. Un
  personnage gardé peut alors n'avoir plus aucun lien dans le graphe.

Les personnages viennent dans l'ordre où ils ont été gardés. `root` vaut null, `distance()` donne null pour chaque
personnage, et les nœuds d'`elements()` n'ont pas de `distance`. Quelle que soit la limite, chaque lien de la campagne
est lu, avec son historique.

### Lire et dessiner un graphe

`Graph::parties`, `edges`, `has()` et `distance()` lisent le graphe ; `elements()`, et `json_encode()`, donnent les
éléments d'un graphe Cytoscape.js. Chaque `Edge` porte son `Relationship` en entier : les notes, les secrets et les
changements faits après le moment montré. Les éléments les laissent de côté ; une page pour les joueurs n'en montre pas
plus qu'eux.

```json
{
    "nodes": [{"data": {"id": "party:wren", "label": "Wren", "kind": "character", "distance": 0}}],
    "edges": [{"data": {"id": "relationship:wren-ash", "source": "party:wren", "target": "party:ash", "label": "rival", "standing": -2, "mutual": false}}]
}
```

Les identifiants sont préfixés, parce que Cytoscape.js garde les nœuds et les arêtes dans un seul espace de noms. Un
contrôleur Stimulus de l'application les dessine. Écrivez le degré à côté de la couleur d'une arête, et donnez la liste
des liens près du dessin : une couleur seule, ou un dessin seul, laisse des lecteurs de côté.
