composer install
php bin/console cache:clear
php bin/console importmap:require bootstrap
composer require knplabs/knp-paginator-bundle
composer require dompdf/dompdf
composer require symfony/apache-pack
composer require twig/intl-extra


Va dans PHP > Configuration PHP > php.ini.

; Augmente la mémoire par script (met 512M ou 1G)
memory_limit = 1G

; Augmente la taille max d'un envoi global (toutes images comprises)
post_max_size = 100M

; Augmente la taille max d'un seul fichier
upload_max_filesize = 10M

; Augmente le nombre max d'un envoi global (toutes images comprises)
max_file_uploads = 50

header("Location: /symfony/Patrimoine/public/");
exit;
