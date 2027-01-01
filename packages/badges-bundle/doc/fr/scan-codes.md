<!-- phil-dev source-sha256=06bad2579f58456bfeab90230290a3e893c189592de0ff57fc3d9029c93ac34d -->
# Des badges remis par code QR

Une personne rencontrée à un événement lit un code QR et reçoit son badge. Il y a un code par badge, accepté entre deux
dates, une fois par membre. Un visiteur sans compte en crée un, et le badge l'y attend.

## Mise en place

```yaml
# config/packages/tilttek_badges.yaml
tilttek_badges:
    timezone: America/Toronto
    badges:
        met-2027:
            name: badges.met_2027.name
            image: /images/badges/met-2027.svg
            criterion: { manual: true }
            scan: { since: '2027-02-13 09:00', until: '2027-02-15' }
    scan_codes:
        key: '%env(BADGES_SCAN_KEY)%'  # at least 32 random bytes, from the secrets vault
        sign_in_route: app_login
        layout: base.html.twig         # with the blocks "title" and "body"
        attempts: { limit: 20, seconds: 600 }
```

```yaml
# config/routes/tilttek_badges.yaml
tilttek_badges:
    resource: '@TilttekBadgesBundle/config/routes.php'
```

```php
final readonly class SignedInMember implements MemberResolver
{
    public function __construct(private Security $security) {}

    public function current(): ?ResourceReference
    {
        $user = $this->security->getUser();

        return $user instanceof Member ? ResourceReference::of('member', (string) $user->getId()) : null;
    }
}
```

Les codes demandent `symfony/rate-limiter`, `symfony/security-csrf`, `symfony/twig-bundle`, `symfony/translation`, le
routeur et les sessions. Le service `Tilttek\BadgesBundle\Application\Contract\MemberResolver`, qu'écrit l'application,
dit qui est connecté. S'il manque l'un d'eux, le conteneur ne se compile pas.

| Clé de `scan` | Ce que c'est |
|---|---|
| `since` | Le premier moment où le code est accepté, lu dans le `timezone` du bundle ; une date entre guillemets |
| `until` | Le moment à partir duquel il ne l'est plus : pour un événement qui finit le 14, le 15 |
| `revision` | 1 par défaut ; augmentez-la pour remplacer un code qui a circulé. Le code déjà imprimé ne donne alors plus rien |

Déplacer les dates garde le code déjà imprimé. Changer la `key` remplace tous les codes.

## Imprimer le code

L'adresse à mettre dans le code QR vient de la commande `tilttek:badges:scan-url met-2027`, de la fonction Twig
`tilttek_badges_scan_url()` ou du service `ScanLinks`. Avec `phil/qr-code-bundle`, une page pour l'équipe le dessine :

```twig
{{ qr_code(tilttek_badges_scan_url('met-2027')) }}
```

Quiconque lit cette adresse peut avoir le badge : gardez la page pour l'équipe. La commande a besoin de
`framework.router.default_uri` pour écrire l'adresse du site.

## Ce que voit la personne

- **Connectée** : le badge et un bouton. Le badge est donné quand elle appuie, pas à l'ouverture de la page ; si elle lit
  le code de nouveau, la page dit qu'elle l'a.
- **Visiteur** : la même page. Le bouton garde le code dans sa session et mène à `sign_in_route`. Une fois connecté, ou
  son compte créé, dans le même navigateur, il reçoit le badge. Les dates sont comparées au moment où il a appuyé sur le
  bouton : un compte confirmé le lendemain de l'événement le reçoit encore.
- **Un code qui ne donne rien** : la même page et le même statut, 404, que le code soit inconnu, en avance, périmé ou
  remplacé, son badge archivé ou en brouillon, ou sa dernière place prise.

Le badge donné à la connexion vient du `LoginSuccessEvent` de Symfony, au moment duquel `MemberResolver` doit déjà
connaître le membre. Si votre application connecte ses membres autrement, ou en deux étapes, appelez
`ScanDesk::claim($session, $member)` quand c'est fait.

`BadgeAwarded` est réparti une fois pour un badge reçu ainsi, après que l'attribution est gardée. Il n'est pas réparti de
nouveau si un écouteur échoue. L'attribution a la cause `scan`, compte comme faite à la main, et reste quand la
projection est reconstruite.

Un badge retiré avec `revoke()` peut être obtenu de nouveau tant que son code est accepté : augmentez d'abord la
`revision`.

## Essais

Seuls comptent les codes qui ne donnent rien, par membre, ou par adresse pour un visiteur. Après `attempts.limit`
d'entre eux en `attempts.seconds`, tout code répond 429 avec `Retry-After`. Une salle entière qui lit le bon code
depuis la même adresse n'est jamais arrêtée. Les comptes sont dans le groupe `cache.app` ; derrière un mandataire,
réglez `framework.trusted_proxies`, sinon tous les visiteurs partagent un seul compte.

Un code contient 128 bits, faits à partir de la clé : il ne se devine pas, ni ne se trouve à partir de celui d'un autre
badge.

## À la main

L'équipe peut donner le même badge avant, pendant ou après l'événement, sans code : voir
[À la main](awarding.md#à-la-main).
