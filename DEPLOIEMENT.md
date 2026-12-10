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

## 2. Accès des clients (téléphone + mot de passe)

Il n'y a **pas d'inscription libre** : sinon n'importe qui pourrait créer un compte avec le numéro d'un autre client.

1. En boutique, ouvrir la **fiche client** dans l'admin, puis cliquer sur **« Créer l'accès client »**.
2. Un **mot de passe provisoire** s'affiche **une seule fois**. Le remettre au client (de vive voix ou sur papier).
3. Le client se connecte sur `/login/telephone` avec son numéro et ce mot de passe. Il doit alors **choisir son propre mot de passe**.
4. Mot de passe oublié : même bouton (**« Réinitialiser l'accès client »**). L'ancien mot de passe ne fonctionne plus.

Après 5 erreurs, la connexion est bloquée quelques minutes pour ce numéro.

> La connexion par code WhatsApp (`OtpService`, `WhatsAppSender`) est conservée dans le code mais **n'est pas utilisée**. Elle nécessiterait un compte Meta Business et un modèle d'authentification approuvé.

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
- [ ] Connexion client : créer un accès depuis une fiche, se connecter avec le mot de passe provisoire, puis le changer
- [ ] « Mot de passe oublié » (équipe) : l'e-mail arrive et le lien fonctionne
- [ ] Prise de RDV avec une ordonnance → visible dans l'admin, fichier lisible par l'équipe uniquement
- [ ] Aucun compte `@optique.test` dans la table `users`
- [ ] Sauvegarde automatique en place **et** restauration testée
- [ ] `composer audit` ne signale plus de faille (sinon : `composer update` puis tests)
- [ ] Obligations auprès de l'**APDP** (données de santé) vérifiées
