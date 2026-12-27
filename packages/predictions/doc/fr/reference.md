<!-- phil-dev source-sha256=4d14854b3be7eed9a5b75b6a05764ef08bcfac41e02fc53768db22850168bca1 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Predictions` | Pose des questions, enregistre les choix jusqu'à l'échéance, résout, règle et annule, lit, compte les réponses après l'échéance, efface un membre |
| `Question` | Une question sur un résultat daté : ses résultats ou sa marge, son échéance, ses points, sa notation et son statut |
| `QuestionKey` | La clé qu'une application donne à une question |
| `QuestionStatus` | Ouverte, résolue ou annulée |
| `Scoring` | Par choix, par probabilité avec le score de Brier, ou sur un nombre selon sa proximité |
| `Pick` | Un résultat, une probabilité pour chaque résultat, ou un nombre |
| `Prediction` | Le choix d'un membre sur une question, avec son identifiant aléatoire |
| `PredictionId` | L'identifiant aléatoire d'une prédiction, que porte la clé de ses points |
| `Brier` | Le score de Brier en dix-millièmes, et les points qu'il rapporte |
| `Closeness` | Les points que rapporte un nombre selon son écart avec le vrai |
| `Distribution` | Combien de membres ont donné chaque réponse, à partir de l'échéance |
| `Settlement` | Ce qu'a fait le règlement : prédictions lues, récompensées, points, mouvements écrits |
| `Contract\PredictionStore` | L'endroit où les questions et les prédictions sont conservées |
| `Store\InMemoryPredictionStore` | Le magasin en mémoire, pour les tests |
| `Exception\PredictionsException` et ses quatre exceptions | [Exceptions](exceptions.md) |
