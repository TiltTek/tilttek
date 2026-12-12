<!-- phil-dev source-sha256=6dd2198dcb5c8f9f4ef49fff9c7976c9c252f7e8cf8304b684dfdb32f29676b5 -->
# Effacement

`Quests::export($member)` lit ce que les quêtes gardent d'un membre : ses contributions, ses inscriptions, les quêtes
qu'il a accomplies lui-même, ses duels et ses invitations.

`Quests::erase($member)` supprime tout cela, et retourne un `Erasure` avec le décompte de chacun :

- **les contributions du membre** : la progression d'une équipe ou de la communauté recule de ce que son activité a
  apporté ;
- **ses inscriptions**, sous n'importe quelle équipe ;
- **les quêtes qu'il a accomplies lui-même**, y compris les duels gagnés ;
- **ses duels**, comme auteur du défi ou comme membre défié : le duel de l'autre côté disparaît avec eux ;
- **ses invitations** aux quêtes d'équipe qui démarrent ensemble : un rassemblement qu'il menait attend les autres
  réponses, sans meneur pour le démarrer plus tôt.

Ce qu'une équipe ou la communauté a accompli reste dans le journal des quêtes accomplies : cela n'appartient pas au
membre, et les récompenses ont été données. Le journal d'activité est effacé par `tilttek/activity`.
