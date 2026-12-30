<!-- phil-dev source-sha256=1fa490b73537d9cfabe45f83a1d8c809dd02394cd2265b662a829061dab8bc09 -->
# Tilttek

**Des bibliothèques PHP et des bundles Symfony ouverts pour les jeux et la ludification : dés, butin, générateurs
aléatoires, météo, points, niveaux, badges, quêtes, collections et échanges.**

Tilttek est un ensemble de petits paquets `tilttek/*` qui font chacun une seule chose : une bibliothèque en PHP pur, le
plus souvent accompagnée d'un bundle Symfony qui la branche à la configuration, à Doctrine, à Twig, à la console et à
Messenger. Ils suivent les règles des paquets [`phil/*`](https://github.com/parler-haut-interagir-librement/phil) de
PHIL : typés pour PHPStan à son niveau maximal et testés jusqu'à la mutation de chaque ligne de leur domaine.

Ce dépôt est le **monodépôt** où tous les paquets sont développés, testés et documentés ensemble. Chaque paquet est
ensuite copié dans son propre dépôt, en **lecture seule**, d'où Composer l'installe par Packagist.

## Paquets

### Dés et butin

| Paquet | Description |
|---|---|
| [`tilttek/dice`](https://github.com/TiltTek/dice) | La notation des dés lue, vérifiée et lancée : réserves, dés gardés et écartés, explosions, relances, succès, lancers vérifiables et rejouables. |
| [`tilttek/dice-bundle`](https://github.com/TiltTek/dice-bundle) | Des dés dans une application Symfony : limites et dés personnalisés dans la configuration, lancers rejouables dans Doctrine, macros, champ de formulaire, Twig et détail accessible d'un lancer. |
| [`tilttek/dice-skins`](https://github.com/TiltTek/dice-skins) | L'apparence des dés d'un membre (skins, couleurs, matières et dés possédés) appliquée au lanceur, ses chiffres toujours lisibles, en contraste élevé pour un spectateur qui le demande. |
| [`tilttek/dice-probability`](https://github.com/TiltTek/dice-probability) | Les probabilités exactes d'une expression de dés, en fractions : distributions, au moins et au plus, moyenne, comparaisons. |
| [`tilttek/dice-probability-bundle`](https://github.com/TiltTek/dice-probability-bundle) | Les probabilités d'une expression de dés dans Symfony : un tableau et un graphique accessibles en Twig, mis à jour pendant la saisie. |
| [`tilttek/loot-tables`](https://github.com/TiltTek/loot-tables) | Des tables de butin lancées avec n'importe quel dé, tirées d'une façon que chacun peut vérifier, dés physiques compris. |
| [`tilttek/loot-tables-bundle`](https://github.com/TiltTek/loot-tables-bundle) | Des boîtes de butin vendues dans les commandes Symfony : engagées à la commande, tirées une fois payées, dés physiques à la caisse, et la preuve de chaque tirage gardée. |
| [`tilttek/accessible-dice-bundle`](https://github.com/TiltTek/accessible-dice-bundle) | Un formulaire de dés accessible pour Symfony, avec ou sans JavaScript : grandes cibles, faces dites par libellé, forme et valeur, résultats annoncés aux lecteurs d'écran. |
| [`tilttek/secret-rolls`](https://github.com/TiltTek/secret-rolls) | Les jets cachés du meneur, engagés avant d'être faits et vérifiables par les joueurs après leur dévoilement. |
| [`tilttek/dice-jail`](https://github.com/TiltTek/dice-jail) | Les dés malchanceux mis en prison et vérifiés par un test statistique juste, expliqué simplement, qui ne déclare jamais un dé pipé sans preuve. |
| [`tilttek/dice-tower-bundle`](https://github.com/TiltTek/dice-tower-bundle) | Une tour de dés partagée par une table dans Symfony : chaque jet vu de tous, en direct et dans l'ordre, et les jets manqués relus dans le journal. |

### Générateurs

| Paquet | Description |
|---|---|
| [`tilttek/generator`](https://github.com/TiltTek/generator) | Des générateurs aléatoires écrits comme des données : listes pondérées, noms de Markov, gabarits Twig dans un bac à sable, grammaire en six langues, cartes, tables à mémoire, tirages rejouables. |
| [`tilttek/generator-bundle`](https://github.com/TiltTek/generator-bundle) | Les générateurs aléatoires dans une application Symfony : listes en YAML et JSON, tables aléatoires prêtes à tirer, commandes, Twig, contrôleur Stimulus et API de tirage sous limite de débit. |
| [`tilttek/weather`](https://github.com/TiltTek/weather) | La météo du monde de jeu : saisons et zones climatiques, conditions qui suivent la veille, températures tirées dans la plage de la saison, reproductible à partir d'une graine. |
| [`tilttek/heraldry`](https://github.com/TiltTek/heraldry) | Des armoiries tirées d'une graine, blasonnées en anglais et en français, et écrites en SVG sûr. |

### Ludification

| Paquet | Description |
|---|---|
| [`tilttek/activity`](https://github.com/TiltTek/activity) | Un journal de ce que font les membres, chaque geste noté une seule fois, avec les projections que lisent tous les autres modules. |
| [`tilttek/activity-bundle`](https://github.com/TiltTek/activity-bundle) | Le journal d'activité dans une application Symfony : tables Doctrine DBAL, projections tenues à jour en direct ou par Messenger. |
| [`tilttek/points`](https://github.com/TiltTek/points) | Des points tenus dans un grand livre en partie double : devises, règles de gain, plafonds, expiration, dépenses et transferts. |
| [`tilttek/points-bundle`](https://github.com/TiltTek/points-bundle) | Des points dans une application Symfony : règles dans la configuration, grand livre dans Doctrine DBAL, soldes et historiques. |
| [`tilttek/progression`](https://github.com/TiltTek/progression) | De l'expérience, des niveaux sur une courbe, des saisons, des paliers et des séries comptées dans le fuseau horaire du membre. |
| [`tilttek/progression-bundle`](https://github.com/TiltTek/progression-bundle) | Niveaux et séries dans une application Symfony : pistes dans la configuration, barre de progression et série dans Twig. |
| [`tilttek/play-insights-bundle`](https://github.com/TiltTek/play-insights-bundle) | Des mesures de jeu en agrégat : étapes de quête, badges par jour, abandon par niveau et dés par type, tracés par phil/reporting-bundle, sans identifiant de joueur ni de session. |
| [`tilttek/badges`](https://github.com/TiltTek/badges) | Des badges gagnés par l'activité des membres : critères, paliers, progression, badges cachés et vitrines que le membre choisit. |
| [`tilttek/badges-bundle`](https://github.com/TiltTek/badges-bundle) | Des badges dans une application Symfony : critères dans la configuration, attributions enregistrées, vitrine dans Twig, attestations Open Badges. |
| [`tilttek/quests`](https://github.com/TiltTek/quests) | Quêtes et défis : étapes lues dans l'activité, dates qui reviennent, enchaînements, quêtes d'équipe et duels. |
| [`tilttek/quests-bundle`](https://github.com/TiltTek/quests-bundle) | Des quêtes dans une application Symfony : dans la configuration ou la base de données, avec leur progression, leurs événements et leurs gabarits. |
| [`tilttek/reading-quests`](https://github.com/TiltTek/reading-quests) | Récompensez la lecture vraiment faite : quêtes et objectifs annuels comptés selon où chaque lecteur est rendu dans un livre, en pages ou en minutes, jamais selon le temps d'écran. |
| [`tilttek/reading-quests-bundle`](https://github.com/TiltTek/reading-quests-bundle) | Comptez la vraie lecture, pas le temps d'écran : la place de chaque lecteur dans un livre gardée dans Symfony, pages ou minutes comptées une fois, objectifs annuels, export et effacement. |
| [`tilttek/collections`](https://github.com/TiltTek/collections) | Objets à collectionner et séries : exemplaires et doublons, l'objet du jour, paquets tirés selon des chances publiées. |
| [`tilttek/collections-bundle`](https://github.com/TiltTek/collections-bundle) | Des collections dans une application Symfony : catalogue dans la configuration ou la base de données, exemplaires dans Doctrine DBAL, album et objet du jour dans Twig. |
| [`tilttek/exchange`](https://github.com/TiltTek/exchange) | Des récompenses achetées avec des points en deux temps, des points donnés entre membres et des objets échangés par offres et contre-offres en une seule transaction. |
| [`tilttek/exchange-bundle`](https://github.com/TiltTek/exchange-bundle) | Les échanges dans une application Symfony : récompenses réclamées, points donnés et objets échangés, gardés en base avec formulaires, garde-fous et expiration. |
| [`tilttek/bounties`](https://github.com/TiltTek/bounties) | Des primes ludiques payées d'avance en points et tenues en séquestre, réclamées et attribuées dans un délai borné ; jamais d'argent. |
| [`tilttek/friend-challenges`](https://github.com/TiltTek/friend-challenges) | Des défis entre amis ou ouverts à tous, avec un prix en points tenu en séquestre, des preuves, des juges et la modération du site. |
| [`tilttek/leaderboards`](https://github.com/TiltTek/leaderboards) | Des classements tenus à jour à partir du journal d'activité : périodes et fenêtres glissantes, départages, instantanés, ligues hebdomadaires, titres et équipes. |
| [`tilttek/leaderboards-bundle`](https://github.com/TiltTek/leaderboards-bundle) | Les classements dans Symfony : tableaux, périodes et ligues hebdomadaires en configuration, scores dans Doctrine DBAL ou Valkey tenus à jour par l'activité des membres, et classements dessinés avec un kit du UX Toolkit. |
| [`tilttek/luck-tokens`](https://github.com/TiltTek/luck-tokens) | Des jetons de chance, d'inspiration ou de destin qu'une table donne et dépense, chaque mouvement dans un registre en ajout seul. |
| [`tilttek/luck-tokens-bundle`](https://github.com/TiltTek/luck-tokens-bundle) | Les jetons de chance dans Symfony : jetons d'inspiration et de destin par table, chaque mouvement en base, avec événements, règles d'accès et effacement des membres. |
| [`tilttek/rating`](https://github.com/TiltTek/rating) | Des cotes de joueurs par jeu tirées de leurs résultats : Elo ou OpenSkill, duels, équipes et nulles, privées par défaut, et un rejeu qui redonne les mêmes valeurs. |
| [`tilttek/advent-calendar`](https://github.com/TiltTek/advent-calendar) | Un calendrier de l'Avent : une case par jour dans le fuseau du calendrier, une politique d'ouverture, chaque case ouverte une seule fois et annoncée par un événement. |
| [`tilttek/advent-calendar-bundle`](https://github.com/TiltTek/advent-calendar-bundle) | Un calendrier de l'Avent dans Symfony : calendriers en configuration ou en base, chaque case ouverte une fois, un écran qui marche sans JavaScript et une célébration. |
| [`tilttek/writing-goals`](https://github.com/TiltTek/writing-goals) | Les objectifs d'écriture d'un auteur : une cible en mots ou en pages, un plan sur une courbe, un quota du jour recalculé selon ce qui reste, aucune série comptée. |
| [`tilttek/seasonal-events`](https://github.com/TiltTek/seasonal-events) | Des saisons annuelles par règle RFC 5545, avec leurs contenus et les multiplicateurs qu'elles annoncent. |
| [`tilttek/sets`](https://github.com/TiltTek/sets) | Des ensembles versionnés à paliers et à récompenses : une brique neutre sur laquelle collections et badges se bâtissent. |
| [`tilttek/sets-bundle`](https://github.com/TiltTek/sets-bundle) | tilttek/sets dans Symfony : magasins choisis par la configuration, et complétions dont l'événement s'est perdu envoyées de nouveau par une commande ou un horaire. |
| [`tilttek/celebrations`](https://github.com/TiltTek/celebrations) | Célébrer une seule fois chaque récompense qu'un membre gagne : une boîte de réception qui rassemble les réussites de n'importe quel paquet, les regroupe et respecte la réduction des animations. |
| [`tilttek/crafting`](https://github.com/TiltTek/crafting) | Des recettes d'objets tenues comme des données : combiner ou faire évoluer des objets, par code ou par étiquette, voir ce qui manque avant de fabriquer, et fabriquer une fois par requête, tout ou rien. |
| [`tilttek/stickers`](https://github.com/TiltTek/stickers) | Des autocollants posés sur des surfaces, avec des limites par surface et par détenteur, et la modération. |
| [`tilttek/bingo`](https://github.com/TiltTek/bingo) | Un bingo aux cartes tirées d'un secret du serveur, aux cartes imprimées vérifiables, et aux victoires vérifiées sur le serveur. |
| [`tilttek/raffle`](https://github.com/TiltTek/raffle) | Des tirages au sort à une chance par participant, sans chance à vendre : la liste est figée et hachée d'abord, et chacun peut vérifier que le tirage était juste. |
| [`tilttek/quiz`](https://github.com/TiltTek/quiz) | Des jeux-questionnaires : six genres de questions, une minuterie et un bonus de vitesse, des parties à son rythme et des sessions en direct avec invités sous pseudonyme et équipes. |
| [`tilttek/game-engine`](https://github.com/TiltTek/game-engine) | Des jeux au tour par tour en journal de coups : hasard semé et engagé d'avance, annulation, instantanés et rejeu. |
| [`tilttek/game-engine-bundle`](https://github.com/TiltTek/game-engine-bundle) | Des tables de jeu dans Symfony : identifiants de siège opaques, journal en DBAL, verrou et mises à jour Mercure privées. |
| [`tilttek/table-safety`](https://github.com/TiltTek/table-safety) | Des outils de sécurité pour les jeux de table : lignes et voiles, signaux anonymes, et le crédit de chaque outil. |
| [`tilttek/table-safety-bundle`](https://github.com/TiltTek/table-safety-bundle) | La sécurité à la table dans Symfony : écrans des lignes, des voiles et des signaux, écran du meneur avec alertes en direct, anonyme par défaut. |
| [`tilttek/check-in-rewards`](https://github.com/TiltTek/check-in-rewards) | Récompenser la présence depuis la porte, jamais depuis un téléphone : les lectures à l'accueil deviennent des passeports, des critères de chaque jour, de lieux découverts et de visites hebdomadaires. |
| [`tilttek/kudos`](https://github.com/TiltTek/kudos) | Des membres qui se remercient par des messages fixes et traduits, plafonnés par jour et par membre, et jamais classés : aucun compte public, les donneurs généreux gagnent des badges. |
| [`tilttek/guilds`](https://github.com/TiltTek/guilds) | Des communautés durables de membres pour les jeux et les clubs : guildes ouvertes ou sur demande, rôles de fondateur et d'administrateur, une capacité, et un objectif de points commun atteint ensemble. |
| [`tilttek/referrals`](https://github.com/TiltTek/referrals) | Récompenser les membres qui amènent des amis, en points et jamais en argent, payés une seule fois quand le nouveau venu joue vraiment, plafonnés et protégés contre l'autoparrainage. |
| [`tilttek/predictions`](https://github.com/TiltTek/predictions) | Laisser les membres prédire l'issue d'événements datés, comme une finale, et récompenser en points les choix justes ou bien calibrés, payés une seule fois, sans mise et sans argent. |
| [`tilttek/fan-awards`](https://github.com/TiltTek/fan-awards) | Mener des prix du public par tours : mises en nomination ouvertes avec propositions libres, une demi-finale, une finale classée avec une option « aucun prix », des règles d'admissibilité, des comptes par phil/poll. |
| [`tilttek/cosplay-contest`](https://github.com/TiltTek/cosplay-contest) | Un concours de costumes : divisions, inscriptions et liste d'attente, ordre de passage tiré d'une graine, notes du jury, vote du public par badge, et les prix. |
| [`tilttek/cosplay-contest-bundle`](https://github.com/TiltTek/cosplay-contest-bundle) | Des concours de costumes dans une application Symfony : inscriptions et liste d'attente, jury, ordre de passage, vote du public par badge et prix. |

### Construction de jeux

| Paquet | Description |
|---|---|
| [`tilttek/deck-builder`](https://github.com/TiltTek/deck-builder) | Des paquets de cartes construits selon les règles déclarées d'un format : tailles, exemplaires, cartes bannies et listes taboues, chaque infraction lisible, sans catalogue d'éditeur. |
| [`tilttek/wargame-army`](https://github.com/TiltTek/wargame-army) | Des listes d'armée pour des jeux de figurines sur un moteur générique : unités, options, points et emplacements de détachement vérifiés contre un catalogue que fournit l'application. |
| [`tilttek/puzzle-builder`](https://github.com/TiltTek/puzzle-builder) | Des énigmes pour un scénario, vérifiées sur le serveur : réponses normalisées et partielles, propositions bornées, indices par paliers et graphe de déverrouillage validé. |
| [`tilttek/escape-room`](https://github.com/TiltTek/escape-room) | Des jeux d'évasion sur des énigmes enchaînées : un compte à rebours, des indices qui coûtent du temps, une console d'animation, des séances à réserver et un classement par consentement. |
| [`tilttek/escape-room-bundle`](https://github.com/TiltTek/escape-room-bundle) | Les jeux d'évasion dans Symfony : salles, réservations, console d'animation, écrans d'indices en direct, comptes à rebours qui finissent à l'heure et classement par consentement. |
| [`tilttek/cosplay-progress`](https://github.com/TiltTek/cosplay-progress) | Le journal d'un costume en cours, étape par étape : photos datées, budget et dépenses, réserve de matériaux, la convention pour laquelle il doit être prêt ; privé par défaut. |

### À la table

| Paquet | Description |
|---|---|
| [`tilttek/card-deck`](https://github.com/TiltTek/card-deck) | Des paquets de cartes pour le jeu en ligne : mélangés à partir d'une graine vérifiable, piochés, distribués et défaussés, chaque joueur ne recevant que les cartes qu'il peut voir. |
| [`tilttek/turn-clock`](https://github.com/TiltTek/turn-clock) | Une minuterie de tour pour la table : budgets par joueur, incréments Fischer ou Bronstein, délais, jours par coup, pauses, vacances et prolongation. |
| [`tilttek/spotlight`](https://github.com/TiltTek/spotlight) | Partager équitablement le temps de jeu à une table : un compte discret, pour le meneur par défaut, de qui a eu la scène et depuis quand, et de qui attend son tour. |
| [`tilttek/table-presence`](https://github.com/TiltTek/table-presence) | Qui est à une table en ligne, absent ou en pause, compté une seule fois par personne d'un onglet à l'autre, et le statut propre de la table, comme en pause. |
| [`tilttek/conditions`](https://github.com/TiltTek/conditions) | Suivre les états des personnages en jeu : combien de temps ils durent en rounds ou en temps, comment ils se cumulent et s'estompent, et ce qu'ils changent sur la fiche. |
| [`tilttek/score-sheets`](https://github.com/TiltTek/score-sheets) | Tenir les scores à partir d'une feuille déclarée par jeu comme des données : totaux, rangs et départages calculés et expliqués à chaque saisie, scores d'équipe, et une feuille vierge à imprimer. |
| [`tilttek/handouts`](https://github.com/TiltTek/handouts) | Révéler des aides de jeu à tous les joueurs ou à certains, maintenant, à un moment fixé ou sur un signal en cours de partie, et suivre quelle révision chaque joueur a vue. |
| [`tilttek/soundboard`](https://github.com/TiltTek/soundboard) | Ambiances et effets sonores pour une séance : une boucle de fond avec des sons tirés au hasard par-dessus, et des sons courts joués par qui en a le droit. |
| [`tilttek/soundboard-bundle`](https://github.com/TiltTek/soundboard-bundle) | La planche sonore d'une table dans une application Symfony : un lecteur dans chaque navigateur, avec ses propres volumes, et la télécommande du meneur de jeu, en direct par Mercure. |
| [`tilttek/token-maker`](https://github.com/TiltTek/token-maker) | Des jetons de table virtuelle faits à partir d'une image : recadrés, masqués en rond avec un anneau de couleur, exportés à la taille d'une case de la carte, et réutilisables comme modèles. |
| [`tilttek/session-prep`](https://github.com/TiltTek/session-prep) | Préparer une séance de jeu : scènes, secrets et leurs indices, PNJ, lieux, notes et liste de contrôle, avec ce que la table révèle noté et les restes reportés. |
| [`tilttek/gm-tips`](https://github.com/TiltTek/gm-tips) | De courts conseils pour les meneurs de jeu, choisis selon la situation du moment, comme un joueur discret ou un combat qui traîne, et écrits avec leurs sources citées. |
| [`tilttek/session-scheduler`](https://github.com/TiltTek/session-scheduler) | Garder le cap sur les séances d'une campagne : dates récurrentes planifiées par lots, absences avec préavis, reports, meneurs remplaçants et rappels. |
| [`tilttek/play-log-bundle`](https://github.com/TiltTek/play-log-bundle) | Un carnet de parties dans une application Symfony : les membres notent leurs parties avec scores et gagnants, confirment les places qu'on leur donne, et lisent leurs statistiques et celles de leurs groupes. |
| [`tilttek/game-night-bundle`](https://github.com/TiltTek/game-night-bundle) | Des soirées de jeux dans une application Symfony : les membres s'inscrivent avec un invité, attendent une place, choisissent une table et votent pour les jeux que leurs animateurs prévoient. |
| [`tilttek/session-scheduler-bundle`](https://github.com/TiltTek/session-scheduler-bundle) | Les séances d'une campagne dans une application Symfony : dates récurrentes, présences et absences, maîtres de jeu remplaçants, rappels et un calendrier iCalendar par personne. |
| [`tilttek/legacy-campaign`](https://github.com/TiltTek/legacy-campaign) | Des campagnes à héritage pour les jeux de table : éléments débloqués ou détruits pour de bon, enveloppes scellées ouvertes par les événements, et journal de chaque changement permanent. |
| [`tilttek/west-marches`](https://github.com/TiltTek/west-marches) | Des campagnes ouvertes menées par plusieurs meneurs : sorties proposées par les joueurs, groupes changeants, compte rendu obligatoire et carte commune qui se découvre. |
| [`tilttek/mini-games`](https://github.com/TiltTek/mini-games) | De petits jeux joués seul, avec un jeu du jour que tous partagent, des résultats partagés sans divulgâcher et aucune série qui punit un jour manqué. |
| [`tilttek/tournament`](https://github.com/TiltTek/tournament) | Mener des tournois en rondes suisses, en poules ou à élimination, avec des appariements justes, des joueurs qui abandonnent et des départages déclarés dans l'ordre. |
| [`tilttek/math-trade`](https://github.com/TiltTek/math-trade) | Des échanges mathématiques de jeux : à partir des offres de chacun et de ses souhaits classés, trouver le plus d'échanges en boucles, chacun donne un jeu et en reçoit un, reproductible à partir d'une graine. |
| [`tilttek/tavern-games`](https://github.com/TiltTek/tavern-games) | Des jeux de dés et de cartes classiques pour une table de taverne en ligne, tour par tour : dés et mélanges justes, chaque joueur ne recevant que ses propres cartes. |
| [`tilttek/campaign-stats`](https://github.com/TiltTek/campaign-stats) | L'histoire d'une campagne en chiffres : séances tenues et annulées, heures jouées, présences, étapes et dés de la table, lus là où la campagne est gardée, jamais stockés deux fois. |
| [`tilttek/pbp`](https://github.com/TiltTek/pbp) | Le jeu par messages pour les jeux de table : fils de scène sur invitation, messages en et hors personnage, chuchotements, dés lancés à l'envoi, tours, rythme et absences. |

### Jeux de rôle

| Paquet | Description |
|---|---|
| [`tilttek/rpg-systems`](https://github.com/TiltTek/rpg-systems) | Décrire une seule fois un système de jeu de rôle pour que chaque outil le lise : attributs, jets, termes, traductions, et la source et la licence de chaque fiche. |
| [`tilttek/rpg-data-srd-5.1`](https://github.com/TiltTek/rpg-data-srd-5.1) | Afficher les règles 5e du SRD 5.1 dans votre application sans les retaper : vérifiées sur le PDF officiel, chaque fiche avec le crédit CC BY 4.0 qu'elle exige. |
| [`tilttek/rpg-data-srd-5.2`](https://github.com/TiltTek/rpg-data-srd-5.2) | Afficher les règles 5e du SRD 5.2.1 dans votre application sans les retaper : vérifiées sur le PDF officiel, chaque fiche avec le crédit CC BY 4.0 qu'elle exige. |
| [`tilttek/rpg-data-fate-core`](https://github.com/TiltTek/rpg-data-fate-core) | Afficher les règles de Fate Core et de Fate Accelerated dans votre application sans les retaper : vérifiées sur le SRD officiel, chacune avec le crédit CC BY 3.0 qu'elle exige. |
| [`tilttek/rpg-data-pf2e`](https://github.com/TiltTek/rpg-data-pf2e) | Employer les jets, les règles optionnelles, les DD et les budgets de rencontre de Pathfinder 2e dans votre application sans les retaper, avec la mention de la licence ORC qu'ils exigent. |
| [`tilttek/rpg-data-24xx`](https://github.com/TiltTek/rpg-data-24xx) | Employer les compétences, les dés, l'équipement et les résultats de 24XX dans votre application sans les retaper, avec le crédit qu'ils exigent. |
| [`tilttek/rpg-data-boundless`](https://github.com/TiltTek/rpg-data-boundless) | Employer les attributs, les réserves de dés, les ennemis et les tables aléatoires de Boundless dans votre application sans les retaper, avec la mention de la licence ORC qu'ils exigent. |
| [`tilttek/rpg-data-breathless`](https://github.com/TiltTek/rpg-data-breathless) | Employer les compétences, les dés dégressifs, les résultats de fouille et les tables aléatoires de Breathless dans votre application sans les retaper, avec la mention de la licence ORC qu'ils exigent. |
| [`tilttek/rpg-data-charge`](https://github.com/TiltTek/rpg-data-charge) | Employer les actions, les réserves de dés, les conséquences et les horloges de Charge dans votre application sans les retaper, avec les crédits qu'ils exigent. |
| [`tilttek/rpg-data-basic-roleplaying`](https://github.com/TiltTek/rpg-data-basic-roleplaying) | Employer les caractéristiques, les compétences, les professions, les pouvoirs et les armures de Basic Roleplaying dans votre application sans les retaper, avec la mention de la licence ORC qu'ils exigent. |
| [`tilttek/rpg-data-dungeon-world`](https://github.com/TiltTek/rpg-data-dungeon-world) | Employer les classes, les actions, les sorts, l'équipement et les monstres de Dungeon World dans votre application sans les retaper, avec les crédits qu'ils exigent. |
| [`tilttek/rpg-data-firelights`](https://github.com/TiltTek/rpg-data-firelights) | Employer les approches, les actions, les Curses et la valeur des cartes de Firelights dans votre application sans les retaper, avec le crédit qu'ils exigent. |
| [`tilttek/reference-tables`](https://github.com/TiltTek/reference-tables) | Consulter les tables de référence d'un système de jeu en cours de partie, par clé ou par plage, ou les tirer avec leur dé ; chaque table garde sa source, sa licence et sa page. |
| [`tilttek/gm-screen`](https://github.com/TiltTek/gm-screen) | Tenir un écran du meneur pour chaque campagne : panneaux de règles, tables de référence, états et notes, dans l'ordre où le meneur les place. |
| [`tilttek/rules-lookup`](https://github.com/TiltTek/rules-lookup) | Chercher dans les règles d'un système de jeu, SRD compris, dans la langue du lecteur : chaque résultat montre la source et la licence dont il vient. |
| [`tilttek/flashcards`](https://github.com/TiltTek/flashcards) | Apprenez par cœur les règles et les tables d'un système de jeu : des cartes de révision tirées de ses règles et de ses tables de référence, montrées de nouveau par répétition espacée. |
| [`tilttek/random-character`](https://github.com/TiltTek/random-character) | Tirer un personnage prêt à jouer selon les règles de création qu'un système de jeu déclare : attributs dans leurs bornes, noms et traits tirés de tables, rejouable à partir d'une graine. |
| [`tilttek/random-character-bundle`](https://github.com/TiltTek/random-character-bundle) | Un bouton « tire-moi un personnage » pour Symfony : règles de création chargées et vérifiées, personnages partagés par leur graine. |
| [`tilttek/character-sheet`](https://github.com/TiltTek/character-sheet) | Tenir une fiche de personnage qui connaît son système de jeu : attributs dans ses bornes, valeurs calculées par des formules bornées, équipement, charges, champs de campagne. |
| [`tilttek/character-retirement`](https://github.com/TiltTek/character-retirement) | Faire le deuil d'un personnage retiré, mort ou disparu : sa fiche figée telle qu'elle était, une cause, l'épitaphe du joueur, un mémorial de campagne, et un chemin de retour. |
| [`tilttek/encounter`](https://github.com/TiltTek/encounter) | Préparer des rencontres équilibrées selon les règles de difficulté que déclare chaque système de jeu, puis confier les combattants à n'importe quel suivi d'initiative. |
| [`tilttek/initiative-cards`](https://github.com/TiltTek/initiative-cards) | L'ordre des tours distribué à partir d'un paquet de cartes à chaque round : combattants cachés, vaincus estompés et sautés, joueurs qui terminent eux-mêmes leur tour et désignent qui joue ensuite. |
| [`tilttek/party`](https://github.com/TiltTek/party) | Suivre qui fait partie d'un groupe de campagne, la bourse, le butin et les notes qu'il partage, et quels rôles de son système de jeu manquent au groupe ou s'y bousculent. |
| [`tilttek/inventory`](https://github.com/TiltTek/inventory) | Suivre ce que portent les personnages et les groupes en jeu : quantités d'objets, contenants, qui tient quoi, poids ou emplacements selon les règles du système, et un journal des changements. |
| [`tilttek/downtime`](https://github.com/TiltTek/downtime) | Suivre ce que font les personnages entre les séances : activités que déclare le système de jeu, avec leurs jours, leurs coûts et leurs résultats, dans un journal par personnage. |
| [`tilttek/factions`](https://github.com/TiltTek/factions) | Suivre où en sont le groupe et chaque personnage avec les factions d'une campagne : paliers nommés, rangs, relations entre factions, chaque changement avec sa raison. |
| [`tilttek/player-knowledge`](https://github.com/TiltTek/player-knowledge) | Garder des secrets loin des joueurs dont les personnages ne les ont jamais appris : révélés à un, à certains ou à tous, datés, partagés en jeu, à part de ce que savent les joueurs. |
| [`tilttek/relationships`](https://github.com/TiltTek/relationships) | Des liens datés entre personnages et PNJ, orientés ou réciproques, chaque changement gardé, explorés en un graphe qui cache ce qu'un lecteur n'a jamais appris. |
| [`tilttek/polyglot`](https://github.com/TiltTek/polyglot) | Montrer à chaque joueur seulement les mots que comprend son personnage : langues, écritures, compréhension partielle, et des mots masqués qui n'atteignent jamais la page. |
| [`tilttek/campaign-wiki`](https://github.com/TiltTek/campaign-wiki) | Gardez le monde d'une campagne dans un seul wiki : des pages liées en tapant leur nom, des secrets du maître de jeu cachés par bloc jusqu'à leur révélation, lu comme chaque joueur le voit. |
| [`tilttek/journal`](https://github.com/TiltTek/journal) | Gardez l'histoire d'une campagne dans un seul journal : résumés de séance rédigés à partir du jeu, journaux de personnage et solo, secrets cachés par bloc, lus selon ce que chaque joueur peut voir. |
| [`tilttek/journal-bundle`](https://github.com/TiltTek/journal-bundle) | Conservez le journal d'une campagne en sûreté dans Symfony : entrées et blocs enregistrés sous version, évènements émis, entrées d'un joueur exportées et effacées sur demande. |
| [`tilttek/table-rules`](https://github.com/TiltTek/table-rules) | Tenir les règles maison d'une table versionnées, acceptées par chaque joueur et acceptées de nouveau quand elles changent, avec ce qui a changé d'une version à l'autre ; neutre quant au système. |
| [`tilttek/homebrew-hub`](https://github.com/TiltTek/homebrew-hub) | Partager des règles maison entre tables : versions publiées sous une licence choisie, remix crédités, recommandations, et adoptions qui montrent ce que change chaque version. |
| [`tilttek/player-handbook`](https://github.com/TiltTek/player-handbook) | Assemblez le manuel du joueur d'une campagne à partir de ses règles maison, des pages d'univers révélées et des options de personnage, versionné pour que chaque joueur voie ce qui a changé. |
| [`tilttek/grid`](https://github.com/TiltTek/grid) | Mesurer, aimanter et aligner exactement les cartes de jeu : grilles carrées, hexagonales et isométriques avec coordonnées, distances, lignes de vue et zones d'effet, sans nombres flottants. |
| [`tilttek/hexcrawl`](https://github.com/TiltTek/hexcrawl) | Générer le pays d'une exploration à hexagones à partir d'un germe : relief, niveau de la mer et rivières, avec les montées et les traversées de rivière de chaque trajet. |
| [`tilttek/larp-rules-quiz`](https://github.com/TiltTek/larp-rules-quiz) | Assurez-vous que chaque joueur connaît les règles avant sa première partie de GN : un questionnaire tiré qui explique chaque règle, des questions de sécurité obligatoires et des reprises illimitées. |
| [`tilttek/larp-crafting`](https://github.com/TiltTek/larp-crafting) | Faire vivre l'artisanat d'un GN : compétences, ateliers et minutes de jeu pour chaque recette, ingrédients pris au départ, cartes d'objet signées que l'équipe peut vérifier. |
| [`tilttek/larp-economy`](https://github.com/TiltTek/larp-economy) | Tenir les pièces d'un GN dans un grand livre en partie double où chaque pièce se retrace, et récompenser en points de personnage les objets que les joueurs apportent. |
| [`tilttek/larp-timeline`](https://github.com/TiltTek/larp-timeline) | Dater les événements du monde d'un GN au jour près ou seulement au siècle, distinguer une fin ouverte d'une fin inconnue, et révéler chaque entrée à ses joueurs à une heure fixée. |
| [`tilttek/larp-checkin`](https://github.com/TiltTek/larp-checkin) | Accueillir les joueurs d'un GN aux portes de phil/checkin-bundle : des règles d'entrée comme la décharge et le quiz des règles, qui est encore sur le terrain, et de l'expérience pour tous ceux qui sont venus. |
| [`tilttek/larp-characters`](https://github.com/TiltTek/larp-characters) | Fiches de personnages de GN dont chaque jeu déclare les champs, assemblées avec leurs intrigues et imprimées en lot ; régimes et sécurité pour l'équipe seulement ; CV de GNiste. |
| [`tilttek/travel`](https://github.com/TiltTek/travel) | Planifiez des voyages par étapes : allure, fatigue, rations, coût du terrain selon le transport, aléas tirés d'une graine qui les rejoue, temps fictif gardé à part du temps réel. |
| [`tilttek/in-character-mail`](https://github.com/TiltTek/in-character-mail) | Du courrier en personnage entre les séances : des lettres qui prennent des jours de campagne à arriver, scellées ou chiffrées, interceptées ou perdues, lues par le meneur. |

### Collections de jeux et soirées de jeux

| Paquet | Description |
|---|---|
| [`tilttek/game-catalog`](https://github.com/TiltTek/game-catalog) | Tenir un seul catalogue de jeux de société et de jeux de rôle : identifiants de bases ouvertes, errata, corrections des membres tenues à part, et collections importées par fichier. |
| [`tilttek/game-shelf`](https://github.com/TiltTek/game-shelf) | Savoir quels jeux chaque membre possède, échange et désire : exemplaires avec leurs statuts, une liste de souhaits dans son propre ordre, notes privées, import de collection et export CSV. |
| [`tilttek/game-shelf-bundle`](https://github.com/TiltTek/game-shelf-bundle) | Des ludothèques dans une application Symfony : les membres listent les jeux qu'ils possèdent, échangent et souhaitent, importent leur collection et choisissent qui la voit. |
| [`tilttek/play-log`](https://github.com/TiltTek/play-log) | Noter qui a joué à quel jeu, quand, combien de temps, avec scores et gagnants ; les joueurs restent anonymes jusqu'à ce qu'ils confirment, et des statistiques par membre ou par groupe. |
| [`tilttek/looking-for-group`](https://github.com/TiltTek/looking-for-group) | Les valeurs de la recherche de groupe : annonces de tables et de joueurs par système, langue et lieu ou en ligne, avec places, outils de sécurité et disponibilités hebdomadaires comparées d'un fuseau à l'autre. |
| [`tilttek/looking-for-group-bundle`](https://github.com/TiltTek/looking-for-group-bundle) | Recherche de groupe dans une application Symfony : annonces et recherches de tables sur matchmaking-bundle, avec leurs détails et les messages de candidature gardés dans des tables Doctrine DBAL. |
| [`tilttek/game-night`](https://github.com/TiltTek/game-night) | Mener les soirées de jeux d'un club ou d'une boutique : tables et places, inscriptions avec un invité et une liste d'attente, jeux choisis selon les joueurs et le temps, un vote. |
| [`tilttek/murder-mystery`](https://github.com/TiltTek/murder-mystery) | Les soirées de meurtre et mystère : rôles distribués selon les souhaits des invités, livrets ouverts tour par tour, indices remis au signal, puis accusations et dénouement. |
| [`tilttek/minis-tracker`](https://github.com/TiltTek/minis-tracker) | Des figurines, de la boîte à l'étagère : achetées, montées, sous-couchées, peintes et soclées, avec des photos de chaque étape et la pile montrée comme un progrès. |
| [`tilttek/paint-recipes`](https://github.com/TiltTek/paint-recipes) | Des recettes de peinture de figurines en étapes typées : chaque peinture avec les variantes dont l'auteur se porte garant, des photos créditées et ce qui manque sur l'étagère. |

### Calendriers

| Paquet | Description |
|---|---|
| [`tilttek/geek-dates`](https://github.com/TiltTek/geek-dates) | Montrer les journées de la culture geek à la bonne date chaque année : des règles comme « dernier vendredi de juillet », chacune avec sa source, sa communauté et le jour où elle a été vérifiée. |
| [`tilttek/rpg-calendar-events`](https://github.com/TiltTek/rpg-calendar-events) | Montrer les événements de la communauté du jeu de rôle à la bonne date chaque année, et le rang du jour dans un mois de thèmes quotidiens : des règles avec leur source, prêtes pour les quêtes. |
| [`tilttek/fantasy-calendar`](https://github.com/TiltTek/fantasy-calendar) | Garder le temps d'un monde imaginaire : ses propres mois, semaines, années bissextiles, lunes, ères et saisons, calendriers liés, âges, rappels et une date qui avance. |

Chaque paquet est en `0.x` : son API peut encore changer d'une version mineure à l'autre, comme le note son CHANGELOG.

## Installer un paquet

Demandez le paquet voulu ; un bundle amène sa bibliothèque avec lui :

```sh
composer require tilttek/points-bundle
```

Le README et le dossier `doc/` de chaque paquet disent ce qu'il exige, comment le configurer et ce qu'il laisse à
l'application.

## Organisation

- `packages/<nom>/` : un paquet par dossier, installable seul, avec son `composer.json`, son README en anglais et en
  français, son CHANGELOG, sa licence, sa documentation dans `doc/` (miroir français dans `doc/fr/`) et ses tests.
- `data/` : les extraits des sources ouvertes et les scripts qui en construisent les paquets de données
  `tilttek/rpg-data-*`, comme l'explique [son README](data/README.fr.md) ; rien n'en est scindé.
- La racine les relie par un dépôt Composer `path` et porte l'outillage de qualité commun, qui vient de
  [`phil/dev-tools`](https://github.com/parler-haut-interagir-librement/dev-tools).

## Contribuer

Les tickets et les demandes de fusion vont dans **ce dépôt**, jamais dans les dépôts copiés, que chaque copie écrase.
Lisez le [guide de contribution](CONTRIBUTING.md) et le [code de conduite](CODE_OF_CONDUCT.md). Signalez une
vulnérabilité en privé, comme l'explique la [politique de sécurité](SECURITY.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. Voir [LICENSE](LICENSE). Chaque
paquet porte son propre fichier de licence.
