<?php
// ========================================
// admin.php – Administrace (přidání, úprava, smazání produktu)
// ========================================
require_once 'db.php';

if (!jeAdmin()) {
    $_SESSION['flash'] = ['typ' => 'error', 'zprava' => 'Přístup zamítnut. Musíte být administrátor.'];
    header('Location: index.php');
    exit;
}

$pdo    = getPDO();
$chyba  = '';
$uspech = '';

// ---- Přidání produktu ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['akce']) && $_POST['akce'] === 'pridat') {
    $nazev   = trim($_POST['nazev']   ?? '');
    $popis   = trim($_POST['popis']   ?? '');
    $cena    = $_POST['cena']   ?? '';
    $obrazek = trim($_POST['obrazek'] ?? '');

    if (empty($nazev) || empty($cena)) {
        $chyba = 'Název a cena jsou povinné.';
    } elseif (!is_numeric($cena) || $cena <= 0) {
        $chyba = 'Cena musí být kladné číslo.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO produkty (nazev, popis, cena, obrazek) VALUES (?, ?, ?, ?)");
        $stmt->execute([$nazev, $popis, (float)$cena, $obrazek]);
        $uspech = 'Produkt „' . htmlspecialchars($nazev) . '" byl úspěšně přidán!';
    }
}

// ---- Uložení úpravy produktu ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['akce']) && $_POST['akce'] === 'upravit') {
    $id      = (int)($_POST['id'] ?? 0);
    $nazev   = trim($_POST['nazev']   ?? '');
    $popis   = trim($_POST['popis']   ?? '');
    $cena    = $_POST['cena']   ?? '';
    $obrazek = trim($_POST['obrazek'] ?? '');

    if (empty($nazev) || empty($cena)) {
        $chyba = 'Název a cena jsou povinné.';
    } elseif (!is_numeric($cena) || $cena <= 0) {
        $chyba = 'Cena musí být kladné číslo.';
    } elseif ($id <= 0) {
        $chyba = 'Neplatné ID produktu.';
    } else {
        $stmt = $pdo->prepare("UPDATE produkty SET nazev=?, popis=?, cena=?, obrazek=? WHERE id=?");
        $stmt->execute([$nazev, $popis, (float)$cena, $obrazek, $id]);
        $uspech = 'Produkt „' . htmlspecialchars($nazev) . '" byl úspěšně upraven!';
    }
}

// ---- Smazání produktu ----
if (isset($_GET['smazat'])) {
    $id = (int)$_GET['smazat'];
    $pdo->prepare("DELETE FROM polozky_objednavky WHERE produkt_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM produkty WHERE id = ?")->execute([$id]);
    header('Location: admin.php?smazano=1');
    exit;
}
if (isset($_GET['smazano'])) $uspech = 'Produkt byl smazán.';

// ---- Načti produkt pro úpravu ----
$editProdukt = null;
if (isset($_GET['upravit'])) {
    $stmt = $pdo->prepare("SELECT * FROM produkty WHERE id = ?");
    $stmt->execute([(int)$_GET['upravit']]);
    $editProdukt = $stmt->fetch();
}

// Načti všechny produkty
$produkty = $pdo->query("SELECT * FROM produkty ORDER BY datum_pridani DESC")->fetchAll();

// Statistiky
$pocetUzivatelu  = $pdo->query("SELECT COUNT(*) FROM uzivatele")->fetchColumn();
$pocetObjednavek = $pdo->query("SELECT COUNT(*) FROM objednavky")->fetchColumn();
$trzebyRaw       = $pdo->query("SELECT SUM(celkova_cena) FROM objednavky")->fetchColumn();
$trzby           = $trzebyRaw ?? 0;
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrace – Logo company</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: #f0f0f0; }

        /* ---- Admin header ---- */
        .admin-header {
            background: var(--black);
            color: var(--white);
            padding: 14px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .admin-header a { color: #ccc; text-decoration: none; margin-left: 14px; font-size: 14px; transition: color .2s; }
        .admin-header a:hover { color: var(--white); }

        .admin-wrap { max-width: 1150px; margin: 30px auto; padding: 0 20px; }

        h1 { font-family: var(--font-head); font-size: 32px; letter-spacing: 1px; margin-bottom: 24px; color: var(--dark); }

        /* Statistiky */
        .stats { display: flex; gap: 18px; margin-bottom: 30px; flex-wrap: wrap; }
        .stat-box {
            background: var(--white);
            border-radius: var(--radius);
            padding: 20px 28px;
            flex: 1; min-width: 150px;
            box-shadow: var(--shadow);
            text-align: center;
        }
        .stat-box .cislo { font-size: 34px; font-weight: 700; color: var(--red); font-family: var(--font-head); letter-spacing: 1px; }
        .stat-box .label { color: var(--grey); font-size: 13px; margin-top: 4px; }

        /* Formulář */
        .add-form {
            background: var(--white);
            border-radius: var(--radius);
            padding: 28px 30px;
            margin-bottom: 28px;
            box-shadow: var(--shadow);
        }
        .add-form h2 { font-family: var(--font-head); font-size: 22px; letter-spacing: .5px; margin-bottom: 16px; }
        .form-row { display: flex; gap: 12px; flex-wrap: wrap; }
        .form-row input,
        .form-row textarea {
            flex: 1;
            min-width: 180px;
            padding: 10px 13px;
            border: 1.5px solid #ddd;
            border-radius: 7px;
            font-family: var(--font-body);
            font-size: 14px;
            transition: border-color .2s;
        }
        .form-row input:focus,
        .form-row textarea:focus { outline: none; border-color: var(--red); }
        .form-row textarea { height: 78px; resize: vertical; }

        .add-form .btn-row { display: flex; gap: 10px; flex-wrap: wrap; }
        .btn-primary {
            margin-top: 12px;
            padding: 11px 28px;
            background: var(--red);
            color: var(--white);
            border: none;
            border-radius: 7px;
            font-family: var(--font-body);
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: background .2s;
        }
        .btn-primary:hover { background: var(--red-dark); }
        .btn-secondary {
            margin-top: 12px;
            padding: 11px 20px;
            background: #eee;
            color: var(--dark);
            border: none;
            border-radius: 7px;
            font-family: var(--font-body);
            font-size: 15px;
            cursor: pointer;
            transition: background .2s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-secondary:hover { background: #ddd; }

        /* Tabulka */
        .table-wrap {
            background: var(--white);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            overflow-x: auto;
        }
        table { width: 100%; border-collapse: collapse; min-width: 600px; }
        thead { background: var(--dark); color: var(--white); }
        th, td { padding: 12px 16px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        tbody tr:hover { background: #fafafa; }

        img.thumb { width: 48px; height: 48px; object-fit: contain; border-radius: 6px; }

        .btn-delete {
            background: var(--red);
            color: var(--white);
            border: none;
            padding: 6px 13px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 13px;
            transition: background .2s;
            text-decoration: none;
        }
        .btn-delete:hover { background: var(--red-dark); }

        .btn-edit {
            background: #2563eb;
            color: var(--white);
            border: none;
            padding: 6px 13px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 13px;
            transition: background .2s;
            text-decoration: none;
            margin-right: 6px;
        }
        .btn-edit:hover { background: #1d4ed8; }

        /* Zprávy */
        .msg { padding: 12px 16px; border-radius: 7px; margin-bottom: 16px; font-weight: 600; font-size: 14px; }
        .msg-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .msg-error   { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

        /* Edit highlight */
        .edit-mode { border-left: 4px solid #2563eb; }

        @media (max-width: 700px) {
            .admin-header { padding: 12px 16px; font-size: 14px; }
            .stats { gap: 12px; }
            .stat-box { padding: 16px 12px; }
            .add-form { padding: 20px 16px; }
            h1 { font-size: 26px; }
        }
    </style>
</head>
<body>

<div class="admin-header">
    <strong>⚙ Administrace | Logo company</strong>
    <div>
        Přihlášen: <strong><?= htmlspecialchars($_SESSION['uzivatelske_jmeno']) ?></strong>
        <a href="index.php">← Zpět na eshop</a>
        <a href="profil.php">👤 Profil</a>
        <a href="odhlaseni.php">Odhlásit</a>
    </div>
</div>

<div class="admin-wrap">
    <h1>📦 Správa produktů</h1>

    <!-- Statistiky -->
    <div class="stats">
        <div class="stat-box">
            <div class="cislo"><?= count($produkty) ?></div>
            <div class="label">Produktů v katalogu</div>
        </div>
        <div class="stat-box">
            <div class="cislo"><?= $pocetUzivatelu ?></div>
            <div class="label">Registrovaných uživatelů</div>
        </div>
        <div class="stat-box">
            <div class="cislo"><?= $pocetObjednavek ?></div>
            <div class="label">Objednávek celkem</div>
        </div>
        <div class="stat-box">
            <div class="cislo"><?= number_format($trzby, 0, ',', ' ') ?> Kč</div>
            <div class="label">Celkové tržby</div>
        </div>
    </div>

    <!-- Flash zprávy -->
    <?php if ($uspech): ?><div class="msg msg-success">✅ <?= $uspech ?></div><?php endif; ?>
    <?php if ($chyba):  ?><div class="msg msg-error">❌ <?= htmlspecialchars($chyba) ?></div><?php endif; ?>

    <!-- Formulář přidání / úpravy produktu -->
    <div class="add-form <?= $editProdukt ? 'edit-mode' : '' ?>">
        <?php if ($editProdukt): ?>
            <h2>✏️ Upravit produkt #<?= $editProdukt['id'] ?></h2>
        <?php else: ?>
            <h2>➕ Přidat nový produkt</h2>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="akce" value="<?= $editProdukt ? 'upravit' : 'pridat' ?>">
            <?php if ($editProdukt): ?>
                <input type="hidden" name="id" value="<?= $editProdukt['id'] ?>">
            <?php endif; ?>

            <div class="form-row">
                <input type="text" name="nazev"
                       placeholder="Název produktu *" required
                       value="<?= htmlspecialchars($editProdukt['nazev'] ?? '') ?>">
                <input type="number" name="cena"
                       placeholder="Cena v Kč *" min="1" step="0.01" required
                       value="<?= htmlspecialchars($editProdukt['cena'] ?? '') ?>">
                <input type="url" name="obrazek"
                       placeholder="URL obrázku (nepovinné)"
                       value="<?= htmlspecialchars($editProdukt['obrazek'] ?? '') ?>">
            </div>
            <div class="form-row" style="margin-top:10px;">
                <textarea name="popis" placeholder="Popis produktu (nepovinné)"><?= htmlspecialchars($editProdukt['popis'] ?? '') ?></textarea>
            </div>
            <div class="btn-row">
                <button type="submit" class="btn-primary">
                    <?= $editProdukt ? '💾 Uložit změny' : '➕ Přidat produkt' ?>
                </button>
                <?php if ($editProdukt): ?>
                    <a href="admin.php" class="btn-secondary">✖ Zrušit úpravu</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Tabulka produktů -->
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Obrázek</th>
                    <th>Název</th>
                    <th>Cena</th>
                    <th>Přidáno</th>
                    <th>Akce</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($produkty as $p): ?>
                <tr <?= (isset($_GET['upravit']) && (int)$_GET['upravit'] === $p['id']) ? 'style="background:#eff6ff;"' : '' ?>>
                    <td><?= $p['id'] ?></td>
                    <td>
                        <?php if ($p['obrazek']): ?>
                            <img src="<?= htmlspecialchars($p['obrazek']) ?>" class="thumb" alt="">
                        <?php else: ?>
                            <span style="color:#aaa;">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?= htmlspecialchars($p['nazev']) ?></strong><br>
                        <small style="color:#888;"><?= mb_strimwidth(htmlspecialchars($p['popis']), 0, 70, '…') ?></small>
                    </td>
                    <td><strong><?= number_format($p['cena'], 0, ',', ' ') ?> Kč</strong></td>
                    <td><?= date('d.m.Y', strtotime($p['datum_pridani'])) ?></td>
                    <td style="white-space:nowrap;">
                        <a href="admin.php?upravit=<?= $p['id'] ?>" class="btn-edit">✏️ Upravit</a>
                        <a href="admin.php?smazat=<?= $p['id'] ?>"
                           onclick="return confirm('Opravdu smazat produkt „<?= addslashes(htmlspecialchars($p['nazev'])) ?>"?')"
                           class="btn-delete">🗑 Smazat</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($produkty)): ?>
                <tr><td colspan="6" style="text-align:center;color:#aaa;padding:30px;">Žádné produkty</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
