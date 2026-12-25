<!-- phil-dev source-sha256=aa9aa19203ff869eb8bb886bfc340b98de0ca16ef579e436c475409758d468cc -->
# Configuration

Chaque option, avec sa valeur par défaut :

```yaml
# config/packages/tilttek_session_scheduler.yaml
tilttek_session_scheduler:
    entity_manager: default
    session_access: null
    campaign_directory: null
    member_directory: null
    date_proposer: null
    reminder_sender: null
    reminder_frequency: 5 minutes
    max_coming: null
    layout: base.html.twig
    kit_subdirectory: null
```

| Option | Ce qu'elle dit |
|---|---|
| `entity_manager` | Le gestionnaire d'entités dont la connexion porte les tables ; le bundle y mappe ses entités. |
| `session_access` | Le service qui implémente `SessionAccess` ; à null, toutes les pages sont refusées, sauf le calendrier. |
| `campaign_directory` | Le service qui implémente `CampaignDirectory` ; à null, aucune page ne crée de série. |
| `member_directory` | Le service qui implémente `MemberDirectory` ; à null, aucun membre n'est nommé. |
| `date_proposer` | Le service qui implémente `DateProposer` de `tilttek/session-scheduler` ; à null, aucune page ne propose de dates. |
| `reminder_sender` | Le service qui implémente `ReminderSender` ; à null, aucun rappel ne part, et la commande n'existe pas. |
| `reminder_frequency` | À quelle fréquence l'horaire `tilttek_session_scheduler` remet les rappels ; null quand un cron lance la commande. |
| `max_coming` | Le nombre maximal de séances à venir où un membre peut dire qu'il vient, de 1 à 100 ; null pour aucun plafond. |
| `layout` | Le gabarit que les pages étendent ; elles remplissent ses blocs `title` et `body`. |
| `kit_subdirectory` | Où sont les recettes du kit, sous le dossier des composants ; celui de `ux_toolkit` à null. |

## Le fuseau horaire

Chaque série a le sien. Les dates s'écrivent et se lisent dans ce fuseau, quel que soit celui du serveur, et ses séances
commencent à la même heure quand l'heure change. La base les garde en UTC, à la seconde, à côté du fuseau horaire.
