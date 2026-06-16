<?php
// ========================================
// admin.php – Správa produktů (jen admin)
// ========================================
require_once 'db.php';

if (!jePrihlasen() || !jeAdmin()) {
    header('Location: index.php');
    exit;
}

$pdo = getPDO();

// ── Smazání produktu ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['akce'] ?? '') === 'smazat') {
    $id = (int)$_POST['id'];
    $stmt = $pdo->prepare("DELETE FROM produkty WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['flash'] = ['typ' => 'success', 'zprava' => 'Produkt byl úspěšně smazán.'];
    header('Location: admin.php');
    exit;
}

$produkty = $pdo->query("SELECT * FROM produkty ORDER BY datum_pridani DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrace – Logo company</title>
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

        .admin-wrap {
            max-width: 1100px;
            margin: 36px auto;
            padding: 0 20px;
        }

        .admin-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
        }
        .admin-head h1 { margin: 0; font-size: 24px; }

        /* Flash */
        .flash-msg { padding: 12px 18px; border-radius: 8px; margin-bottom: 18px; font-weight: 500; }
        .flash-success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
        .flash-error   { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

        /* Buttons */
        .btn {
            display: inline-block;
            padding: 7px 15px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: opacity .18s;
            line-height: 1.4;
        }
        .btn:hover { opacity: .82; }
        .btn-edit   { background: #2563eb; color: #fff; }
        .btn-delete { background: var(--red, #e00); color: #fff; }
        .btn-add    { background: #16a34a; color: #fff; font-size: 14px; padding: 9px 20px; }

        /* Table */
        .prod-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 14px rgba(0,0,0,.07);
        }
        .prod-table th {
            background: #1a1a1a;
            color: #fff;
            padding: 13px 16px;
            text-align: left;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .6px;
        }
        .prod-table td {
            padding: 11px 16px;
            border-bottom: 1px solid #f0f0f0;
            vertical-align: middle;
            font-size: 14px;
        }
        .prod-table tr:last-child td { border-bottom: none; }
        .prod-table tr:hover td { background: #fafafa; }

        .prod-img {
            width: 56px;
            height: 56px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #eee;
        }
        .prod-name { font-weight: 600; }
        .prod-price { white-space: nowrap; font-weight: 700; color: #1a1a1a; }
        .prod-date  { color: #888; font-size: 13px; white-space: nowrap; }

        .actions { display: flex; gap: 8px; align-items: center; }
        .actions form { margin: 0; }

        .empty-row td { text-align: center; color: #aaa; padding: 50px !important; font-size: 15px; }
    </style>
</head>
<body>

<div class="topbar">
    <span>⚙ Administrace | Přihlášen jako <strong><?= htmlspecialchars($_SESSION['uzivatelske_jmeno']) ?></strong></span>
    <a href="index.php">← Zpět na eshop</a>
</div>

<div class="admin-wrap">

    <?php if (isset($_SESSION['flash'])): ?>
        <div class="flash-msg flash-<?= $_SESSION['flash']['typ'] ?>">
            <?= htmlspecialchars($_SESSION['flash']['zprava']) ?>
        </div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <div class="admin-head">
        <h1>📦 Správa produktů</h1>
        <a href="pridat-produkt.php" class="btn btn-add">+ Přidat produkt</a>
    </div>

    <table class="prod-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Foto</th>
                <th>Název</th>
                <th>Cena</th>
                <th>Přidáno</th>
                <th>Akce</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($produkty)): ?>
                <tr class="empty-row"><td colspan="6">Žádné produkty zatím nejsou.</td></tr>
            <?php else: ?>
                <?php foreach ($produkty as $p): ?>
                <tr>
                    <td style="color:#aaa;"><?= $p['id'] ?></td>
                    <td>
                        <img src="<?= htmlspecialchars($p['obrazek']) ?>"
                             alt="<?= htmlspecialchars($p['nazev']) ?>"
                             class="prod-img"
                             onerror="this.src='https://via.placeholder.com/56/eee/aaa?text=?'">
                    </td>
                    <td class="prod-name"><?= htmlspecialchars($p['nazev']) ?></td>
                    <td class="prod-price"><?= number_format($p['cena'], 0, ',', ' ') ?> Kč</td>
                    <td class="prod-date"><?= date('d.m.Y', strtotime($p['datum_pridani'])) ?></td>
                    <td>
                        <div class="actions">
                            <a href="upravit-produkt.php?id=<?= $p['id'] ?>" class="btn btn-edit">✏ Upravit</a>

                            <form method="POST"
                                  onsubmit="return confirm('Opravdu smazat produkt\n„<?= htmlspecialchars(addslashes($p['nazev'])) ?>"?\n\nTato akce je nevratná.')">
                                <input type="hidden" name="akce" value="smazat">
                                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                <button type="submit" class="btn btn-delete">🗑 Smazat</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

</div>
</body>
</html>
