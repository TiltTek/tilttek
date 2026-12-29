<!-- phil-dev source-sha256=2d756ec5083a3473a46a554beeb38e226542ea2dbf8ef6e9b31c44cde795be53 -->
# Exceptions

Toutes les exceptions de la bibliothèque implémentent `Exception\ReferralsException` : attrapez celle-ci pour les
attraper toutes.

| Exception | Levée quand | Message |
|---|---|---|
| `ReferralRefused` | Un garde-fou refuse le parrainage ou sa récompense ; `refusal` dit pourquoi | `A member cannot refer themselves.`, `The referrer has not been a member long enough to refer others.`, `Only a member who has just joined can be referred.`, `This member was already referred by another member.`, `The referred member has not made a first real action since the referral.` |
| `UnknownReferralCode` | Le code n'appartient à aucun membre | `The referral code belongs to no member.`, sans le code |
| `ReferralConflict` | Le magasin a refusé chacun des cinq codes tirés pour un membre | `The 5 referral codes drawn all belong to other members.` |
| `InvalidReferral` | Des conditions, un code, un identifiant, un genre d'action, un parrainage ou une lecture hors limites | Ce qui est hors limites, et la limite |

`ReferralRefused` et `UnknownReferralCode` étendent `DomainException` ; `ReferralConflict` étend `RuntimeException` ;
`InvalidReferral` étend `InvalidArgumentException`.

Les exceptions de `tilttek/points` parviennent telles quelles à l'appelant : `MovementConflict` quand une clé d'un
parrainage est écrite dans le grand livre pour d'autres points, `UnknownCurrency` quand les points ne connaissent pas la
devise des conditions, avant le règlement du parrainage.
