# Comment générer le PDF du rapport

Le rapport est écrit en Markdown dans `rapport.md`. Voici comment produire le PDF final.

## Prérequis (à installer une seule fois)

### 1. Pandoc

- Télécharger : <https://github.com/jgm/pandoc/releases/latest> (choisir `pandoc-x.y-windows-x86_64.msi`).
- Installer avec les options par défaut.
- Vérifier dans un nouveau PowerShell : `pandoc --version`.

### 2. Un moteur LaTeX (MiKTeX recommandé)

- Télécharger : <https://miktex.org/download> (Basic MiKTeX Installer 64-bit).
- Installer avec **« Install missing packages : Yes »** (installation à la volée).
- Vérifier : `xelatex --version`.

Poids total : ~500 Mo. Une fois installé, on n'y revient plus.

## Commande de génération

Depuis PowerShell, dans le dossier `docs\` :

```powershell
cd C:\wamp64\www\ecampus\docs
pandoc rapport.md -o rapport.pdf --pdf-engine=xelatex --toc --number-sections -V geometry:a4paper -V geometry:margin=2.5cm
```

Le fichier `rapport.pdf` apparaîtra à côté de `rapport.md`.

## Variante Bash (Git Bash)

```bash
cd /c/wamp64/www/ecampus/docs
pandoc rapport.md -o rapport.pdf --pdf-engine=xelatex --toc --number-sections
```

## Si tu ne veux pas installer LaTeX

Solution la plus légère : passer par un PDF « print » depuis le navigateur.

```powershell
cd C:\wamp64\www\ecampus\docs
pandoc rapport.md -o rapport.html --standalone --toc --number-sections --metadata title="e-Campus — Rapport de projet"
```

Ouvrir ensuite `rapport.html` dans Chrome / Edge, puis **Ctrl+P → Enregistrer au format PDF**.

## Vérification du nombre de pages

Le rapport a été calibré pour tomber autour de 15 pages A4 (marges 2,5 cm, corps 11 pt, interligne 1,25) avec `xelatex`. Si la mise en page diffère légèrement, tu peux ajuster dans le bloc YAML en tête de `rapport.md` :

- `fontsize: 11pt` → `10pt` ou `12pt`
- `linestretch: 1.25` → `1.15` (plus dense) ou `1.5` (plus aéré)
- `margin=2.5cm` → `margin=2cm` (plus dense)
