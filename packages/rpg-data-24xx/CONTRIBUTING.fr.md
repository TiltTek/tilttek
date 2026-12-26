<!-- phil-dev source-sha256=b114940190a4247cf4f2a94170bd8b6d10297f4290d2e72ff378989fd7acf898 -->
# Contribuer

[English](CONTRIBUTING.md)

Ce paquet est l'un des paquets ouverts `tilttek/*` de Tilttek. Il est développé dans le
[monodépôt Tilttek](https://github.com/TiltTek/tilttek), qui suit les règles des paquets `phil/*` de
[Parler Haut Interagir Librement](https://github.com/parler-haut-interagir-librement) (PHIL), et son propre dépôt en est
une copie en lecture seule, scindée du monodépôt : **ouvrez les tickets et les demandes de tirage sur le monodépôt**, pas
sur le dépôt scindé.

## Signaler une erreur

Une fiche qui diffère du fichier dont elle vient est un bogue de ce paquet. Donnez la clé de la fiche, ce qu'elle
contient, et ce que dit le fichier, avec sa section. L'adresse et l'empreinte du fichier sont dans `rpg-data.json`.

Une vulnérabilité de sécurité n'est pas un rapport de bogue : suivez plutôt la [politique de sécurité](SECURITY.fr.md).

## Proposer un changement

Les fiches ne se modifient pas à la main. `system.json`, `rpg-data.json` et `ATTRIBUTION.txt` sont écrits par le script
de construction du monodépôt à partir de l'extrait du fichier et de son profil d'import, sous `data/` ; un changement
va à l'un des deux, puis le paquet est reconstruit et relu par le lecteur strict de `tilttek/rpg-systems`. Une demande
de tirage est fusionnée quand toutes les vérifications du monodépôt passent.

## Licence

Le matériel de ce paquet est placé sous la licence Creative Commons Attribution 4.0 International (CC BY 4.0), comme le
dit son [LICENSE](LICENSE). En contribuant, vous acceptez de placer votre contribution sous la même licence.

## Code de conduite

Toute personne qui participe suit le [code de conduite](CODE_OF_CONDUCT.fr.md).
