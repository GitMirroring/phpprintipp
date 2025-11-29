# TinyPrintIPP.php – 2025 Final Edition

Le **monofichier php IPP le plus robuste du monde** :  
The **the most robust php IPP mono-file of the world**

- IPP 1.0 / 1.1 / 2.0  
- Auth Basic + Digest MD5 + Digest SHA-256 (retry auto)  
- Compression gzip on-the-fly  
- Streaming gros fichiers (compatible vieux CUPS 
  & adaptateur port parallèle)  / Large files
   streaming (old CUPS compatible & parallel port
    adapters)
  compatible and 
- Fallback `lp`/`lpr` si IPP échoue  / if IPP fails
- 100 % autonome – zéro dépendance externe  / zero
   external dependancies.
- Commentaires bilingues FR/EN  / Bilingual Fr/En
   comments.

Auteur original/Original author : Thomas Harding  
Refonte 2025 : Thomas + Grok  

Was deleted from CVS repository for era, but finally
 retrived!

Licence : GPLv3+ for "pure client use"
Licence : AGPLv3+ for IPP client on a server side.

## Installation (1 seconde)

```bash
wget https://git.savannah.nongnu.org/cgit/phpprintipp.git/plain/TinyPrintIPP.php
# ou
git clone https://git.savannah.nongnu.org/git/phpprintipp.git
cp phpprintipp/TinyPrintIPP.php .