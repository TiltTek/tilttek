<!-- phil-dev source-sha256=f5a5872a92a2f769c62a8e5d24ac83a7ebfe172fbe61f9b6df426aa1867466d9 -->
# Suivre une quête

## Admission

- **`Automatic`** : chaque membre suit la quête dès qu'elle est ouverte, sans le demander ; toute son activité dans
  l'occurrence compte.
- **`OnAcceptance`** : seule l'activité après l'acceptation de la quête par le membre compte, et seule l'activité des
  membres qui l'ont acceptée est gardée.

Une quête d'équipe et un duel se rejoignent toujours par acceptation : la première sous une équipe dont le membre fait
partie, le second quand un membre accepte un défi.

```php
$quests = new Quests($evaluator, $clock, $teamMembership);
$quests->accept($member, 'winter-reading');
$quests->accept($member, 'raid', ResourceReference::of('team', 'red'));
$quests->abandon($member, 'winter-reading');
```

L'acceptation est refusée quand la quête est un duel, fermée, non tirée pour le membre aujourd'hui, verrouillée derrière
la quête qu'elle suit, déjà accomplie dans son occurrence, une quête d'équipe sans équipe ou une autre quête avec une
équipe, ou une quête d'équipe qui démarre ensemble avant son démarrage. Accepter une quête déjà suivie retourne
l'inscription telle quelle ; un membre d'équipe qui veut une autre équipe abandonne d'abord la quête.

### Délai

Une quête acceptée peut donner à chaque membre un délai depuis son acceptation (*trois parties en sept jours*), en durée
ISO 8601, `time_limit: P7D` : son activité après le délai ne compte plus, et `Enrolment::deadline()` dit quand il
expire. Un membre dont le délai est écoulé voit la quête `Expired` ; l'accepter de nouveau recommence à partir de ce
moment, sans ce que la tentative précédente avait compté. Sur une quête d'équipe, le délai de chaque membre court depuis
sa propre acceptation ; sur une quête qui démarre ensemble, depuis le démarrage, le même pour tous. Une quête suivie
d'office, et un duel (qui dure sa propre durée), ne prennent pas de délai.

### Démarrer ensemble

Une quête d'équipe déclarée `together: true` démarre quand chaque membre invité par son meneur a répondu :

```php
$quests->invite($leader, 'raid', $red, [$ada, $bea]); // le meneur accepte en invitant
$quests->respond($ada, 'raid', true);
$quests->respond($bea, 'raid', false);                 // chaque invité a répondu : le raid démarre maintenant
$quests->start($leader, 'raid');                       // ou le meneur la démarre sans attendre
$quests->gathering('raid', $red);                      // les invitations et le moment du démarrage
```

Au démarrage, les membres qui ont accepté suivent la quête à partir du même moment ; d'ici là, l'activité de personne ne
compte et un invité la voit `Gathering`. Inviter de nouveau ajoute des membres et garde les réponses données ; un invité
répond une fois. Après le démarrage, un invité qui accepte en retard, ou un membre de l'équipe qui n'était pas invité,
la rejoint à partir de ce moment, le second en l'acceptant. L'invitation est refusée pour une quête qui ne démarre pas
ensemble, fermée, verrouillée ou déjà accomplie pour l'équipe, quand le meneur ou un invité ne fait pas partie de
l'équipe, quand un autre membre la mène, quand elle a démarré, et pour un invité invité sous une autre équipe ou qui la
suit déjà ; rien n'est alors gardé. Le démarrage de l'équipe est sa première acceptation : une quête qui revient le
garde d'une occurrence à l'autre.

Avant le démarrage, le meneur passe la conduite à un invité de l'équipe qui a accepté :

```php
$quests->handOver($leader, 'raid', $ada); // Ada invite et peut la démarrer ; l'ancien meneur reste de la partie
```

C'est refusé pour une quête qui ne démarre pas ensemble, fermée ou déjà démarrée, quand le membre ne la mène pas, et
quand l'autre membre n'a pas accepté une invitation de la même équipe ou n'en fait plus partie. Un meneur effacé ne
bloque pas non plus le rassemblement : la conduite passe à l'invité qui a accepté le premier, ou au prochain qui
accepte ([Effacement](erasure.md)).

Une invitation survit à l'appartenance sous laquelle elle a été faite ; l'appartenance est donc vérifiée de nouveau à
son usage : un invité qui a quitté l'équipe ne peut plus accepter — refuser reste possible —, un meneur qui l'a quittée
ne démarre plus la quête ni n'en passe la conduite, et au démarrage seuls les membres qui ont accepté et font toujours
partie de l'équipe la suivent. Les invitations restent telles quelles, et les inscriptions déjà faites demeurent.

### Appartenance à l'équipe

Avant qu'un membre rejoigne une quête d'équipe sous une équipe — chaque fois qu'il l'accepte de nouveau, répond oui à
une invitation ou la démarre comme meneur, et pour chaque invité au démarrage —, `Quests` demande au `TeamMembership`
qu'on lui a donné si le membre fait partie de cette équipe, et refuse la quête avec `QuestRefused` quand ce n'est pas le
cas. L'application l'implémente sur ses propres dossiers d'équipes, côté serveur : l'équipe qu'une requête nomme n'est
jamais prise pour une preuve. Sans lui, `Quests` emploie `NoTeamMembership`, sous lequel aucun membre ne fait partie
d'aucune équipe, si bien qu'une quête d'équipe n'est jamais rejointe par défaut.

```php
use Phil\Resource\ResourceReference;
use Tilttek\Quests\Contract\TeamMembership;

final readonly class GuildMembership implements TeamMembership
{
    public function __construct(private GuildRepository $guilds)
    {
    }

    public function isMember(ResourceReference $member, ResourceReference $team): bool
    {
        return 'guild' === $team->key && $this->guilds->hasMember($team->id, $member->toString());
    }
}
```

Un membre qui quitte l'équipe garde l'inscription qu'il avait ; l'application l'abandonne pour lui quand il part.

## Abandon

Abandonner fait cesser de compter l'activité du membre à partir de ce moment. Abandonner une quête suivie
automatiquement écrit une inscription pour elle ; l'accepter de nouveau la reprend avec tout ce qu'elle avait compté.
Abandonner une quête acceptée, puis l'accepter de nouveau, compte à partir de la nouvelle acceptation. Une quête
accomplie ne peut plus être abandonnée.

## Où en est une quête

`Quests::status($member, $code)` lit un `QuestStatus` : la quête, son `QuestState`, son occurrence ouverte maintenant,
la progression de son sujet (le membre, l'équipe du membre ou la communauté), l'accomplissement qui l'a terminée, et
l'équipe.

| État | Quand |
|---|---|
| `Closed` | Pas ouverte maintenant, et pas accomplie dans sa dernière occurrence |
| `Locked` | Ouverte, mais la quête qu'elle suit n'est pas encore accomplie |
| `Available` | Ouverte, en attente de l'acceptation du membre, ou de son arrivée sous une équipe ; un duel ouvert maintenant |
| `UnderWay` | Suivie, ses étapes avancent |
| `Gathering` | Invité à une quête d'équipe qui démarre ensemble, qui attend une réponse ou son meneur |
| `Expired` | Le délai du membre s'est écoulé avant qu'il l'accomplisse |
| `Abandoned` | Le membre l'a abandonnée |
| `Completed` | Accomplie dans son occurrence en cours, ou dans sa dernière une fois fermée |

`Quests::board($member)` lit l'état de chaque quête, sauf les duels ; `Quests::completions($subject)` lit le journal
des quêtes qu'un membre, une équipe ou la communauté a accomplies.
