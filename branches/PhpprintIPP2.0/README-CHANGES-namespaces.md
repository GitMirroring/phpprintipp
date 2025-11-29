# PhpPrintIPP 2.0 – Introduction of namespaces (28 November 2025)

Starting with version 2.0, PhpPrintIPP uses **PHP namespaces** for clean, modern code organization.

## Why?
- No more name conflicts
- Each RFC and CUPS extension lives in its own virtual folder
- Code readable even at 3 AM
- **Zero breaking change for end users**

## For you (the user): NOTHING CHANGES

```php
// Before (2002–2025)
require_once 'PrintIPP.php';
$ipp = new PrintIPP();

// After (2025+) — EXACTLY THE SAME
require_once 'ClientIPP.php';
$ipp = new ClientIPP();  // ← global namespace, like before
