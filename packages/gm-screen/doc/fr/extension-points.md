<!-- phil-dev source-sha256=beb3119dc536305abd529e4fe29b8477d69ec18d84323803edc1689f1ba7491a -->
# Points d'extension

Le paquet est en `0.x` : ses points d'extension sont stables seulement à partir de sa version 1.0. D'ici là, une
version mineure peut les changer, et son CHANGELOG dit comment.

| Pour | Faites |
|---|---|
| Conserver les écrans | Implémentez `Contract\ScreenStore`, et passez-le à `GmScreens`. |
| Nommer les tables qu'un panneau peut montrer | Passez `Adapter\ReferenceTablesIndex`, ou implémentez `Contract\TableIndex`. |
| Nommer les états qu'un panneau peut montrer | Passez `Adapter\ConditionsIndex`, ou implémentez `Contract\ConditionIndex`. |
| Agir sur ce qui s'est passé | Implémentez `Contract\ScreenObserver`, et passez-le à `GmScreens`. |

## Le magasin

`Contract\ScreenStore` conserve les écrans, chacun à une version :

- `screen()` en donne un par son identifiant, ou null ;
- `save()` en conserve un à la version suivante et le renvoie. Un écran à la version 0 est nouveau, et le magasin n'a
  aucun écran de cet identifiant ; tout autre n'est conservé que si le magasin le détient à cette version, et
  `ScreenConflict` est levée sinon, rien n'étant conservé ;
- `delete()` en oublie un quand le magasin le détient à sa version, et lève `ScreenConflict` sinon, rien n'étant
  oublié ;
- `screensOf()` donne les écrans d'une campagne, au plus la limite, par identifiant, et lève `InvalidScreen` pour une
  limite sous 1. Un magasin les lit par un index sur la campagne.

`Store\InMemoryScreenStore` les garde en mémoire, tant que l'objet dure : il sert aux tests. Une application les garde
dans sa base de données : un écran contient des chaînes, un entier et sa liste de panneaux, qui contiennent des chaînes,
une énumération, une liste de clés et un placement fait d'une énumération et d'une clé, et tiennent dans une colonne
JSON, ou dans des lignes à part conservées dans l'ordre donné. Le magasin reconstruit chaque panneau avec
`new Panel()` et l'écran avec `new Screen()`, qui les vérifient de nouveau.

## Les index

`Contract\TableIndex::has()` et `Contract\ConditionIndex::has()` disent si une entrée a la clé ou l'identifiant. Le
service les interroge une fois pour chaque entrée qu'il vérifie, et une fois pour chaque entrée d'un panneau qu'il
montre : ils répondent de mémoire, ou par une seule lecture indexée.

| Adaptateur | Lit |
|---|---|
| `Adapter\ReferenceTablesIndex` | `TableCatalogue::has()` de `tilttek/reference-tables`. |
| `Adapter\ConditionsIndex` | `ConditionCatalogue::find()` de `tilttek/conditions`. |

Un catalogue est une simple donnée qu'une application construit une fois et partage entre les requêtes ; les adaptateurs
aussi. Une application dont les tables sont conservées par campagne, ou dont les maîtres de jeu écrivent les leurs,
implémente l'index sur sa propre requête.

## L'observateur et ses événements

`Contract\ScreenObserver::notify()` apprend chaque fait une fois l'écran conservé, par identifiants seulement :

| Événement | Quand | Porte |
|---|---|---|
| `Event\ScreenCreated` | Un écran a été créé. | la campagne |
| `Event\ScreenChanged` | Son titre ou ses panneaux ont été changés d'un bloc. | |
| `Event\PanelAdded` | Un panneau a été ajouté. | la clé du panneau |
| `Event\PanelChanged` | Un panneau a été changé sur place. | la clé du panneau |
| `Event\PanelMoved` | Un panneau a été placé ailleurs. | la clé du panneau |
| `Event\PanelRemoved` | Un panneau a été retiré. | la clé du panneau |
| `Event\ScreenHandedOver` | Il a été cédé à un autre maître de jeu. | le nouveau maître de jeu |
| `Event\ScreenDeleted` | Il a été supprimé. | la campagne |

Chaque événement implémente `Event\ScreenEvent`, dont `screen` est un identifiant. Une application en tire un
message — par Messenger, avec les identifiants seuls — et lit le reste dans le magasin : sur `PanelChanged`, les autres
pages ouvertes du maître de jeu rechargent le panneau. Le texte d'un panneau ne quitte jamais le magasin dans un message.
