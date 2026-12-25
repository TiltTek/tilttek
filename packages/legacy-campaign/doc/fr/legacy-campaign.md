<!-- phil-dev source-sha256=9f4aab325dcfbb240497765c3b2f06022d623fe486eebc85ca465bf89b18db2e -->
# Campagnes à héritage

## Éléments

Un `Element` est ce qu'une campagne à héritage change pour de bon : une ville, une classe de personnage, une règle, un
objet, une région de la carte. Sa sorte est un slug que la campagne choisit, traduit par l'application. Il commence
dans sa boîte, verrouillé, ou en jeu dès la première séance, avec `unlockedFromStart`.

`LegacyCampaign::addElement()` garde un nouvel élément. Des éléments peuvent s'ajouter une fois le jeu commencé, comme
une extension ; aucun n'est jamais effacé, puisque le journal les nomme.

| Changement | Permis quand | Devient |
|---|---|---|
| `unlock()` | L'élément est verrouillé. | Débloqué, et vu par la table. |
| `destroy()` | L'élément n'est pas encore détruit : en jeu, ou encore dans sa boîte. | Détruit, pour de bon. |
| `mark()` | L'élément est en jeu. | Porte un autocollant de plus. |

## Autocollants

Un `Sticker` est une marque permanente, comme un autocollant sur un plateau : un slug — `scarred`, `fortified`,
`cursed` — et le texte que la table y écrit, s'il y en a un. Il ne se décolle jamais, pas même quand son élément est
détruit. Un élément en porte 32 au plus, le même slug autant de fois que l'histoire le pose.

## Enveloppes et leurs conditions

Une `Envelope` est scellée avec un libellé, ce que les joueurs lisent dessus, une condition, et ce qu'elle contient : un
texte, sauts de ligne permis, le `"\r\n"` d'un navigateur gardé comme `"\n"`, et les éléments qu'elle débloque. Chaque
élément qu'elle nomme, dans sa condition ou son contenu, appartient à sa campagne.

Une `Condition` est une donnée, pas du code, pour qu'un magasin la garde et qu'un export la transporte : `json_encode()`
l'écrit, et `Condition::fromArray()` la relit une fois décodée.

| Condition | Remplie quand |
|---|---|
| `Condition::unlocked('vault')` | L'élément a été débloqué, même s'il a été détruit depuis. |
| `Condition::destroyed('city')` | L'élément est détruit. |
| `Condition::marked('king', 'scarred')` | L'élément porte un autocollant du slug. |
| `Condition::week(12)` | Le calendrier de la campagne a atteint la semaine 12, et pour toujours ensuite. |
| `Condition::allOf(...)`, `Condition::anyOf(...)` | Toutes, ou l'une, de 1 à 8 conditions, imbriquées sur 3 niveaux au plus. |
| `Condition::manual()` | Jamais d'elle-même : le meneur l'ouvre, avec `open()`. Elle reste seule, jamais dans une autre. |

Après chaque changement, le service ouvre chaque enveloppe dont la condition est remplie, dans l'ordre où les
enveloppes ont été scellées, et débloque ce que chacune contient ; une ouverture qui remplit une autre condition ouvre
aussi cette enveloppe. Ce qui est déjà en jeu ou détruit reste tel quel. Le changement et tout ce qui en découle sont
ajoutés d'un seul coup : un journal ne garde jamais un changement sans ses conséquences.

Une enveloppe scellée sur une condition déjà remplie s'ouvre au changement suivant, ou à la main avec `open()`.
`open()` n'ouvre jamais une enveloppe dont la condition n'est pas remplie : la boîte garde ses secrets jusqu'à ce que
l'histoire les mérite.

## Le calendrier

Une campagne peut compter ses semaines. `startNextWeek()` commence la suivante, la semaine 1 au premier appel, et ouvre
chaque enveloppe dont cette semaine remplit la condition :

```php
use Tilttek\LegacyCampaign\Condition;
use Tilttek\LegacyCampaign\Envelope;
use Tilttek\LegacyCampaign\Occasion;

$campaign->addEnvelope(new Envelope('thaw', 'campaign-7', 'Open in week 2', Condition::week(2), 'The pass is clear.'));

$campaign->startNextWeek('campaign-7', new Occasion($now, 'member-gm', 'session-9'));
$campaign->startNextWeek('campaign-7', new Occasion($now, 'member-gm', 'session-9'));
// week 2 started, the envelope opened: two lines of the journal

$week = $campaign->state('campaign-7')->week(); // 2
```

Le calendrier avance d'une semaine à la fois, jamais à reculons ni par un saut : aucune enveloppe n'est sautée ; il
compte 1 000 semaines au plus. Une semaine est celle de l'histoire, pas de l'horloge : seule l'application la commence.
La campagne a d'abord besoin d'un élément ou d'une enveloppe, pour qu'un identifiant mal tapé ne commence aucun journal.
Une campagne qui ne compte pas ses semaines reste à la semaine 0.

Une enveloppe scellée sur une semaine déjà atteinte suit la même règle que toute condition déjà remplie. Combinée à
d'autres, une semaine dit « dès la semaine 12, une fois la crypte trouvée » :
`Condition::allOf(Condition::week(12), Condition::unlocked('vault'))`.

## Le journal

Chaque changement est un `PermanentChange` : sa séquence, à partir de 1 sans trou ; sa `ChangeKind` ; son sujet,
l'élément changé, l'enveloppe ouverte, ou la campagne elle-même quand une semaine commence ; son `Occasion` — date,
membre, séance et note — ; son autocollant, pour une marque ; sa semaine, quand une commence ; et sa cause, le
changement dont il découle. Les changements qu'apporte une enveloppe partagent la date, le membre et la séance du
changement qui l'a ouverte, sans sa note.

Rien du journal n'est jamais défait ni effacé. Une erreur se corrige par un autre changement. Un changement est daté au
moment du dernier ou après, et `Contract\LegacyCampaignStoreInterface::append()` refuse un lot qui ne suit pas le
dernier changement gardé : deux rédacteurs ne numérotent jamais la même ligne.

La bibliothèque n'a pas d'horloge. Un changement daté de 2062 par erreur est gardé pour de bon, et chaque changement
suivant doit être daté après lui : l'application refuse une date future avant d'appeler le service.

Le journal garde pour de bon l'identifiant du membre qui a noté chaque ligne, et sa note ; la bibliothèque n'efface ni
l'un ni l'autre. Donnez à `Occasion` un identifiant qui ne dit rien par lui-même, pour que l'application puisse effacer
la personne derrière lui, et gardez les détails personnels hors des notes.

Une table saute parfois une étape et la fait plus tard. Le changement est alors un rattrapage : daté au moment où la
table le fait, avec la séance où il aurait dû arriver, qui ne peut pas être celle où il arrive :

```php
$campaign->unlock('old-tomb', new Occasion($now, 'member-gm', 'session-9', 'We forgot it.', dueSession: 'session-7'));
```

`isCatchUp()` reconnaît une telle occasion. Le journal garde son ordre : rien ne se glisse entre deux lignes plus
anciennes, et ce qui découle du changement le nomme comme cause, sans répéter la séance où il aurait dû arriver. La
bibliothèque ne connaît pas les séances de l'application, et ne vérifie ni que celle-ci existe ni qu'elle est passée.

`CampaignState::replay()` lit ce que la campagne est devenue à partir de ses éléments et de son journal ;
`LegacyCampaign::state()` le fait pour une campagne. L'état n'est jamais gardé à part du journal, qui reste ainsi le
seul registre.

## Perspectives

Le meneur voit tout. Les joueurs voient :

- les éléments que la table a vus en jeu — débloqués maintenant, ou débloqués avant d'être détruits ; un élément
  détruit dans sa boîte n'apparaît jamais ;
- le libellé de chaque enveloppe et, une fois ouverte, son contenu et les éléments qu'elle a débloqués qu'ils ont vus ;
  jamais sa condition, qui nommerait ce qui est encore dans la boîte ;
- la semaine du calendrier, et les lignes du journal qui en commencent une ;
- les lignes du journal qui ouvrent une enveloppe ou changent un élément qu'ils ont vu, avec leurs notes : une note est
  pour toute la table, jamais pour un secret.

Chaque ligne garde aussi pour eux son numéro et sa cause. Un trou dans les numéros dit aux joueurs que quelque chose
s'est passé dans la boîte, jamais quoi.

## La feuille et l'export

`LegacyCampaign::sheet()` donne la campagne d'un coup d'œil pour une perspective : chaque élément avec son état et ses
autocollants, chaque enveloppe telle que la perspective la voit, le nombre de lignes du journal qu'elle peut lire, la
date de la dernière et la semaine du calendrier. `withStatus()`, `opened()` et `sealed()` la trient ; `json_encode()`
l'écrit.

`LegacyCampaign::export()` donne la feuille et le journal d'une perspective, au format `tilttek.legacy-campaign/1`,
prêts pour `json_encode()` : une copie à garder, ou à remettre aux joueurs. L'export du meneur contient chaque secret de
la boîte et l'identifiant de chaque membre qui a noté une ligne ; les dates sont gardées à la milliseconde.

## Ramener une campagne

L'export du meneur est une copie entière. `CampaignExport::read()` le lit une fois décodé, et
`LegacyCampaign::restore()` le garde là où il ne reste rien de la campagne, après une perte ou sur un autre site :

```php
use Tilttek\LegacyCampaign\CampaignExport;
use Tilttek\LegacyCampaign\Exception\LegacyCampaignExceptionInterface;
use Tilttek\LegacyCampaign\Perspective;

$json = json_encode($campaign->export('campaign-7', Perspective::GameMaster), \JSON_THROW_ON_ERROR);

try {
    $export = CampaignExport::read(json_decode($json, true, flags: \JSON_THROW_ON_ERROR));
    $state = $elsewhere->restore($export);
} catch (\JsonException|LegacyCampaignExceptionInterface $exception) {
    // the file is not one of ours, or the campaign is still there
}
```

`read()` ne croit le fichier sur rien. Il vérifie chaque valeur et chaque borne, puis rejoue le journal ligne par ligne
sous les règles du jeu : un élément débloqué deux fois, une enveloppe ouverte avant que sa condition soit remplie, une
ligne absente ou une feuille qui n'est pas là où mène le journal est refusé. Il ne distingue pas une histoire jamais
jouée d'une vraie : une campagne réécrite avec soin par qui tient le fichier se lit quand même. Il refuse l'export des
joueurs, qui omet ce qu'ils n'ont pas vu.

`restore()` ne fusionne jamais : il refuse une campagne qui garde déjà un élément, une enveloppe ou un changement, et un
identifiant qu'une autre campagne emploie. Tout est gardé, ou rien.

L'application décide qui peut restaurer, limite la taille du fichier qu'elle accepte avant `json_decode()`, et vérifie
que le `campaign` de l'export est celui qu'elle attend.
