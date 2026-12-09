#!/bin/sh
B=${1:-http://localhost:8080}
echo "### 1) Alice (client VIP, anglophone)"; curl -s -H 'X-Customer: alice' -H 'X-Locale: en-GB' -H 'X-Debug: 1' $B/shop; echo
echo "### 2) Visiteur anonyme, sans aucun en-tête"; curl -s $B/shop; echo
echo "### 3) Bob (client normal)"; curl -s -H 'X-Customer: bob' $B/shop; echo
echo "### 4) Commande 42 (requête 1)"; curl -s $B/order/42; echo
echo "### 5) Commande 43 (requête 2)"; curl -s $B/order/43; echo
echo "### 6) Commande 42 rejouée après échec de paiement (requête 3)"; curl -s $B/order/42; echo
