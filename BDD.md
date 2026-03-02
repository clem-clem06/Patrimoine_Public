sauvegarde de la base de données patrimoine :

commande à tape pour la récuperation de la base de données :
cd C:\wamp64\www\symfony\Patrimoine
C:\wamp64\bin\mysql\mysql8.4.7\bin\mysqldump.exe --default-character-set=utf8mb4 -u root patrimoine --result-file="SavePatrimoineBDD.sql"
le chemin de mysqldump.exe avec la bonne version et la sauvegarde dans "SavePatrimoineBDD.sql"


excecute la base de données patrimoine :
cd C:\wamp64\www\symfony\Patrimoine
C:\wamp64\bin\mysql\mysql8.4.7\bin\mysql.exe --default-character-set=utf8mb4 -u root patrimoine < SavePatrimoineBDD.sql
