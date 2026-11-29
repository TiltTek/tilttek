<!-- phil-dev source-sha256=2d0f08c4bdf9e1648d56f4774635d7f939ac46500f357cee0544ba09a85f45ed -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Garder les secrets et leurs révélations | Implémentez `Contract\KnowledgeStoreInterface`, et passez-le à `Knowledge`. |
| Agir sur ce qui s'est passé | Implémentez `Contract\KnowledgeObserverInterface`, et passez-le à `Knowledge`. |
| Cacher les entrées d'une page à ceux qui ne savent pas | Lisez un `KnowledgeSnapshot` une fois, et appelez `filter()` ou `knowsAll()` pour chaque entrée. |
| Dire qui peut révéler, partager ou lire | Vérifiez-le dans l'application avant d'appeler `Knowledge`. |

## Le magasin

`Contract\KnowledgeStoreInterface` garde les secrets, chacun à une version, et leurs révélations :

- `secret()` en donne un par son identifiant, ou null ; `secrets()` donne ceux d'une campagne, dans l'ordre où ils ont
  d'abord été gardés ; `countSecrets()` dit combien une campagne en compte ;
- `save()` garde un secret à la version suivante et le retourne. Un secret à la version 0 est nouveau, et le magasin n'a
  aucun secret de son identifiant ; tout autre n'est gardé que si le magasin le détient à cette version, et
  `KnowledgeConflict` est levée autrement, sans rien garder ;
- `delete()` efface un secret avec toutes ses révélations, quand le magasin le détient à sa version, et lève
  `KnowledgeConflict` autrement, sans rien effacer ;
- `revelationsOf()` donne les révélations d'un secret, et `revelationsIn()` celles d'une campagne, faites aux
  connaisseurs donnés ou à n'importe qui, chacune dans l'ordre où elles ont été gardées ;
- `add()` garde des révélations, toutes ou aucune : celle d'un secret que le magasin ne détient pas, ou faite à un
  connaisseur qui en détient déjà une du même secret, lève `KnowledgeConflict`, sans rien garder ;
- `remove()` efface une révélation, et dit s'il y en avait une ; `forget()` efface toutes les révélations faites à un
  connaisseur, dans toutes les campagnes, et dit combien il y en avait.

Deux maîtres de jeu révèlent en même temps le même secret au même personnage : le premier `add()` le garde, et le
second est refusé avec `KnowledgeConflict`. Un magasin de base de données tient pour cela une clé unique sur le secret
et la clé du connaisseur.

`Store\InMemoryKnowledgeStore` les garde en mémoire, aussi longtemps que l'objet dure : il sert aux tests. Une
application les garde dans sa base de données. Un secret contient des chaînes, une version entière et son origine, deux
chaînes ; une révélation contient des chaînes, un connaisseur — sa clé — et un moment. `revelationsIn()` est lue à
chaque page : un magasin de base de données indexe les révélations par campagne et par connaisseur.

## L'observateur et ses événements

`Contract\KnowledgeObserverInterface::notify()` est informé de chaque fait une fois qu'il est gardé, par identifiants
seulement :

| Événement | Quand | Porte |
|---|---|---|
| `Event\SecretRecorded` | Un secret a été enregistré. | le secret, la campagne |
| `Event\SecretChanged` | Son titre ou son origine a changé. | le secret, la campagne |
| `Event\SecretRemoved` | Un secret a été effacé, avec ses révélations. | le secret, la campagne |
| `Event\SecretRevealed` | Un secret a été révélé à des connaisseurs qui ne le savaient pas. | le secret, la campagne, les clés des connaisseurs, le `Means` |
| `Event\RevelationRetracted` | Une révélation a été retirée. | le secret, la campagne, la clé du connaisseur |
| `Event\KnowerForgotten` | Toutes les révélations faites à un connaisseur ont été effacées. | la clé du connaisseur, combien |

Chaque événement implémente `Event\KnowledgeEventInterface`. Un changement qui ne change rien ne garde rien et ne dit
rien. Aucun événement ne porte un titre ni un texte : une application envoie un message avec les seuls identifiants —
pour pousser la révélation à l'écran du joueur, pour l'ajouter au brouillon de résumé d'une séance —, et le *handler*
lit le reste dans le magasin.

## Qui peut faire quoi

`Knowledge` ne sait pas qui l'appelle. L'application vérifie avant chaque appel que le membre en a le droit : le maître
de jeu de la campagne enregistre, retitre, supprime, révèle, retire, et lit `whoKnows()` et la perspective du maître de
jeu ; le joueur d'un personnage partage ce qu'il sait et lit sa perspective ; personne ne lit la perspective d'un autre
personnage, par défaut.
