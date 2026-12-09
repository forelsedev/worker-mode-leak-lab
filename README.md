# Fuites d'état en mode worker : une démo Symfony 8.2 + FrankenPHP

En mode worker, FrankenPHP garde l'application en mémoire entre les requêtes.
C'est ce qui le rend rapide, et c'est aussi ce qui fait qu'un service partagé
qui garde un état « pour la durée de la requête » le garde en réalité pour la
durée du worker.

Ce dépôt contient une petite boutique avec **10 problèmes volontaires** et
**2 cas corrects**, pour :

1. voir les fuites en vrai (même code, même scénario, en mode worker et en mode classique) ;
2. voir ce que [igor-php](https://github.com/igor-php/igor-php) (linter statique pour les workers FrankenPHP) détecte.

## Les cas

| # | Fichier | Problème | Visible en worker ? | Igor 0.12.0 |
|---|---|---|---|---|
| 1 | `Service/CurrentCustomer` + `EventListener/CustomerListener` | client courant stocké dans une propriété, rempli seulement si l'en-tête est présent | **oui** : l'anonyme est vu comme Alice | ✅ HIGH (×2) |
| 2 | `Service/PriceCatalog` | cache mémoire dont la clé oublie le client | **oui** : la remise VIP d'Alice est servie à tout le monde | ✅ mais INFO (« cache à clé, vérifiez la clé ») |
| 3 | `Service/RequestCounter` | compteur `++$this->count` | **oui** : 1, 2, 3… | ✅ INFO, HIGH si injecté par constructeur (voir plus bas) |
| 4 | `Service/LocaleContext` | propriété `static` | **oui** : la langue d'Alice reste | ✅ INFO |
| 5 | `Service/TaxRates` | variable `static` locale (chargement paresseux, sans danger ici) | non (taux fixes) | ✅ signalé : faux positif assumé, à marquer `#[WorkerSafe]` |
| 6 | `MessageHandler/OrderPlacedHandler` | handler Messenger qui « déduplique » en mémoire | **oui** : la commande 42 rejouée n'envoie plus de mail | ✅ INFO |
| 7 | `Service/AuditTrail` | `ResetInterface` à moitié : `reset()` oublie `$actor` | **oui** : l'anonyme est audité « par alice » | ✅ WARN, propriété `actor` nommée |
| 8 | `Service/NotificationQueue` | état caché dans un `ArrayObject` (appel de méthode, pas d'affectation) | **oui** : la file grossit | ✅ HIGH |
| 9 | `Service/Memoizes` (trait) + `ShippingQuote` | état dans un trait | **oui** : « livraison offerte pour alice » chez Bob | ✅ INFO (signalé sur le trait) |
| 10 | `Service/DebugFlag` | lecture directe de `$_SERVER` | non : FrankenPHP remplit les superglobales à chaque requête | ✅ WARN (bonne pratique) |
| ✔ | `Service/GreetingService` | sans état, relit la requête via `RequestStack` | correct | ✅ rien |
| ✔ | `Service/CartBuffer` | `ResetInterface` complète (autoconfigurée `kernel.reset`) | correct | ✅ rien |

## Lancer la démo

```bash
composer install
docker compose up -d          # worker sur :8080, classique sur :8081
# port déjà pris ? WORKER_PORT=8090 CLASSIC_PORT=8091 docker compose up -d
# puis : bin/scenario.sh http://localhost:8090
# mode dev par défaut ; après une modif du code : docker compose restart worker
# mode prod : APP_ENV=prod APP_DEBUG=0 docker compose up -d
bin/scenario.sh               # mode worker
bin/scenario.sh http://localhost:8081   # mode classique
```

Le scénario : Alice (VIP, anglophone), puis un visiteur anonyme, puis Bob, puis
trois commandes (42, 43, puis 42 rejouée après un échec de paiement).

### Sortie réelle, mode worker

```
### 1) Alice (client VIP, anglophone)
{
    "client (CurrentCustomer)": "alice",
    "salutation (GreetingService, correct)": "Bonjour alice",
    "prix TSHIRT (PriceCatalog)": 80,
    "requêtes vues (RequestCounter)": 1,
    "langue (LocaleContext static)": "en",
    "TVA FR (TaxRates static locale)": 0.2,
    "audit (AuditTrail reset incomplet)": [
        "consultation par alice"
    ],
    "notifications en attente (NotificationQueue)": 1,
    "livraison 33000 (ShippingQuote\/trait)": "livraison offerte pour alice",
    "debug (superglobale)": true,
    "panier (CartBuffer, correct)": 80
}
### 2) Visiteur anonyme, sans aucun en-tête
{
    "client (CurrentCustomer)": "alice",
    "salutation (GreetingService, correct)": "Bonjour visiteur",
    "prix TSHIRT (PriceCatalog)": 80,
    "requêtes vues (RequestCounter)": 2,
    "langue (LocaleContext static)": "en",
    "TVA FR (TaxRates static locale)": 0.2,
    "audit (AuditTrail reset incomplet)": [
        "consultation par alice"
    ],
    "notifications en attente (NotificationQueue)": 2,
    "livraison 33000 (ShippingQuote\/trait)": "livraison offerte pour alice",
    "debug (superglobale)": false,
    "panier (CartBuffer, correct)": 80
}
### 3) Bob (client normal)
{
    "client (CurrentCustomer)": "bob",
    "salutation (GreetingService, correct)": "Bonjour bob",
    "prix TSHIRT (PriceCatalog)": 80,
    "requêtes vues (RequestCounter)": 3,
    "langue (LocaleContext static)": "en",
    "TVA FR (TaxRates static locale)": 0.2,
    "audit (AuditTrail reset incomplet)": [
        "consultation par bob"
    ],
    "notifications en attente (NotificationQueue)": 3,
    "livraison 33000 (ShippingQuote\/trait)": "livraison offerte pour alice",
    "debug (superglobale)": false,
    "panier (CartBuffer, correct)": 80
}
### 4) Commande 42 (requête 1)
{
    "journal du handler": [
        "commande 42 : mail envoyé"
    ]
}
### 5) Commande 43 (requête 2)
{
    "journal du handler": [
        "commande 42 : mail envoyé",
        "commande 43 : mail envoyé"
    ]
}
### 6) Commande 42 rejouée après échec de paiement (requête 3)
{
    "journal du handler": [
        "commande 42 : mail envoyé",
        "commande 43 : mail envoyé",
        "commande 42 : mail NON envoyé (déjà vu)"
    ]
}
```

### Sortie réelle, mode classique (même code)

```
### 1) Alice (client VIP, anglophone)
{
    "client (CurrentCustomer)": "alice",
    "salutation (GreetingService, correct)": "Bonjour alice",
    "prix TSHIRT (PriceCatalog)": 80,
    "requêtes vues (RequestCounter)": 1,
    "langue (LocaleContext static)": "en",
    "TVA FR (TaxRates static locale)": 0.2,
    "audit (AuditTrail reset incomplet)": [
        "consultation par alice"
    ],
    "notifications en attente (NotificationQueue)": 1,
    "livraison 33000 (ShippingQuote\/trait)": "livraison offerte pour alice",
    "debug (superglobale)": true,
    "panier (CartBuffer, correct)": 80
}
### 2) Visiteur anonyme, sans aucun en-tête
{
    "client (CurrentCustomer)": "anonyme",
    "salutation (GreetingService, correct)": "Bonjour visiteur",
    "prix TSHIRT (PriceCatalog)": 100,
    "requêtes vues (RequestCounter)": 1,
    "langue (LocaleContext static)": "fr",
    "TVA FR (TaxRates static locale)": 0.2,
    "audit (AuditTrail reset incomplet)": [
        "consultation par anonyme"
    ],
    "notifications en attente (NotificationQueue)": 1,
    "livraison 33000 (ShippingQuote\/trait)": "livraison offerte pour anonyme",
    "debug (superglobale)": false,
    "panier (CartBuffer, correct)": 100
}
### 3) Bob (client normal)
{
    "client (CurrentCustomer)": "bob",
    "salutation (GreetingService, correct)": "Bonjour bob",
    "prix TSHIRT (PriceCatalog)": 100,
    "requêtes vues (RequestCounter)": 1,
    "langue (LocaleContext static)": "fr",
    "TVA FR (TaxRates static locale)": 0.2,
    "audit (AuditTrail reset incomplet)": [
        "consultation par bob"
    ],
    "notifications en attente (NotificationQueue)": 1,
    "livraison 33000 (ShippingQuote\/trait)": "livraison offerte pour bob",
    "debug (superglobale)": false,
    "panier (CartBuffer, correct)": 100
}
### 4) Commande 42 (requête 1)
{
    "journal du handler": [
        "commande 42 : mail envoyé"
    ]
}
### 5) Commande 43 (requête 2)
{
    "journal du handler": [
        "commande 43 : mail envoyé"
    ]
}
### 6) Commande 42 rejouée après échec de paiement (requête 3)
{
    "journal du handler": [
        "commande 42 : mail envoyé"
    ]
}
```

## Lancer Igor

```bash
composer require --dev igor-php/igor-php
vendor/bin/igor-php init
# activer le bundle (config/bundles.php, dev/test), puis :
php bin/console cache:clear
vendor/bin/igor-php .
```

### Sortie réelle (igor-php 0.12.0, bundle activé)

```
--- 📂 PROJECT SERVICES ---

📂 src/MessageHandler/OrderPlacedHandler.php
   Service: App\MessageHandler\OrderPlacedHandler
  [PROJECT] [INFO] Mutation of state 'log' in OrderPlacedHandler::__invoke()
  21 | $this->log[] = "commande {$message->orderId} : mail NON envoyé (déjà vu)";
  💡 Hint: State mutations persist across requests in Worker mode.
  [PROJECT] [INFO] Mutation of state 'alreadySent' in OrderPlacedHandler::__invoke()
  25 | $this->alreadySent[] = $message->orderId;
  💡 Hint: State mutations persist across requests in Worker mode.
  [PROJECT] [INFO] Mutation of state 'log' in OrderPlacedHandler::__invoke()
  26 | $this->log[] = "commande {$message->orderId} : mail envoyé";
  💡 Hint: State mutations persist across requests in Worker mode.

📂 src/Service/NotificationQueue.php
   Service: App\Service\NotificationQueue
  [PROJECT] [HIGH] Mutation detected on an injected dependency ($this->pending). Risk of State Leak in a worker.
  20 | $this->pending->append($notification);
  💡 Hint: Avoid modifying injected dependencies at runtime, or use a ResetInterface.

📂 src/Service/RequestCounter.php
   Service: App\Service\RequestCounter
  [PROJECT] [HIGH] Mutation of state 'count' in RequestCounter::hit()
  12 | return ++$this->count;
  💡 Hint: State mutations persist across requests in Worker mode.

📂 src/EventListener/CustomerListener.php
   Service: App\EventListener\CustomerListener
  [PROJECT] [HIGH] Mutation detected on an injected dependency ($this->currentCustomer). Risk of State Leak in a worker.
  20 | $this->currentCustomer->set($customer);
  💡 Hint: Avoid modifying injected dependencies at runtime, or use a ResetInterface.

📂 src/Service/LocaleContext.php
   Service: App\Service\LocaleContext
  [PROJECT] [INFO] Mutation of state 'static::$locale' in LocaleContext::fromHeader()
  13 | static::$locale = substr($header, 0, 2);
  💡 Hint: State mutations persist across requests in Worker mode.

📂 src/Service/Memoizes.php
   Service: Inherited/App\Service\Memoizes
  [PROJECT] [INFO] 🗄️  Cache  App\Service\Memoizes::$memo  key: [$key]
  12 | return $this->memo[$key] ??= $compute();
  💡 Hint: Keyed caches are usually bounded (keyed by class, format or route). Check that no key derives from the request (URI, user, query): such a cache grows with every request.

📂 src/Service/PriceCatalog.php
   Service: App\Service\PriceCatalog
  [PROJECT] [INFO] 🗄️  Cache  App\Service\PriceCatalog::$cache  key: [$sku]
  19 | $this->cache[$sku] = $base * (1 - $discount);
  💡 Hint: Keyed caches are usually bounded (keyed by class, format or route). Check that no key derives from the request (URI, user, query): such a cache grows with every request.

📂 src/Service/TaxRates.php
   Service: App\Service\TaxRates
  [PROJECT] [INFO] Usage of local static variable is dangerous in Worker mode.
  14 | static $rates = null;
  💡 Hint: Static variables persist across requests.

📂 src/Service/DebugFlag.php
   Service: App\Service\DebugFlag
  [PROJECT] [INFO] Usage of PHP Superglobal $_SERVER is discouraged in Worker mode.
  10 | return isset($_SERVER['HTTP_X_DEBUG']);
  💡 Hint: Use the Symfony Request object ($request->query, $request->request, etc.) instead.

📂 src/Service/AuditTrail.php
   Service: App\Service\AuditTrail
  [PROJECT] [INFO] ⚠️  App\Service\AuditTrail (resettable) — 1 property mutated but not reset in reset():
      actor (record, line 19)
  💡 Hint: Clear these properties in the reset() method.

📂 src/Service/CurrentCustomer.php
   Service: App\Service\CurrentCustomer
  [PROJECT] [HIGH] Mutation of state 'name' in CurrentCustomer::set()
  16 | $this->name = $name;
  💡 Hint: State mutations persist across requests in Worker mode.

--- 🏁 DEEP AUDIT COMPLETE ---
Total unique service files: 17
✅ OK (Stateless):           6
❌ KO (Dangerous State):     9 (Project: 9, Vendor: 0)
⚠️  WARN (Review reset):      2 (Project: 2, Vendor: 0)
Time taken: 98.9036ms
```

## Ce que j'en retiens

- **Attention au `--watch` par défaut en dev.** Le motif par défaut de FrankenPHP
  surveille aussi `var/cache`, que Symfony réécrit en dev : le worker redémarre
  à chaque requête et toutes les fuites disparaissent. D'où l'absence de
  `--watch` dans `compose.yaml` : on redémarre le worker à la main.

- **Activez le bundle.** Sans lui, Igor refuse le Deep Audit ; avec `--no-agent`
  il ne voyait que 5 fichiers de services et annonçait à tort un tag `kernel.reset`
  manquant sur des services autoconfigurés (le panier `CartBuffer` est pourtant bien remis à zéro, cf. sortie worker).
- **Igor trouve tout, mais c'est vous qui triez.** Les 10 cas sont signalés, les
  2 cas corrects ne le sont pas. Par contre la fuite la plus grave métier (#2, le
  prix VIP servi à tout le monde) sort en INFO : un outil statique ne peut pas
  savoir que la clé du cache *aurait dû* contenir le client.
- **Le classement dépend de la façon d'injecter.** Les services injectés en
  argument d'action de contrôleur restent en INFO ; injecté par constructeur
  (`CounterController`), le même `RequestCounter` passe en HIGH.
- **Faux positif utile** : la `static` locale de `TaxRates` est inoffensive,
  mais le mécanisme est exactement celui d'une fuite. Un `#[WorkerSafe]`
  documente le choix.
