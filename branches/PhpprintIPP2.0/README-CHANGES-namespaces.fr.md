### 2. `README-CHANGES-namespaces.fr.md` (français — à la rigueur)

```markdown
# PhpPrintIPP 2.0 – Introduction des namespaces (28 novembre 2025)

À partir de la version 2.0, PhpPrintIPP utilise les **namespaces PHP** pour une organisation claire, propre et moderne.

## Pourquoi on fait ça ?
- Plus jamais de conflit de noms
- Chaque RFC et chaque extension CUPS est dans son propre « dossier virtuel »
- Code lisible même à 3h du matin
- **ZÉRO CHANGEMENT pour l’utilisateur final**

## Pour toi (l’utilisateur) : RIEN NE CHANGE

```php
// Avant (2002–2025)
require_once 'PrintIPP.php';
$ipp = new PrintIPP();

// Après (2025+) — EXACTEMENT PAREIL
require_once 'ClientIPP.php';
$ipp = new ClientIPP();  // ← namespace global, comme en 2002
