<!-- phil-dev source-sha256=b7eceb863566ee6e04f9a0c46a1307fc88aa3a9a7d5bd001647006b1362361eb -->
# Accessibilité

Ce que le formulaire fait, par défaut, pour chaque façon de l'utiliser.

## Lecteurs d'écran

- Chaque dé est un choix de bouton radio dans un ensemble de champs avec une légende, lu avec son libellé : « 6-sided
  die », ou le nom d'un dé personnalisé.
- Chaque face d'un dé personnalisé est décrite par des mots — « Heads: a circle, worth 1 » — et la liste des faces est
  la description du choix. Une face n'est jamais dite par sa couleur seule : `tilttek/dice` refuse une face qui a une
  couleur sans forme ni image, et la description dit la forme.
- Le nombre de dés et le modificateur sont des champs numériques étiquetés ; les boutons de chaque côté du nombre ont
  leur propre libellé, « One fewer » et « One more », et nomment le champ qu'ils changent.
- L'expression que fait le choix est un `output` lié à ses champs.
- Un résultat est annoncé dans une région `status`, `aria-live="polite"` et atomique : après ce que le lecteur d'écran
  est en train de dire, en une phrase entière. La région est vidée, puis écrite, afin que deux résultats égaux soient
  tous deux annoncés. Le jet dont le formulaire a été répondu est annoncé au chargement de la page, et chaque jet d'une
  tour de dés de la page à mesure qu'il tombe. `politeness: assertive` annonce tout de suite.
- Les jets qui tombent en moins d'un dixième de seconde sont écrits ensemble, dans l'ordre, et lus en une seule annonce.

## Claviers et pointeurs

- Tout est un contrôle natif, dans l'ordre où on le lit : les dés par les flèches d'un groupe de boutons radio, les
  champs, les boutons, la case et le lancer.
- Chaque cible fait au moins 48 sur 48 pixels, au-delà des 24 pixels de WCAG 2.2 et des 44 de son niveau amélioré ; le
  focus est souligné d'un contour.

## Mouvement et son

- Le lancer ne bouge que sous `prefers-reduced-motion: no-preference` ; pour un spectateur qui a demandé un mouvement
  réduit, rien ne bouge.
- Rien n'est lu à voix haute par défaut. Une case, décochée, permet au spectateur d'entendre chaque résultat par la
  synthèse vocale du navigateur, dans la langue du formulaire. Les résultats sont dits l'un après l'autre ; décocher la
  case les arrête. Un navigateur sans synthèse vocale ne montre pas la case.

## Sans son script

Le formulaire envoie le choix, et le serveur construit et lance son expression : il lance de la même façon sans son
script. Le résultat dont il est répondu est dans la région dynamique de la page. Les deux boutons du nombre,
l'expression et la case restent cachés jusqu'au démarrage du script.
