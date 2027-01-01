<!-- phil-dev source-sha256=ed18f5a6b6d3890c25a8e74937e20df08bd7a518c149dce43d03145fa5e372f2 -->
# Présence

Une table a de 1 à 40 membres, en ordre, chacun nommé par un identifiant opaque : de 1 à 128 lettres, chiffres, `_`,
`.`, `:` ou `-`, commençant par une lettre, jamais une adresse. Chaque membre a un rôle : `GameMaster`, `Assistant`,
`Player` ou `Observer` ; le maître de jeu et les assistants dirigent la table. `Presence::open()` ouvre une table avec
ses membres, personne n'y étant encore.

```php
$presence->open('table-4', ['gm-1' => Role::GameMaster, 'player-1' => Role::Player], new PresencePolicy(45, 20, 5), TableStatus::Gathering);
```

`admit()` ajoute un membre en dernier, `remove()` en retire un avec sa présence ; le dernier membre n'est pas retiré :
la table est fermée à la place.

## Connexions et battements

Un membre ouvre une connexion par onglet ou appareil, nommée par un identifiant opaque que choisit l'application —
jamais une adresse ni un nom d'appareil. `connect()` compte une connexion comme vivante ; chaque battement l'appelle de
nouveau avec le même identifiant. Un membre garde au plus le nombre de connexions de la politique, cinq par défaut :
au-delà, celle vue le plus longtemps auparavant est abandonnée.

La table apprend qu'un membre est arrivé — `MemberArrived` — à sa première connexion d'un séjour, une seule fois : un
deuxième onglet, ou un rechargement, n'annonce rien.

## Le délai de grâce

Un membre est à la table tant qu'une de ses connexions est vivante — son dernier battement dans le délai d'expiration,
45 secondes par défaut — puis pendant le délai de grâce, 20 secondes par défaut, compté depuis son dernier contact : le
moment où sa dernière connexion a été fermée par `disconnect()`, ou le dernier battement plus le délai d'expiration pour
une connexion devenue silencieuse. Un rechargement, un onglet déplacé vers un autre appareil ou une courte coupure
réseau n'est pas un départ.

## Le balayage

Entre deux appels, rien ne se passe de soi-même : la présence est calculée à chaque lecture. `sweep()` abandonne les
connexions dont le battement dépasse le délai d'expiration, en gardant leur dernier contact, et annonce à la table qui
est parti — `MemberLeft` — une fois leur délai de grâce écoulé. Un membre qui part est de nouveau là à son séjour
suivant : ce qu'il disait de lui-même est oublié, qui le voit est gardé. Un balayage où rien n'est écoulé ne garde rien
et n'annonce rien : une application balaie donc chaque table ouverte toutes les quelques secondes à peu de frais.

Le délai d'expiration va de 5 à 600 secondes, le délai de grâce de 0 à 600 secondes. Un battement par tiers du délai
d'expiration survit à un battement perdu.

## Ce que dit un membre

`setAvailability()` dit où est un membre : `Here`, `Away` loin de l'écran, ou `OnBreak`, avec de 1 à 240 minutes avant
son retour prévu, ou aucune. C'est le membre qui choisit : la bibliothèque ne transforme jamais le silence en
« absent ». Redire la même chose ne change rien ; une pause à qui l'on donne de nouvelles minutes compte à partir de
maintenant.

## Qui voit qui

`setVisibility()` dit qui voit la présence d'un membre :

| Visibilité | Qui voit l'état du membre |
|---|---|
| `Table` | Tous les membres de la table : la valeur par défaut, sauf si la politique en dit autrement. |
| `Leads` | Le maître de jeu et les assistants. |
| `Nobody` | Le membre seul. |

Un membre caché d'un observateur lui est montré comme `Offline`, jamais comme caché : se cacher n'apprend donc rien. Un
membre qui a bloqué un observateur, selon `Contract\BlockList`, est aussi hors ligne pour lui, quelle que soit sa
visibilité. Chaque membre se voit tel qu'il est.

## La vue

`view()` donne la présence telle qu'un membre de la table la voit ; toute autre personne est refusée avec
`PresenceNotFound`. Chaque `View\MemberPresence` contient le membre, son rôle, son état — `Online`, `Away`, `OnBreak`
ou `Offline` —, s'il s'agit de l'observateur, les secondes avant son retour prévu pendant une pause, arrondies à
l'excès, et, pour l'observateur seul, ses connexions vivantes. `PresenceView::$present` compte les membres que
l'observateur voit à la table. Aucune vue ne contient jamais le moment d'une dernière connexion : l'absence d'un membre
n'est jamais datée pour les autres. Elle ne contient pas non plus la version de la table : chaque battement l'augmente,
y compris ceux d'un membre caché à l'observateur, et la version dirait que ce membre est là.

Un membre qui se cache, ou qui bloque un observateur, au milieu d'une pause perd ses secondes dès la vue suivante de cet
observateur, alors que les autres les gardent. Une page qui décompte elle-même ne doit pas attendre la fin : envoyez à
chaque membre sa nouvelle vue dès que `VisibilityChanged` est annoncé, et quand un blocage est ajouté, ce que seule
l'application sait. À chaque vue, la page retire tout compte à rebours dont `backIn` est maintenant nul, avec son libellé
accessible.

`online()` liste les membres à la table maintenant, quoi que voient les autres, pour les règles propres du serveur —
si le maître de jeu est là, qui peut prendre la scène. Elle n'est jamais montrée telle quelle.

## Le statut de la table

`setStatus()` fixe le statut propre de la table — `Gathering`, `Playing`, `Paused` ou `OnBreak` — et une étiquette d'au
plus 80 caractères, sans espaces aux extrémités, sans caractère de contrôle ni de format : « Scène 3 », « De retour à
21 h ». Fixer de nouveau la même chose ne change rien.

## Effacer et fermer

`forget()` efface la présence d'un membre : ses connexions, son dernier contact et ce qu'il disait de lui-même. Il
reste membre, avec son rôle et qui le voit ; la table apprend d'abord qu'il est parti, si elle avait appris son
arrivée.

`close()` efface la présence de chaque membre, annonce à la table qui est parti, en ordre, puis que la table est
fermée. Une table fermée ne change plus : tout changement est refusé avec `PresenceRefused`, et un balayage n'y change
rien.
