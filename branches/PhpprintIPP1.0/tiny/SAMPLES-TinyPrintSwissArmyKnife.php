<?php
require_once 'tiny/TinyPrintSwissArmyKnife.php';
use function TinyPrint as P; // pour les exemples très courts

// ==================================================================
// 1. Impression IPP classique (CUPS) d’un gros PDF → vrai streaming
// ==================================================================
$print = new TinyPrint(TinyPrint::IPP, '192.168.1.10', 631, 'HP_LaserJet_Pro');
$print->print('/home/user/Documents/facture_500Mo.pdf');

echo "IPP envoyé avec succès\n";


// ==================================================================
// 2. IPP avec authentification Digest SHA-256 (CUPS moderne)
// ==================================================================
$client = new HTTPClass(
    host: 'cups.monreseau.local',
    port: 631,
    useChunked: true,
    user: 'admin',
    pass: 'MonPasswordSecret!',
    auth: 'digest-sha256'   // ou 'digest-sha512'
);

(new TinyPrint(TinyPrint::IPP, 'cups.monreseau.local', 631, 'Brother_HL_L2350DW'))
    ->setHttpClient($client)
    ->print('/tmp/gros_catalogue.pdf');


// ==================================================================
// 3. Impression RAW (port 9100) sur imprimante ticket ESC/POS
// ==================================================================
$p = new TinyPrint(TinyPrint::RAW, '192.168.1.50', 9100);

$p->text("Restaurant Le Chat Gourmand\n")
  ->text("================================\n")
  ->bold(true)->text("COMMANDE #1247\n")->bold(false)
  ->text("2x Pizza Margherita      28.00 €\n")
  ->text("1x Tiramisu               7.50 €\n")
  ->text("--------------------------------\n")
  ->text("TOTAL                    35.50 €\n")
  ->lf(3)
  ->cut()
  ->print(); // ← pas de fichier = utilise le buffer

// ==================================================================
// 4. Même ticket mais en une ligne (très pratique)
// ==================================================================
(new TinyPrint(TinyPrint::RAW, '192.168.1.51', 9100))
    ->text("Bar Le Repos\n")
    ->bold(true)->text("  3 bières pression  18.00 €\n")->bold(false)
    ->lf(2)->cut()->print();


// ==================================================================
// 5. LPR (anciennes imprimantes réseau ou serveurs Unix)
// ==================================================================
(new TinyPrint(TinyPrint::LPR, 'serveur-impression', 515, 'LaserSalle202'))
    ->print('/tmp/rapport_annuel.pdf');


// ==================================================================
// 6. Impression USB locale (CUPS ou système Linux)
// ==================================================================
(new TinyPrint(TinyPrint::USB, printer: 'PDF')) // ou 'HP_Deskjet_2540'
    ->print('/home/user/mon_document.pdf'); // sera envoyé via la commande lp


// ==================================================================
// 7. HTTP direct (certaines imprimantes Brother, Sato, etc.)
// ==================================================================
(new TinyPrint(TinyPrint::HTTP, '192.168.1.100', 80))
    ->print('/tmp/etiquette.zpl'); // envoie directement en POST sur /print


// ==================================================================
// 8. Génération rapide d’un ticket + impression (fonction utilitaire)
// ==================================================================
function ticket(string $ip, string $texte)
{
    (new TinyPrint(TinyPrint::RAW, $ip, 9100))
        ->text($texte)
        ->lf(3)
        ->cut()
        ->print();
}

// Utilisation
ticket('192.168.1.50', "Client: Mr Dupont\n2x Café crème    7.20 €\nMerci !");

// ==================================================================
// 9. Test rapide de mémoire (fichier de 2 Go) → ne dépasse pas ~15 Mo RAM
// ==================================================================
dd(memory_get_peak_usage(true) / 1024 / 1024 . " Mo"); // avant

(new TinyPrint(TinyPrint::IPP, 'localhost', 631, 'MaPrinter'))
    ->print('/tmp/fichier_2Go.iso');

dd(memory_get_peak_usage(true) / 1024 / 1024 . " Mo"); // après → reste très bas

// =====================================================================
// 10. Le Graal : 4 Go en IPP avec auth SHA-256 et chunked → mémoire < 20 Mo
// =====================================================================
(new TinyPrint(TinyPrint::IPP, '10.0.0.50', 631, 'Xerox_Grande'))
    ->setHttpClient(new HTTPClass('10.0.0.50', 631, user:'admin', pass:'topsecret', auth:'digest-sha512'))
    ->print('/var/backup/sauvegarde_4Go.psb');
?>
