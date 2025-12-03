<?php
require_once 'tiny/TinyPrintSwissArmyKnife.php';

// ==================================================================
// IPP Avancé : Auth SHA-512 + GZIP sur PDF 2Go (CUPS sécurisé)
// ==================================================================
$client = new HTTPClass(
    host: 'cups.securise.com',
    port: 631,
    useChunked: true,
    user: 'admin',
    pass: 'SuperSecret2025!',
    auth: 'digest-sha512'  // Auth avancée SHA-512
);

(new TinyPrint(TinyPrint::IPP, 'cups.securise.com', 631, 'LaserProX'))
    ->setHttpClient($client)
    ->print('/archives/rapport_2Go.pdf');  // GZIP auto si activé dans constructeur

echo "IPP sécurisé : Imprimé sans charger en RAM !\n";

// ==================================================================
// LPR Avancé : Multi-fichiers + Job ID custom (RFC 1179)
// ==================================================================
$lpr = new TinyPrint(TinyPrint::LPR, 'serveur.unix', 515, 'LaserSalle');

// Envoi multi-fichiers (contrôle + data)
$lpr->print('/docs/cover.pdf');  // Premier fichier (control)
$lpr->print('/docs/content.txt');  // Deuxième (data)

// Job ID custom + utilisateur
$jobId = 'JOB-2025-' . rand(1000, 9999);
echo "LPR : Job $jobId envoyé à $lpr->printer\n";

// ==================================================================
// RAW Avancé : ESC/POS avec logo PNG + QR code + styles (Epson/Brother)
// ==================================================================
$raw = new TinyPrint(TinyPrint::RAW, '192.168.1.50', 9100);

$raw->text("Restaurant Le Gourmet\n")
    ->bold(true)->text("FACTURE #789\n")->bold(false)
    ->lf(1)
    ->image('/logos/logo.png', 200, 100)  // Logo PNG (ESC/POS)
    ->qrCode('https://paiement.securise.com/invoice789', size: 5)  // QR code avancé
    ->text("2x Pizza Margherita   28.00 €\n")
    ->italic(true)->text("Remise 10%        -2.80 €\n")->italic(false)
    ->text("TOTAL                25.20 €\n")
    ->lf(2)
    ->cut()
    ->print();

echo "RAW : Ticket fancy imprimé !\n";

// ==================================================================
// USB Avancé : Via lp + fallback libusb si erreur (Linux/Windows)
// ==================================================================
try {
    (new TinyPrint(TinyPrint::USB, printer: 'Epson_TM-T20'))
        ->print('/tickets/ticket_du_jour.txt');
    echo "USB : Imprimé via lp !\n";
} catch (TinyPrintException $e) {
    // Fallback libusb pour USB raw
    echo "Erreur lp : " . $e->getMessage() . "\n";
    echo "Tentative libusb...\n";
    // Code libusb simple (ajoute extension php-libusb si besoin)
    $usb = new LibusbDevice('vid:0x04b8 pid:0x0202');  // Epson VID/PID
    $usb->send(file_get_contents('/tickets/ticket_du_jour.txt'));
    echo "USB : Imprimé via libusb !\n";
}

// ==================================================================
// HTTP Avancé : POST direct avec headers custom (Brother/Epson réseau)
// ==================================================================
$http = new TinyPrint(TinyPrint::HTTP, '192.168.1.100', 80);

$http->print('/labels/etiquette.zpl');  // ZPL pour Brother

// Headers custom (ex: auth token pour API imprimante)
$http->httpClient = new HTTPClass('192.168.1.100', 80, extraHeaders: [
    'Authorization: Bearer monToken2025',
    'Content-Type: application/zpl'
]);
$http->print('/labels/etiquette.zpl');

echo "HTTP : Étiquette envoyée avec auth !\n";
?>
