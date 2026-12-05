<!-- phil-dev source-sha256=22320008c5b4378e79525dfd2bb7e16ec31b80e331028aeaf72655e27dd34c19 -->
# Contribuer

[English](CONTRIBUTING.md)

Ce paquet est l'un des paquets ouverts `tilttek/*` de Tilttek. Il est développé dans le
[monodépôt Tilttek](https://github.com/TiltTek/tilttek), qui suit les règles des paquets `phil/*` de
[Parler Haut Interagir Librement](https://github.com/parler-haut-interagir-librement) (PHIL), et son propre dépôt en est
une copie en lecture seule, scindée du monodépôt : **ouvrez les tickets et les demandes de tirage sur le monodépôt**, pas
sur le dépôt scindé.

## Signaler une erreur

Une fiche qui diffère des livres dont elle vient est un bogue de ce paquet. Donnez la clé de la fiche, ce qu'elle
contient, et ce que dit le livre, avec son titre, sa page ou son titre de section. Les livres sont nommés dans
l'attribution de `rpg-data.json`.

Une vulnérabilité de sécurité n'est pas un rapport de bogue : suivez plutôt la [politique de sécurité](SECURITY.fr.md).

## Proposer un changement

Les fiches ne se modifient pas à la main. `system.json`, `rpg-data.json` et `ATTRIBUTION.txt` sont écrits par le script
de construction du monodépôt à partir du profil d'import de `tilttek/rpg-systems` et de la notice ORC de son extrait ;
un changement va au profil, puis le paquet est reconstruit et relu par le lecteur strict de `tilttek/rpg-systems`. Seul
le matériel que couvre l'ORC License est repris : des règles de jeu, des nombres et les noms des règles, jamais un nom
propre, un univers ni un autre élément de Reserved Material. Une demande de tirage est fusionnée quand toutes les
vérifications du monodépôt passent.

## Licence

Le matériel de ce paquet est placé sous l'ORC License (ORC), comme le dit son [LICENSE](LICENSE). En contribuant, vous
acceptez de placer votre contribution sous la même licence.

## Code de conduite

Toute personne qui participe suit le [code de conduite](CODE_OF_CONDUCT.fr.md).
