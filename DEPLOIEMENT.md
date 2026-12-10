# Mise en ligne — Optique Services

Procédure pour installer le site sur un serveur de production, puis le mettre à jour.

## 1. Prérequis du serveur

| Élément | Version / remarque |
|---|---|
| PHP | **8.4.1 ou plus** (dernière 8.4.x conseillée), extensions : `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `intl` |
| MySQL | 8.x (ou MariaDB 10.6+) |
| Composer | 2.x |
| Node.js | 20+ (uniquement pour construire le CSS/JS) |
| HTTPS | **Obligatoire** (certificat Let's Encrypt gratuit) |

La racine web du domaine doit pointer sur le dossier **`public/`**, jamais sur la racine du projet.

## 2. Préparer WhatsApp (à faire en avance : l'approbation par Meta peut prendre plusieurs jours)

1. Créer un compte **Meta Business** et une application de type *Business* sur developers.facebook.com.
2. Ajouter le produit **WhatsApp**, enregistrer le numéro du magasin et noter le **Phone number ID** → `WHATSAPP_PHONE_NUMBER_ID`.
3. Dans le **WhatsApp Manager**, créer un modèle de catégorie **Authentification**, langue **Français**, avec le bouton **« Copier le code »**. Nom conseillé : `code_connexion` → `WHATSAPP_OTP_TEMPLATE`. Attendre le statut **Approuvé**.
4. Créer un **utilisateur système** dans les paramètres Business et générer un **jeton permanent** avec la permission `whatsapp_business_messaging` → `WHATSAPP_TOKEN`. (Le jeton de test affiché sur la page de démarrage expire en 24 h.)

## 3. Première installation

```bash
git clone https://github.com/fcoulibaly56/optique-services.git
cd optique-services

composer install --no-dev --optimize-autoloader
npm ci && npm run build

cp .env.production.example .env      # puis remplir toutes les valeurs <...>
php artisan key:generate

php artisan migrate --force
php artisan storage:link
php artisan shop:create-superadmin   # premier compte (les seeders de démo sont bloqués en production)

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Droits d'écriture : l'utilisateur du serveur web (ex. `www-data`) doit pouvoir écrire dans `storage/` et `bootstrap/cache/`.

## 4. Si la base vient de l'ancienne version du site

**Faire une sauvegarde d'abord.** La migration `remove_ecommerce_fields_from_tables` supprime définitivement les colonnes de vente en ligne.

```bash
mysqldump -u <utilisateur> -p optique_services > avant-migration-$(date +%F).sql
php artisan migrate --force
php artisan prescriptions:make-private   # déplace les anciennes ordonnances vers le disque privé
```

## 5. Sauvegardes (à automatiser avec cron)

Deux choses à sauvegarder **chaque jour**, et à copier **hors du serveur** :

1. **La base MySQL** : `mysqldump`.
2. **Les ordonnances** : le dossier `storage/app/private/` (données de santé : stocker la copie de façon chiffrée).

Exemple de tâche cron quotidienne (3 h du matin) :

```cron
0 3 * * * mysqldump -u <utilisateur> -p'<mot-de-passe>' optique_services | gzip > /sauvegardes/db-$(date +\%F).sql.gz && tar czf /sauvegardes/ordonnances-$(date +\%F).tar.gz -C /chemin/vers/optique-services storage/app/private
```

Tester une **restauration** au moins une fois : une sauvegarde jamais testée n'est pas une sauvegarde.

## 6. Mettre à jour le site

```bash
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

Pendant `php artisan down`, les visiteurs voient la page « Le site est en maintenance ».

## 7. Liste de vérification avant l'ouverture

- [ ] `APP_ENV=production` et **`APP_DEBUG=false`**
- [ ] Le site répond en **https://** et le cadenas s'affiche
- [ ] `php artisan test` passe sur une copie locale de la même version
- [ ] Pages `/mentions-legales` et `/confidentialite` : plus aucun « [À compléter] » (variables `SHOP_LEGAL_*`)
- [ ] Durées de conservation des données validées (voir `config/shop.php`)
- [ ] Connexion client : un vrai code arrive sur WhatsApp
- [ ] « Mot de passe oublié » (équipe) : l'e-mail arrive et le lien fonctionne
- [ ] Prise de RDV avec une ordonnance → visible dans l'admin, fichier lisible par l'équipe uniquement
- [ ] Aucun compte `@optique.test` dans la table `users`
- [ ] Sauvegarde automatique en place **et** restauration testée
- [ ] `composer audit` ne signale plus de faille (sinon : `composer update` puis tests)
- [ ] Obligations auprès de l'**APDP** (données de santé) vérifiées
