<!-- phil-dev source-sha256=5f8f8a1a734cf92253a829db43007968b4655c0b0c4feab6a0303301944fdf6e -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, tourne sans noyau, sans base de données et sans réseau, sur un concours des
tests dont les débutants prennent deux inscriptions, dont les maîtres ont trois minutes sur scène et les groupes
quatre. Les tests prennent chaque borne à sa dernière valeur permise et à la première refusée, fixent l'ordre tiré
d'une graine, suivent la liste d'attente au fil des retraits, notent par un `ReviewBoard` de phil/proposal-review en
mémoire, et lisent chaque refus des formes stockées depuis le début de son message. Dans le monodépôt, Infection tient
le paquet à 100 % des mutants couverts.

## Tester du code qui se sert d'un concours

Construire un `Contest`, inscrire quelques inscriptions à un instant dans sa fenêtre, puis tirer un `RunningOrder` ;
compter des valeurs `Vote` avec un `PublicVote`, et construire des valeurs `Standing` de phil/proposal-review pour
essayer `Awards::decide()`.

## La cible de fuzz

`tests/Fuzz/registrations.php` lit la forme stockée des inscriptions depuis n'importe quel texte JSON : des
inscriptions ou `InvalidCosplayContest`, jamais une autre erreur. Les inscriptions réécrites se relisent dans la même
forme ; l'ordre tiré d'elles garde chaque division d'un seul bloc et fait commencer chaque inscription après que la
précédente a quitté la scène, et se relit depuis sa propre forme ; un vote pour chaque inscription les met toutes à
égalité ; les prix sont décidés. `composer fuzz` la lance depuis le corpus sous `tests/Fuzz/corpus`.

## Le banc

`tests/Benchmark/CosplayContestBench.php` mesure, sur un concours de 5 000 inscriptions en 20 divisions : la forme
stockée relue, une inscription de plus, l'ordre tiré avec ses passages, les prix, et le décompte de 20 000 votes sur
un bulletin de 100 inscriptions. `composer bench` le lance.
