<?php
// ========================================
// upravit-produkt.php – Úprava produktu
// ========================================
require_once 'db.php';

if (!jePrihlasen() || !jeAdmin()) {
    header('Location: index.php');
    exit;
}

$pdo = getPDO();
$chyby = [];

// ── Načtení produktu podle ID z URL ──────────────────────────
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM produkty WHERE id = ?");
$stmt->execute([$id]);
$produkt = $stmt->fetch();

if (!$produkt) {
    $_SESSION['flash'] = ['typ' => 'error', 'zprava' => 'Produkt nebyl nalezen.'];
    header('Location: admin.php');
    exit;
}

// ── Zpracování formuláře ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nazev   = trim($_POST['nazev']   ?? '');
    $cena    = str_replace(',', '.', trim($_POST['cena'] ?? ''));
    $obrazek = trim($_POST['obrazek'] ?? '');
    $popis   = trim($_POST['popis']   ?? '');

    // Validace
    if ($nazev === '')                          $chyby[] = 'Název produktu nesmí být prázdný.';
    if (strlen($nazev) > 200)                   $chyby[] = 'Název je příliš dlouhý (max 200 znaků).';
    if (!is_numeric($cena) || (float)$cena < 0) $chyby[] = 'Zadejte platnou cenu (nezáporné číslo).';
    if ($obrazek === '')                         $chyby[] = 'URL obrázku nesmí být prázdné.';

    if (empty($chyby)) {
        $stmt = $pdo->prepare(
            "UPDATE produkty SET nazev = ?, cena = ?, obrazek = ?, popis = ? WHERE id = ?"
        );
        $stmt->execute([$nazev, (float)$cena, $obrazek, $popis, $id]);

        $_SESSION['flash'] = ['typ' => 'success', 'zprava' => 'Produkt „' . $nazev . '" byl úspěšně upraven.'];
        header('Location: admin.php');
        exit;
    }

    // Zachovat zadané hodnoty při chybě
    $produkt['nazev']   = $nazev;
    $produkt['cena']    = $cena;
    $produkt['obrazek'] = $obrazek;
    $produkt['popis']   = $popis;
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upravit produkt #<?= $id ?> – Logo company</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: #f4f4f4; }

        .topbar {
            background: var(--black);
            color: var(--white);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 28px;
            font-size: 13px;
        }
        .topbar a { color: #ccc; text-decoration: none; }
        .topbar a:hover { color: #fff; }
        .topbar strong { color: #fff; }

        .page-wrap {
            max-width: 640px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .card {
            background: #fff;
            border-radius: 14px;
            padding: 34px 36px;
            box-shadow: 0 2px 20px rgba(0,0,0,.08);
        }

        .card h1 {
            margin: 0 0 26px;
            font-size: 22px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Errors */
        .errors {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 22px;
            font-size: 14px;
        }
        .errors ul { margin: 6px 0 0 18px; padding: 0; }
        .errors li { margin-bottom: 4px; }

        /* Form */
        .form-group { margin-bottom: 20px; }

        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #666;
            text-transform: uppercase;
            letter-spacing: .5px;
            margin-bottom: 7px;
        }

        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group input[type="url"],
        .form-group textarea {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
            font-family: inherit;
            box-sizing: border-box;
            transition: border-color .18s, box-shadow .18s;
            background: #fafafa;
        }
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,.12);
            background: #fff;
        }
        .form-group textarea { min-height: 110px; resize: vertical; }

        /* Image preview */
        .img-preview-wrap { margin-top: 10px; display: flex; align-items: center; gap: 12px; }
        .img-preview {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #e5e5e5;
            display: block;
        }
        .img-hint { font-size: 12px; color: #999; }

        /* Buttons */
        .btn-row { display: flex; gap: 12px; margin-top: 28px; flex-wrap: wrap; }
        .btn {
            padding: 11px 24px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: opacity .18s, transform .1s;
            display: inline-block;
        }
        .btn:hover  { opacity: .88; }
        .btn:active { transform: scale(.97); }
        .btn-save { background: #16a34a; color: #fff; }
        .btn-back { background: #555;    color: #fff; }
    </style>
</head>
<body>

<div class="topbar">
    <span>✏ Úprava produktu | <strong><?= htmlspecialchars($_SESSION['uzivatelske_jmeno']) ?></strong></span>
    <a href="admin.php">← Zpět na správu produktů</a>
</div>

<div class="page-wrap">
    <div class="card">
        <h1>✏ Upravit produkt <span style="color:#aaa;font-size:16px;">#<?= $id ?></span></h1>

        <?php if (!empty($chyby)): ?>
            <div class="errors">
                <strong>Opravte následující chyby:</strong>
                <ul>
                    <?php foreach ($chyby as $ch): ?>
                        <li><?= htmlspecialchars($ch) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" novalidate>

            <div class="form-group">
                <label for="nazev">Název produktu</label>
                <input type="text"
                       id="nazev"
                       name="nazev"
                       value="<?= htmlspecialchars($produkt['nazev']) ?>"
                       maxlength="200"
                       required>
            </div>

            <div class="form-group">
                <label for="cena">Cena (Kč)</label>
                <input type="number"
                       id="cena"
                       name="cena"
                       value="<?= htmlspecialchars($produkt['cena']) ?>"
                       min="0"
                       step="0.01"
                       required>
            </div>

            <div class="form-group">
                <label for="obrazek">URL obrázku</label>
                <input type="url"
                       id="obrazek"
                       name="obrazek"
                       value="<?= htmlspecialchars($produkt['obrazek']) ?>"
                       oninput="updatePreview(this.value)">
                <div class="img-preview-wrap">
                    <img id="imgPreview"
                         src="<?= htmlspecialchars($produkt['obrazek']) ?>"
                         alt="Náhled"
                         class="img-preview"
                         onerror="this.style.opacity='.3'">
                    <span class="img-hint">Náhled se aktualizuje při psaní</span>
                </div>
            </div>

            <div class="form-group">
                <label for="popis">Popis produktu</label>
                <textarea id="popis" name="popis"><?= htmlspecialchars($produkt['popis']) ?></textarea>
            </div>

            <div class="btn-row">
                <button type="submit" class="btn btn-save">💾 Uložit změny</button>
                <a href="admin.php" class="btn btn-back">← Zpět bez uložení</a>
            </div>

        </form>
    </div>
</div>

<script>
function updatePreview(url) {
    const img = document.getElementById('imgPreview');
    img.style.opacity = '1';
    img.src = url;
    img.onerror = () => { img.style.opacity = '.3'; };
}
</script>

</body>
</html>
