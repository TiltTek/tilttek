<!-- phil-dev source-sha256=8b4ed42a2cd09e5ff62f58ca7ddf2715ccd8a97281947b7044a25e3ab1d907b3 -->
# Pages

Les adresses sont sous le préfixe de vos routes. Un concours qui n'est pas publié est introuvable, sauf pour son équipe.

| Adresse | Qui | Quoi |
|---|---|---|
| `/` | Tout le monde | Les concours publiés, et ceux qu'un membre organise et qui ne le sont pas encore. |
| `/contest/{contest}` | Tout le monde | Les divisions et leurs places, l'ordre de passage une fois publié, les prix une fois annoncés, et les inscriptions du membre. |
| `/contest/{contest}/enter` | Membres | L'inscription, tant qu'elle est ouverte. |
| `/contest/{contest}/entry/{entry}` | Qui l'a inscrite, équipe | La correction tant que les inscriptions sont ouvertes, en tout temps pour l'équipe ; le retrait en tout temps. |
| `/contest/{contest}/vote` | Un badge | Le vote du public, entre son ouverture et sa clôture. |
| `/contest/{contest}/jury` | Juges | Les inscriptions de leurs divisions, puis la grille de chacune. |
| `/contest/{contest}/desk` | Équipe | Les inscriptions, les juges et le fichier CSV. |
| `/contest/{contest}/settings` | Équipe | Les dates, les divisions, la publication et la suppression. |
| `/contest/{contest}/order` | Équipe | Le tirage, les changements à la main et la publication. |
| `/contest/{contest}/awards` | Équipe | Les notes, les votes et l'annonce. |

## À savoir

- Une inscription garde sa division : pour en changer, retirez-la et inscrivez-vous de nouveau, à la fin de la file.
- Qui fait l'inscription porte un des costumes. Ensuite, l'équipe ou cette personne peut changer les participants.
- Un formulaire dit quand quelqu'un d'autre a changé l'inscription ou les réglages depuis son ouverture : il ne garde
  rien, et demande de rouvrir la page.
- Seule l'équipe décoche « mineure » une fois gardé. Les photos d'une personne mineure ne sont jamais permises sans son
  tuteur.
- La personne qui fait l'inscription peut être la personne mineure. Quand elle dit qu'un tuteur accepte les photos, la
  page de l'équipe montre « À confirmer avec le tuteur » : l'équipe le vérifie auprès du tuteur, puis coche la case dans
  le formulaire de l'inscription. D'ici là, aucune photo n'est permise. L'accord est à confirmer de nouveau quand un
  participant s'ajoute, ou quand plus de gens peuvent voir les photos.
- Une inscription montée après le tirage n'est pas dans l'ordre de passage : la page compte celles qui manquent, et un
  nouveau tirage les ajoute.
- Une inscription a besoin des notes de trois juges pour gagner un prix du jury.
- Un juge lit quelles inscriptions refusent les photos, dans sa liste et sur la grille de chacune, sans la raison.
- Un juge note entre l'ouverture et la clôture du jury, et peut changer ses notes jusque-là.
- Le bulletin tient l'ordre de passage une fois publié, sinon toutes les inscriptions retenues ; de 2 à 100.
  Au-delà de 100, publiez un ordre de passage plus court, sinon il n'y a pas de vote.
- Les prix s'annoncent une fois le jury et le vote terminés. Ils restent ensuite tels quels, jusqu'à ce que l'équipe les
  reprenne.

## Le vote par code QR

Imprimez sur chaque badge l'adresse du vote suivie de son code :

```text
https://example.org/costume-contests/contest/spring/vote?badge=THE-CODE
```

La page demande le code quand l'adresse n'en a pas. Elle ne donne son adresse à aucun autre site, et le formulaire
n'envoie le code dans aucune adresse. Le journal d'accès de votre serveur web peut tout de même le garder : un code qui
ouvre le vote ne devrait rien ouvrir d'autre.
