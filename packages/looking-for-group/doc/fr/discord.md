<!-- phil-dev source-sha256=2232d70fb50681c33bc4fa86f75ada7128b48053f44c3b825ec3680f2ce82365 -->
# Discord

Une annonce est publiée dans un salon de forum Discord par un webhook : `Discord\ForumAnnouncement` construit le corps
de la requête d'exécution du webhook, que l'application envoie en JSON avec son propre client HTTP, à l'URL du webhook
qu'elle garde secrète.

```php
use Phil\Url\Url;
use Tilttek\LookingForGroup\Discord\ForumAnnouncement;
use Tilttek\LookingForGroup\Discord\ForumTags;

$tags = new ForumTags(
    systems: ['srd-5.2' => '1180000000000000001'],
    online: '1180000000000000002',
    inPerson: '1180000000000000003',
    beginners: '1180000000000000004',
    oneShot: '1180000000000000005',
    campaign: '1180000000000000006',
);
$body = ForumAnnouncement::of($title, $details, $location, Url::fromString('https://tables.example/tables/T-1'), $tags, $systems, 'fr')->payload();
```

| Champ | Valeur |
|---|---|
| `thread_name` | Le titre de l'annonce, coupé à 100 caractères. |
| `content` | Les systèmes par leur nom dans la locale donnée, les langues, les places, le secteur ou « online », les débutants, le format, les outils de sécurité, et le lien en dernier ; coupé à 2 000 caractères, le lien toujours gardé. `payload()` prend plutôt le texte de l'application, pour un site dans une autre langue. |
| `applied_tags` | Les identifiants snowflake des étiquettes du forum : le premier système, le lieu, les débutants et le format avant les autres systèmes, chacun une fois, cinq au plus. Un sens sans étiquette n'en applique aucune. |
| `allowed_mentions` | `{"parse": []}` : ni `@everyone` ni aucune autre mention n'alerte personne, quoi que dise le titre. |

Seul le secteur d'un lieu est annoncé, jamais le lieu exact, que le bundle ne montre qu'aux joueurs acceptés. Le lien
est en `https`. Un secteur est le texte d'un membre : sa ponctuation ASCII est échappée, pour que Discord affiche
`[Montréal](https://…)` comme du texte, jamais comme un lien. Un texte donné à `payload()` part tel quel : l'application
échappe ce que ses membres y ont écrit, et le termine elle-même par le lien.
