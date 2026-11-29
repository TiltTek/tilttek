<!-- phil-dev source-sha256=595c833dad1e5668e704180784a086afc53330505f47c33c960fe27269bfd77f -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension ne sont stables qu'à partir de sa version 1.0. D'ici là, une version
mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder les fins | Implémentez `Contract\EndingStoreInterface`, et passez-le à `CharacterEndings`. |
| Agir sur ce qui s'est passé | Implémentez `Contract\EndingObserverInterface`, et passez-le à `CharacterEndings`. |
| Garder un personnage hors du jeu | Lisez `CharacterEndings::current()` avant de changer sa fiche. |
| Dire qui peut terminer, écrire, partager ou ramener | Vérifiez-le dans l'application avant d'appeler `CharacterEndings`. |

## Le magasin

`Contract\EndingStoreInterface` garde les fins, chacune à une version, avec au plus une fin ouverte par fiche :

- `ending()` en donne une par son identifiant, ou null ;
- `endingsOf()` donne celles d'une fiche, ouvertes ou non, `openIn()` les ouvertes d'une campagne, et
  `endingsOwnedBy()` celles des fiches qu'un membre garde, chacune dans l'ordre où elles ont été gardées la première
  fois ; `countIn()` dit combien une campagne en contient, ouvertes ou non ;
- `save()` garde une fin à la version suivante et la retourne. Une fin à la version 0 est nouvelle : le magasin n'a
  aucune fin de son identifiant ni aucune fin ouverte de sa fiche. Toute autre n'est gardée que si le magasin la tient à
  cette version. `EndingConflict` est levée sinon, rien n'est gardé ;
- `delete()` efface une fin quand le magasin la tient à sa version, et lève `EndingConflict` sinon, rien n'est effacé.

Deux requêtes terminent le même personnage en même temps : le premier `save()` garde sa fin, et le second est refusé
avec `EndingConflict`. Un magasin de base de données tient pour cela une clé unique sur la fiche des fins ouvertes — un
index partiel là où le retour est nul.

`Store\InMemoryEndingStore` les garde en mémoire, tant que l'objet dure : il sert aux tests. Une application les garde
dans sa base de données : une fin tient des chaînes, deux énumérations, deux moments, une version entière, et sa fiche
figée sous forme du JSON de `FrozenSheet::toArray()`, relu par `FrozenSheet::fromArray()`. `openIn()` est lu à chaque
page du mémorial : un magasin de base de données indexe les fins par campagne et par retour.

## L'observateur et ses événements

`Contract\EndingObserverInterface::notify()` reçoit chaque fait une fois gardé, par identifiants seulement :

| Événement | Quand | Porte |
|---|---|---|
| `Event\CharacterEnded` | L'histoire d'un personnage s'est terminée. | la fin, la fiche, la campagne, le `Fate` |
| `Event\EndingChanged` | Sa cause, son épitaphe ou sa visibilité a changé. | la fin, la fiche, le `Change` |
| `Event\CharacterReturned` | Le personnage est revenu. | la fin, la fiche |
| `Event\EndingRemoved` | Une fin a été effacée. | la fin, la fiche |

Chaque événement implémente `Event\EndingEventInterface`. Un changement qui ne change rien ne garde rien et ne signale
rien. Aucun événement ne porte une cause, une épitaphe ou un nom : une application envoie un message avec les
identifiants seuls — pour prévenir la table, pour ajouter la fin au résumé d'une session —, et le *handler* lit le reste
dans le magasin.

## Qui peut faire quoi

`CharacterEndings` ne sait pas qui l'appelle. L'application vérifie avant chaque appel que le membre le peut : le
propriétaire de la fiche ou le maître de jeu de la campagne termine un personnage et définit sa cause ; le propriétaire
écrit son épitaphe et la partage ; le maître de jeu le ramène quand l'histoire le permet ; le propriétaire retire une
fin.
