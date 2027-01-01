<!-- phil-dev source-sha256=270ca85fe056f74934b4b4172bfb643953f062e78cd66b22301173bee5839dfb -->
# Vie privée

Quand `phil/privacy-bundle` est installé, le bundle enregistre le module `tilttek_badges`, à la fois exportateur et
effaceur. La personne concernée 44 est le membre `member:44` — la sorte est `privacy.member_kind`.

**L'export** énumère les attributions du membre, les badges qu'il montre, sa vitrine, son titre, les applications
qu'il a autorisées à lire ses badges et les contributions de son activité ; rien quand le membre n'a rien de cela.

`grants` contient chaque application que le membre autorise, avec la date du consentement.

`contributions` contient ce que chaque activité a apporté à chaque badge : son critère, sa quantité et son moment. Les
badges pas encore obtenus y sont, avec le code d'un badge caché : ce sont les données du membre. Un critère `measure`
ne garde rien : sa valeur est à exporter par l'application.

**L'effacement** supprime les attributions du membre, les contributions de son activité, son profil et ses
consentements :

| Table | Effet |
|---|---|
| `tilttek_badges_award` | Supprimée |
| `tilttek_badges_contribution` | Supprimée |
| `tilttek_badges_profile` | Supprimée |
| `tilttek_badges_grant` | Supprimée |

L'activité elle-même est effacée par le module propre à `tilttek/activity-bundle`.

Les [codes QR](scan-codes.md) ne gardent rien de plus que l'attribution dans la base de données. Le code d'un visiteur
attend dans sa session, et le compte des codes qui n'ont rien donné dans le cache, sous une empreinte du membre ou de
l'adresse, jusqu'à la fin de la fenêtre.

## Demandes et nominations

Enregistrez le magasin des demandes sous le service `Tilttek\Badges\Contract\ClaimStore` : sans lui, le module n'en
sait rien, et l'application les efface avec `Claims::erase()`. Avec lui, l'export gagne quatre listes :

| Clé | Ce qu'elle contient |
|---|---|
| `requests` | Les demandes du membre : badge, texte, preuve, état, décision et réponse |
| `nominations_received` | Les nominations du membre, de même, sans la preuve |
| `nominations_made` | Les nominations qu'il a faites : badge, texte et état |
| `decisions_made` | Les demandes qu'il a décidées : badge, état et moment |

Aucune liste ne nomme l'autre personne : qui a nommé, qui est nommé ou qui a décidé. Un texte libre peut nommer
quelqu'un.

L'effacement supprime les demandes que le membre a faites ou reçues, et écrit `erased:member` comme relecteur de celles
qu'il a décidées : le rapport les nomme `claims` et `claims.reviewer`. Le fichier que nomme la preuve est à supprimer
par l'application : lisez les demandes avec `ClaimStore::ofMember()` avant l'effacement.
