# PhpPrintIPP 1.0 – Version Legacy Corrigée 2025

Version legacy de PhpPrintIPP, 100 % compatible avec les scripts existants depuis 2002.  
/Legacy version of PhpPrintIPP, 100 % compatible with existing scripts since 2002./

## Nouveautés sans Casser la Compatibilité / New Features Without Breaking Compatibility
- Support IPPS (TLS) natif avec streaming de gros fichiers (>500 Mo sans RAM explosion)  
- Fallback CURL pour stabilité  
- Authentification Basic + Digest + Negotiate  
- Corrections bugs : entiers signés, timeouts séparés (connexion vs total)  
- Status-codes RFC 8011 activables : `$ipp->enableExtendedStatusCodes(true);`

## Installation / Installation
Copiez les fichiers dans votre projet. Utilisez comme avant !  
/Copy files to your project. Use as before!/

```php
require_once 'PrintIPP.php';
$ipp = new PrintIPP();
$ipp->host = 'localhost';
$ipp->port = 631;
$ipp->ssl = true;  // Active IPPS / Enable IPPS
$ipp->use_modern_transport = true;  // Optionnel / Optional
$ipp->enableExtendedStatusCodes();  // Status modernes / Modern status
$job_id = $ipp->PrintJob("Hello World", "test.pdf");

