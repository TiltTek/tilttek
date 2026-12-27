<!-- phil-dev source-sha256=431f65baa29e2e65ce8dfe0590d4d6e388440d19c76c924bdc98837c2eb7ca1e -->
# Contribuer

[English](CONTRIBUTING.md)

Ce paquet est l'un des paquets ouverts `tilttek/*` de Tilttek. Il est développé dans le
[monodépôt Tilttek](https://github.com/TiltTek/tilttek), qui suit les règles des paquets `phil/*` de
[Parler Haut Interagir Librement](https://github.com/parler-haut-interagir-librement) (PHIL), et son propre dépôt en est
une copie en lecture seule, scindée du monodépôt : **ouvrez les tickets et les demandes de tirage sur le monodépôt**, pas
sur le dépôt scindé.

## Signaler une erreur

Une fiche qui diffère du document dont elle vient est un bogue de ce paquet. Donnez la clé de la fiche, ce qu'elle
contient, et ce que dit le document, avec sa section. L'adresse du document est dans `rpg-data.json`.

Une vulnérabilité de sécurité n'est pas un rapport de bogue : suivez plutôt la [politique de sécurité](SECURITY.fr.md).

## Proposer un changement

Les fiches ne se modifient pas à la main. `system.json`, `rpg-data.json` et `ATTRIBUTION.txt` sont écrits par le script
de construction du monodépôt à partir de l'extrait du document et de son profil d'import, sous `data/` ; un changement
va à l'un des deux, puis le paquet est reconstruit et relu par le lecteur strict de `tilttek/rpg-systems`. Seul le
matériel que couvre l'ORC License est repris : des règles de jeu, des nombres et les noms des règles, jamais un élément
de Reserved Material. Une demande de tirage est fusionnée quand toutes les vérifications du monodépôt passent.

## Licence

Le matériel de ce paquet est placé sous l'ORC License (ORC), comme le dit son [LICENSE](LICENSE). En contribuant, vous
acceptez de placer votre contribution sous la même licence.

## Code de conduite

Toute personne qui participe suit le [code de conduite](CODE_OF_CONDUCT.fr.md).
