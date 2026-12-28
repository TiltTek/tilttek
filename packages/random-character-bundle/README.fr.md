<!-- phil-dev source-sha256=b9a43960549ed33248bf5571850327ba6c37efb36b5778251abbdd1d7ab700d6 -->
# Tilttek Random Character Bundle

[English](README.md)

**Un bouton « tire-moi un personnage » pour Symfony : des règles de création chargées et vérifiées, des personnages
partagés par leur graine.**

tilttek/random-character-bundle apporte `tilttek/random-character` à une application Symfony. La librairie lit les
règles de création et tire les personnages. Le bundle charge les règles de vos fichiers, les relie à vos systèmes de jeu
et à vos générateurs, et ajoute le bouton et la page du personnage. Une application sans Symfony emploie la librairie
seule.

- **Un personnage a une adresse.** Ouverte de nouveau ou partagée, elle donne le même personnage, tant que les règles et
  les tables restent les mêmes.
- **Rien n'est gardé.** Il n'y a aucune table à créer : un personnage devient une fiche dans votre application
  seulement, quand vous dites qui peut en créer une.
- **Les règles sont vérifiées.** Une commande liste ce qui ne va pas dans chaque document, avant qu'un joueur ne le
  trouve.
- **Les points restants sont dits.** Quand des valeurs s'achètent avec des points, la page dit combien aucun pas n'a pu
  dépenser.
- **Les sources sont affichées** avec le personnage : la licence d'une table le demande souvent.
- **Sans JavaScript**, en français et en anglais.

## État

| Partie | État |
|---|---|
| Les règles lues de fichiers et gardées dans le cache | Écrit ; ses tests n'ont pas encore été lancés |
| Le tirage comme service, sur les systèmes et les générateurs de l'application | Écrit ; ses tests n'ont pas encore été lancés |
| La page, le bouton et son composant Twig | Écrit ; ses tests n'ont pas encore été lancés |
| La fiche d'un personnage, par le port `CharacterTaker` | Écrit ; ses tests n'ont pas encore été lancés |
| La commande qui vérifie les règles | Écrit ; ses tests n'ont pas encore été lancés |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Les exigences, les systèmes, les routes et les paquets facultatifs. |
| [Configuration](doc/fr/configuration.md) | Chaque option, avec un exemple. |
| [Pages](doc/fr/pages.md) | Le bouton, l'adresse d'un personnage, les libellés, les limites et les refus. |
| [Commandes](doc/fr/commands.md) | La vérification des règles de création. |
| [Points d'extension](doc/fr/extension-points.md) | Le port, les services et l'événement. |
| [Tests](doc/fr/testing.md) | Les tests du paquet, et ceux de vos services. |

## Démarrage rapide

```yaml
# config/packages/tilttek_random_character.yaml
tilttek_random_character:
    rules: ['%kernel.project_dir%/config/characters']
    pages: { enabled: true }
```

```yaml
# config/routes/tilttek_random_character.yaml
tilttek_random_character:
    resource: '@TilttekRandomCharacterBundle/config/routes.php'
    prefix: /characters/random
```

```yaml
# config/characters/lanterns.yaml
format: tilttek-random-character/1
system: lanterns
rules:
  - key: lanterns.wanderer
    stats: { method: rolled-array, roll: 1d4+1, attributes: [grit, wits, glow] }
    fields:
      - { key: name, generator: lanterns.name }
```

L'application donne les systèmes de jeu sous forme d'un service : l'[installation](doc/fr/installation.md#les-systèmes-de-jeu)
montre comment.

## Exigences

PHP 8.5 ou plus récent, et Symfony 8.2 ou plus récent.

## Contribuer

Les contributions sont bienvenues sur le monodépôt de PHIL : lisez le [guide de contribution](CONTRIBUTING.fr.md) et le
[code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la [politique de
sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, faisant affaire sous le nom Le Gnome Archiviste ; un projet Tilttek. Voir [LICENSE](LICENSE).
