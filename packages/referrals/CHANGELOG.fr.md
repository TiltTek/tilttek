<!-- phil-dev source-sha256=109042820df6aa2b3cead78127cb9620fc0a522bcd9c30bf8a36b12e87f87546 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/referrals` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.4-alpha.

### Sécurité

- La documentation donne l'ordre d'un effacement, les parrainages avant les points, et un effaceur à copier pour
  `phil/privacy-bundle` : dans l'autre ordre, une récompense redemandée entre les deux créditait de nouveau le membre
  effacé.

### Corrigé

- Une récompense dans une devise inconnue de `tilttek/points` est refusée avant le règlement du parrainage : elle
  prenait d'abord une place du plafond du parrain.
- La documentation dit que `P1D` est un jour civil et `PT24H`, 24 heures.

## 0.1.3-alpha - 2026-12-16

### Modifié

- Exige `tilttek/exchange` 0.4 et `tilttek/points` 0.4, les versions mineures publiées le 2026-12-15, et aucune plus
  ancienne.

### Sécurité

- Exige `tilttek/exchange` 0.4.1-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.
- Exige `tilttek/points` 0.4.1-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus acceptées.

## 0.1.2-alpha - 2026-12-11

### Modifié

- Accepte `tilttek/points` 0.3, publiée en même temps que cette version, en plus de la 0.2.
- Accepte `tilttek/exchange` 0.3, publiée en même temps que cette version, en plus de la 0.2.

## 0.1.1-alpha - 2026-12-01

### Sécurité

- Exige `tilttek/exchange` 0.2.2-alpha, qui écrit les points et la ligne du journal dans une même transaction et
  recompte l'allocation une fois les points déplacés ; les versions antérieures ne sont plus acceptées.

## 0.1.0-alpha - 2026-11-26

### Ajouté

- `Referrals` : le code de parrainage aléatoire d'un membre, tiré une seule fois et tiré de nouveau quand le stockage le
  trouve déjà pris ; un nouveau venu parrainé par ce code ; la récompense en points de `tilttek/points` des deux côtés,
  jamais en argent, en commission ou en rabais.
- La récompense payée seulement une fois que le nouveau venu a fait une première vraie action au moment du parrainage ou
  après, annoncée par `Contract\FirstActions`, jamais à l'inscription ; `Refusal::NoFirstAction` sinon.
- Les garde-fous de `tilttek/exchange` : aucun parrainage de soi-même, ni d'un autre compte dont `Contract\SamePerson`
  dit qu'il s'agit de la même personne, question posée de nouveau à la récompense ; l'ancienneté d'un parrain et la
  fenêtre d'un nouveau venu, lues par le port `MemberSince` de `tilttek/exchange`, désactivées tant qu'elles ne sont pas
  fixées ; un seul parrainage par nouveau venu.
- Des points donnés une seule fois : le parrainage réglé en une seule étape du stockage, qui garde les montants payés,
  et le mouvement de chaque côté écrit sous une clé construite à partir de l'identifiant aléatoire du parrainage, pour
  qu'une récompense demandée de nouveau, ou par deux processus en même temps, ne paie rien de plus.
- Le plafond de `Terms::$maxRewards` parrainages qui récompensent un parrain, au total, tenu quand deux nouveaux venus
  agissent en même temps ; au-delà, le nouveau venu reçoit quand même ses points ; `remaining()`.
- `Terms` : les points de chaque côté, le plafond, la monnaie, le compte d'émission et les garde-fous sur les dates,
  avec leurs bornes.
- `ReferralCode` en base 32 de Crockford, relu tel qu'une personne le recopie ; `ReferralId` ; `Referral`,
  `ReferralStatus`, `Reward` et `FirstAction`, les moments en UTC.
- La lecture : `referralOf()` et `referralsOf()`, du plus ancien au plus récent, au plus 100 à la fois.
- L'effacement d'un membre : son code et ses parrainages en attente comme nouveau venu supprimés, `erased:member` à sa
  place dans les autres, pour qu'aucun parrainage ne le lie à quiconque.
- `Contract\ReferralStore` avec `Store\InMemoryReferralStore`, `Contract\NoSamePersonSignal`.
- Des exceptions sous une seule interface `ReferralsException` : `ReferralRefused`, `UnknownReferralCode`,
  `ReferralConflict` et `InvalidReferral`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
