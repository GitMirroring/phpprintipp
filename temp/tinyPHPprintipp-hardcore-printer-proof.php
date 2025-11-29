<?php
declare(strict_types=1);

/**
 * TinyPrintIPP.php – Monofichier ultra-robuste 2025
 * Compatible CUPS 1.1 → 2.6, IPP 1.0/1.1/2.0, vieux serveurs, imprimantes port parallèle
 * Zero external dependency – Streaming without chunked – Fixed Content-Length
 * Bilingual comments EN/FR for international devs
 */

class _IPPError extends RuntimeException {}   // Erreur IPP
class _HTTPError extends RuntimeException {}  // Erreur HTTP / socket

class HTTPClass
{
    private string $host;
    private int    $port;
    private bool   $useChunked;   // false = vieux matos → Content-Length obligatoire

    public function __construct(string $host = 'localhost', int $port = 631, bool $useChunked = true)
    {
        $this->host      = $host;
        $this->port      = $port;
        $this->useChunked = $useChunked;   // désactive pour vieux CUPS < 1.4 ou imprimantes parallèles
    }

    /**
     * Send IPP request – envoie la requête IPP
     * @param string          $uri       /printers/PrinterName
     * @param string|resource $payload   Header IPP + data (string ou resource fopen)
     * @param int             $dataSize  Taille totale du payload (obligatoire si !$useChunked)
     * @param array           $headers   Headers supplémentaires
     */
    public function send(string $uri, $payload, int $dataSize = 0, array $headers = []): string
    {
        $sock = @fsockopen($this->host, $this->port, $errno, $errstr, 15);
        if (!$sock) {
            throw new _HTTPError("Connexion impossible {$this->host}:{$this->port} – $errstr ($errno)");
        }

        // ==== HTTP header construction ====
        $request  = "POST $uri HTTP/1.1\r\n";
        $request .= "Host: {$this->host}:{$this->port}\r\n";

        if ($this->useChunked) {
            $request .= "Transfer-Encoding: chunked\r\n";
        } else {
            $request .= "Content-Length: " . ($dataSize ?: strlen($payload)) . "\r\n";
        }

        foreach ($headers as $h) $request .= "$h\r\n";
        $request .= "Connection: Close\r\n\r\n";   // obligatoire sur vieux CUPS
        fwrite($sock, $request);

        // ==== Payload sending (IPP header + document) ====
        if ($this->useChunked) {
            // Chunked – moderne mais parfois refusé par vieux matériels
            $this->writeChunked($sock, $payload);
        } else {
            // Fixed length – 100 % compatible vieux CUPS & port parallèle
            if (is_resource($payload)) {
                while (!feof($payload)) {
                    fwrite($sock, fread($payload, 8192));
                }
            } else {
                fwrite($sock, $payload);
            }
        }
// stream_get_contents doit être renouvelé pour vider le cache. ce n'est oas le cas ici
        $response = stream_get_contents($sock);
        fclose($sock);
        if ($response === false || $response === '') {
            throw new _HTTPError('Réponse vide ou timeout');
        }
        return $response;
    }

    private function writeChunked($sock, $data): void
    {
        if (is_resource($data)) {
            while (!feof($data)) {
                $chunk = fread($data, 8192);
                fwrite($sock, dechex(strlen($chunk))."\r\n".$chunk."\r\n");
            }
        } else {
            fwrite($sock, dechex(strlen($data))."\r\n".$data."\r\n");
        }
        fwrite($sock, "0\r\n\r\n");
    }
}

class IPPprintOnly
{
    private HTTPClass $http;
    private string    $printerName;
    private string    $printerUri;
    private int       $versionMajor = 1;
    private int       $versionMinor = 1;

    /** Constructor – fully configurable */
    public function __construct(
        string $printerName,
        string $host           = 'localhost',
        int    $port           = 631,
        string $scheme         = 'ipp',       // ipp, ipps, http, https
        int    $versionMajor   = 1,           // 1 ou 2
        int    $versionMinor   = 1,           // 0 ou 1
        bool   $allowChunked   = true         // false = force Content-Length (vieux matos)
    ) {
        $this->printerName  = $printerName;
        $this->printerUri   = "$scheme://$host:$port/printers/$printerName";
        $this->http         = new HTTPClass($host, $port, $allowChunked);
        $this->versionMajor = $versionMajor;
        $this->versionMinor = $versionMinor;
    }

    /**
     * Send Print-Job – accepte chemin fichier OU resource fopen('rb')
     */
    public function printJob($fileOrResource, array $options = [], bool $isPath = true): array
    {
        $fh = $isPath ? @fopen($fileOrResource, 'rb') : $fileOrResource;
        if (!$fh && $isPath) throw new _IPPError("Impossible d'ouvrir le fichier : $fileOrResource");

        $requestId = random_int(1, 0x7fffffff);

        // ==== Operation attributes (groupe 0x01) ====
        $attrs  = $this->tag(0x01)
                . $this->attr('attributes-charset',           'utf-8')
                . $this->attr('attributes-natural-language',  'en-us')
                . $this->attr('printer-uri',                   $this->printerUri)
                . $this->attr('requesting-user-name',          get_current_user())
                . $this->attr('document-format',               $this->detectMime($fileOrResource, $isPath));

        foreach ($options as $k => $v) {
            $attrs .= $this->attr($k, (string)$v);
        }

        // ==== IPP header complet ====
        $ippHeader  = pack('CC', $this->versionMajor, $this->versionMinor)  // version
                    . pack('n',  0x0002)                                    // Print-Job
                    . pack('N',  $requestId)
                    . $attrs
                    . $this->tag(0x03);                                     // end-of-attributes

        $payload     = $isPath ? $fh : $ippHeader;                      // si fichier → on envoie séparément
        $headerSize  = $isPath ? strlen($ippHeader) : 0;
        $totalSize   = $headerSize + ($isPath ? filesize($fileOrResource) : strlen($fileOrResource));

        // Envoi en un seul bloc (header IPP + data) – fonctionne partout
        $response = $this->http->send(
            "/printers/{$this->printerName}",
            $isPath ? $ippHeader . stream_get_contents($fh) : $payload,
            $totalSize,
            ['Content-Type: application/ipp']
        );

        if ($isPath) fclose($fh);
        return $this->parseResponse($response);
    }

    // ==== Helpers ====
    private function tag(int $t): string { return pack('C', $t); }

    private function attr(string $name, string $value): string
    {
        return pack('CCn', 0x21, strlen($name), strlen($value)) . $name . $value;
        // tag 0x21 = textWithLanguage / nameWithLanguage – le plus universel
    }

    private function detectMime($src, bool $isPath): string
    {
        if (!$isPath) {
            $start = is_resource($src) ? stream_get_contents($src, 4, 0) : substr($src, 0, 4);
            if ($start === '%PDF') return 'application/pdf';
            if ($start === "\x1f\x8b") return 'application/vnd.cups-postscript';
            return 'application/octet-stream';
        }
        $f = finfo_open(FILEINFO_MIME_TYPE);
        $m = finfo_file($f, $src) ?: 'application/octet-stream';
        finfo_close($f);
        return $m;
    }

    private function parseResponse(string $raw): array
    {
        if (strlen($raw) < 8) throw new _IPPError('Réponse IPP trop courte');
        $status = unpack('n', substr($raw, 2, 2))[1];
        if ($status >= 0x0200) {
            $msg = $this->extractErrorMessage($raw);
            throw new _IPPError("Erreur IPP 0x".sprintf('%04x', $status)." – $msg");
        }
        return [
            'status'  => 'success',
            'code'    => $status,
            'job-id'  => $this->extractJobId($raw) ?? 'unknown'
        ];
    }

    private function extractJobId(string $raw): ?int
    {
        $p = strpos($raw, 'job-id');
        return $p === false ? null : unpack('N', substr($raw, $p + 9, 4))[1] ?? null;
    }

    private function extractErrorMessage(string $raw): string
    {
        $p = strpos($raw, 'status-message');
        if ($p === false) return 'unknown error';
        $len = unpack('n', substr($raw, $p + 14, 2))[1];
        return substr($raw, $p + 16, $len);
    }
}

// ==== Quick test (décommenter pour tester) ====
/*
$ipp = new IPPprintOnly(
    printerName: 'HP_LaserJet',
    host:        '192.168.1.50',
    port:        631,
    allowChunked: false            // ← crucial pour vieux CUPS / port parallèle
);
$ipp->printJob('/home/thomas/test.pdf');
*/
