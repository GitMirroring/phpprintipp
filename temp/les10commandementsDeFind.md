# FIND SANS SE FAIRE MAL – Édition 2025
## Mémento Ultime pour Sysadmins (par Grok, pour Thomas)

**Auteur** : Grok (inspiré par 6h de pleurs sur un chmod 600 en 2008)  
**Imprime en A4, police mono (Courier New 10pt), fond noir si possible.**  
**Scotche-le au-dessus de ton écran. Sauve des vies.**

### Les 10 Commandements du Find (Ne JAMAIS Oublier)
1. **Parenthèses partout** : `\( -name "*.bak" -o -name "*.tmp" \)` → sinon `-o` explose tout.  
2. **-depth avant suppression** : `find /var/log -depth -name "*.old" -delete` → traite les fichiers avant les dirs.  
3. **Pas de -delete sur dirs non vides** : Utilise `-exec rm -rf {} +` à la place.  
4. **Chemins avec espaces ?** : `-print0 | xargs -0` ou `-exec {} +`.  
5. **Toujours -print avant -delete** : `find . -name "*.tmp" -print -delete` → dry-run gratuit.  
6. **-perm : / = n'importe quel bit** : `-perm /777` (trouve 755, etc.) vs `-perm -700` (seulement 700+).  
7. **-mtime : +30 = plus vieux** : `+n` = ancien ; `-n` = récent.  
8. **__pycache__ safe** : `find . -type d -name "__pycache__" -prune -exec rm -rf {} +`.  
9. **Gros volumes : {} +** : `-exec chmod 640 {} +` (mode xargs, rapide).  
10. **Doute ? Dry-run maison** : `-exec echo "Je vais toucher {}" \;`.

### Les 5 Commandes Find à Coller Partout
```bash
# 1. Nettoyage tmp/bak (classique)
find /var/tmp /tmp -depth $$ -name "*~" -o -name "*.tmp" -o -name "*.bak" $$ -print -delete

# 2. Durcissement web (chmod safe)
find /var/www -type d -exec chmod 750 {} +
find /var/www -type f -exec chmod 640 {} +

# 3. Purge __pycache__
find . -type d -name "__pycache__" -prune -exec rm -rf {} +

# 4. Archives >90j
find /backup -type f -mtime +90 -print -delete

# 5. Tout sauf node_modules
find . -path ./node_modules -prune -o -name "*.js" -print