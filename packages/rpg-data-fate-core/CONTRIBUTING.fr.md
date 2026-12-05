<!-- phil-dev source-sha256=f4146c5e88452cccdbfbc39938f5dd9daf8d62bbd4b68c9157db1b8854e08788 -->
# Contribuer

[English](CONTRIBUTING.md)

Ce paquet est l'un des paquets ouverts `tilttek/*` de Tilttek. Il est développé dans le
[monodépôt Tilttek](https://github.com/TiltTek/tilttek), qui suit les règles des paquets `phil/*` de
[Parler Haut Interagir Librement](https://github.com/parler-haut-interagir-librement) (PHIL), et son propre dépôt en est
une copie en lecture seule, scindée du monodépôt : **ouvrez les tickets et les demandes de tirage sur le monodépôt**, pas
sur le dépôt scindé.

## Signaler une erreur

Une fiche qui diffère du fichier de l'éditeur est un bogue de ce paquet. Donnez la clé de la fiche, ce qu'elle contient,
et ce que dit le fichier de l'éditeur, avec sa page ou son titre. Le fichier, son adresse et son empreinte SHA-256 sont
dans `rpg-data.json`.

Une vulnérabilité de sécurité n'est pas un rapport de bogue : suivez plutôt la [politique de sécurité](SECURITY.fr.md).

## Proposer un changement

Les fiches ne se modifient pas à la main. `system.json`, `rpg-data.json` et `ATTRIBUTION.txt` sont écrits par le script
de construction du monodépôt à partir de l'extrait du fichier de l'éditeur et du profil d'import de
`tilttek/rpg-systems` ; un changement va au script d'extraction ou au profil, puis le paquet est reconstruit et relu par
le lecteur strict de `tilttek/rpg-systems`. Une demande de tirage est fusionnée quand toutes les vérifications du
monodépôt passent.

## Licence

Le matériel de ce paquet est placé sous la licence Creative Commons Attribution 3.0 Unported (CC BY 3.0), comme le dit
son [LICENSE](LICENSE). En contribuant, vous acceptez de placer votre contribution sous la même licence.

## Code de conduite

Toute personne qui participe suit le [code de conduite](CODE_OF_CONDUCT.fr.md).
