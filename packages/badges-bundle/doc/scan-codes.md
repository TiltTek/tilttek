# Badges handed out by a QR code

Someone you meet at an event scans a QR code and receives its badge. There is one code per badge, accepted between two
dates, once per member. A visitor without an account creates one, and the badge is waiting for them.

## Setting it up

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

The codes need `symfony/rate-limiter`, `symfony/security-csrf`, `symfony/twig-bundle`, `symfony/translation`, the
router and the sessions. The service `Tilttek\BadgesBundle\Application\Contract\MemberResolver`, which the application
writes, says who is signed in. Without one of them, the container does not compile.

| Key of `scan` | What it is |
|---|---|
| `since` | The first moment the code is accepted, read in the `timezone` of the bundle; a date in quotes |
| `until` | The moment from which it no longer is: for an event that ends on the 14th, the 15th |
| `revision` | 1 by default; raise it to replace a code that got out. The code already printed then gives nothing |

Moving the dates keeps the code already printed. Changing the `key` replaces every code.

## Printing the code

The address to put in the QR code comes from the command `tilttek:badges:scan-url met-2027`, from the Twig function
`tilttek_badges_scan_url()` or from the service `ScanLinks`. With `phil/qr-code-bundle`, a page for the team draws it:

```twig
{{ qr_code(tilttek_badges_scan_url('met-2027')) }}
```

Whoever reads this address can have the badge: keep the page for the team. The command needs
`framework.router.default_uri` to write the address of the site.

## What the person sees

- **Signed in**: the badge and a button. The badge is given when they press it, not when the page opens; if they scan
  again, the page says they have it.
- **Visitor**: the same page. The button keeps the code in their session and leads to `sign_in_route`. Once they sign in
  or create their account in the same browser, they receive the badge. The dates are checked against the moment they
  pressed the button: an account confirmed the day after the event still receives it.
- **A code that gives nothing**: the same page and the same status, 404, whether the code is unknown, early, expired or
  replaced, its badge archived or a draft, or its last place taken.

The badge given on sign-in comes from Symfony's `LoginSuccessEvent`, for which `MemberResolver` must already know the
member. If your application signs members in another way, or in two steps, call
`ScanDesk::claim($session, $member)` when it is done.

`BadgeAwarded` is dispatched once for a badge received this way, after the award is kept. It is not dispatched again if
a listener fails. The award has the cause `scan`, counts as made by hand, and stays when the projection is rebuilt.

A badge withdrawn with `revoke()` can be scanned again while its code is accepted: raise the `revision` first.

## Attempts

Only the codes that give nothing count, per member, or per address for a visitor. After `attempts.limit` of them in
`attempts.seconds`, every code answers 429 with `Retry-After`. A whole room that scans the good code from the same
address is never stopped. The counts are in the pool `cache.app`; behind a proxy, set `framework.trusted_proxies`, or
all visitors share one count.

A code holds 128 bits, made from the key: it cannot be guessed, nor found from that of another badge.

## By hand

The team can give the same badge before, during or after the event, without a code: see
[By hand](awarding.md#by-hand).
