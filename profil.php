<?php
// ========================================
// profil.php – Profil přihlášeného uživatele
// ========================================
require_once 'db.php';

if (!jePrihlasen()) {
    header('Location: prihlaseni.php');
    exit;
}

$pdo    = getPDO();
$chyby  = [];
$aktivni_tab = 'profil'; // 'profil' nebo 'heslo'

// ── Načtení aktuálního uživatele ─────────────────────────────
$stmt = $pdo->prepare("SELECT * FROM uzivatele WHERE uzivatelske_jmeno = ?");
$stmt->execute([$_SESSION['uzivatelske_jmeno']]);
$uzivatel = $stmt->fetch();

if (!$uzivatel) {
    // Účet nenalezen – odhlásit
    header('Location: odhlaseni.php');
    exit;
}

// ── Zpracování formulářů ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $akce = $_POST['akce'] ?? '';

    // ── 1) Úprava základních údajů ────────────────────────────
    if ($akce === 'upravit_profil') {
        $aktivni_tab      = 'profil';
        $nove_jmeno       = trim($_POST['uzivatelske_jmeno'] ?? '');
        $novy_email       = trim($_POST['email'] ?? '');

        if ($nove_jmeno === '')
            $chyby[] = 'Uživatelské jméno nesmí být prázdné.';
        elseif (strlen($nove_jmeno) < 3)
            $chyby[] = 'Uživatelské jméno musí mít alespoň 3 znaky.';
        elseif (!preg_match('/^[a-zA-Z0-9_.\-]+$/', $nove_jmeno))
            $chyby[] = 'Jméno smí obsahovat jen písmena, čísla, _, . a -.';

        if ($novy_email === '' || !filter_var($novy_email, FILTER_VALIDATE_EMAIL))
            $chyby[] = 'Zadejte platný e-mail.';

        // Kontrola obsazenosti jména (pouze při změně)
        if (empty($chyby) && $nove_jmeno !== $uzivatel['uzivatelske_jmeno']) {
            $check = $pdo->prepare("SELECT id FROM uzivatele WHERE uzivatelske_jmeno = ? AND id != ?");
            $check->execute([$nove_jmeno, $uzivatel['id']]);
            if ($check->fetch())
                $chyby[] = 'Toto uživatelské jméno je již obsazeno.';
        }

        // Kontrola obsazenosti e-mailu (pouze při změně)
        if (empty($chyby) && $novy_email !== $uzivatel['email']) {
            $check = $pdo->prepare("SELECT id FROM uzivatele WHERE email = ? AND id != ?");
            $check->execute([$novy_email, $uzivatel['id']]);
            if ($check->fetch())
                $chyby[] = 'Tento e-mail je již registrován.';
        }

        if (empty($chyby)) {
            $stmt = $pdo->prepare(
                "UPDATE uzivatele SET uzivatelske_jmeno = ?, email = ? WHERE id = ?"
            );
            $stmt->execute([$nove_jmeno, $novy_email, $uzivatel['id']]);

            // Aktualizace session
            $_SESSION['uzivatelske_jmeno'] = $nove_jmeno;

            $_SESSION['flash'] = ['typ' => 'success', 'zprava' => 'Profil byl úspěšně uložen.'];
            header('Location: profil.php');
            exit;
        }

        // Zachovat zadané hodnoty při chybě
        $uzivatel['uzivatelske_jmeno'] = $nove_jmeno;
        $uzivatel['email']             = $novy_email;
    }

    // ── 2) Změna hesla ────────────────────────────────────────
    elseif ($akce === 'zmenit_heslo') {
        $aktivni_tab  = 'heslo';
        $stare_heslo  = $_POST['stare_heslo']  ?? '';
        $nove_heslo   = $_POST['nove_heslo']   ?? '';
        $heslo_znovu  = $_POST['heslo_znovu']  ?? '';

        if (!password_verify($stare_heslo, $uzivatel['heslo']))
            $chyby[] = 'Staré heslo není správné.';
        if (strlen($nove_heslo) < 6)
            $chyby[] = 'Nové heslo musí mít alespoň 6 znaků.';
        if ($nove_heslo !== $heslo_znovu)
            $chyby[] = 'Nové heslo a jeho potvrzení se neshodují.';

        if (empty($chyby)) {
            $hash = password_hash($nove_heslo, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE uzivatele SET heslo = ? WHERE id = ?");
            $stmt->execute([$hash, $uzivatel['id']]);

            $_SESSION['flash'] = ['typ' => 'success', 'zprava' => 'Heslo bylo úspěšně změněno.'];
            header('Location: profil.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Můj profil – Logo company</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { background: #f4f4f4; }

        /* ── Horní lišta ── */
        .user-bar {
            background: var(--black);
            color: var(--white);
            text-align: right;
            padding: 6px 24px;
            font-size: 13px;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }
        .user-bar a { color: #ccc; text-decoration: none; transition: color .2s; }
        .user-bar a:hover { color: var(--white); }
        .admin-btn {
            background: var(--red, #e00);
            color: var(--white) !important;
            padding: 3px 11px;
            border-radius: 4px;
            font-weight: 600;
        }

        /* ── Layout ── */
        .page-wrap {
            max-width: 680px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .page-title {
            font-size: 26px;
            font-weight: 800;
            margin: 0 0 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* ── Avatar placeholder ── */
        .avatar {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: var(--black, #111);
            color: #fff;
            font-size: 28px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px;
            text-transform: uppercase;
            flex-shrink: 0;
        }

        /* ── Flash ── */
        .flash-msg { padding: 13px 18px; border-radius: 8px; margin-bottom: 20px; font-weight: 500; }
        .flash-success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
        .flash-error   { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

        /* ── Karty ── */
        .card {
            background: #fff;
            border-radius: 14px;
            padding: 30px 34px;
            box-shadow: 0 2px 18px rgba(0,0,0,.07);
            margin-bottom: 24px;
        }
        .card-title {
            font-size: 17px;
            font-weight: 700;
            margin: 0 0 22px;
            padding-bottom: 14px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* ── Formulář ── */
        .form-group { margin-bottom: 18px; }
        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #666;
            text-transform: uppercase;
            letter-spacing: .5px;
            margin-bottom: 7px;
        }
        .form-group input {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
            font-family: inherit;
            box-sizing: border-box;
            background: #fafafa;
            transition: border-color .18s, box-shadow .18s;
        }
        .form-group input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,.12);
            background: #fff;
        }
        .form-group input[readonly] {
            background: #f0f0f0;
            color: #888;
            cursor: not-allowed;
        }
        .field-hint {
            font-size: 12px;
            color: #999;
            margin-top: 5px;
        }

        /* ── Chyby ── */
        .errors {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .errors ul { margin: 6px 0 0 18px; padding: 0; }
        .errors li { margin-bottom: 4px; }

        /* ── Tlačítka ── */
        .btn {
            display: inline-block;
            padding: 10px 22px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: opacity .18s, transform .1s;
        }
        .btn:hover  { opacity: .87; }
        .btn:active { transform: scale(.97); }
        .btn-save     { background: #2563eb; color: #fff; }
        .btn-password { background: #7c3aed; color: #fff; }
        .btn-danger   { background: var(--red, #dc2626); color: #fff; }

        /* ── Readonly info ── */
        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f5f5f5;
            font-size: 14px;
        }
        .info-row:last-child { border-bottom: none; }
        .info-label { color: #888; font-size: 13px; }
        .info-value { font-weight: 600; }
        .badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 99px;
            font-size: 12px;
            font-weight: 700;
        }
        .badge-admin { background: #fef2f2; color: #dc2626; border: 1px solid #fca5a5; }
        .badge-user  { background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; }
    </style>
</head>
<body>

<!-- Horní lišta -->
<div class="user-bar">
    <span>Přihlášen: <strong><?= htmlspecialchars($_SESSION['uzivatelske_jmeno']) ?></strong></span>
    <?php if (jeAdmin()): ?>
        <a href="admin.php" class="admin-btn">⚙ Administrace</a>
    <?php endif; ?>
    <a href="kosik.php">🛒 Košík</a>
    <a href="index.php">🏠 Domů</a>
    <a href="odhlaseni.php">Odhlásit se</a>
</div>

<div class="page-wrap">

    <?php if (isset($_SESSION['flash'])): ?>
        <div class="flash-msg flash-<?= $_SESSION['flash']['typ'] ?>">
            <?= htmlspecialchars($_SESSION['flash']['zprava']) ?>
        </div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <div class="page-title">
        <span style="font-size:30px;">👤</span> Můj profil
    </div>

    <!-- ── Přehled účtu ──────────────────────────────────────── -->
    <div class="card">
        <div class="card-title">📋 Přehled účtu</div>

        <div style="text-align:center;margin-bottom:18px;">
            <div class="avatar"><?= mb_substr($uzivatel['uzivatelske_jmeno'], 0, 1) ?></div>
        </div>

        <div class="info-row">
            <span class="info-label">Uživatelské jméno</span>
            <span class="info-value"><?= htmlspecialchars($uzivatel['uzivatelske_jmeno']) ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">E-mail</span>
            <span class="info-value"><?= htmlspecialchars($uzivatel['email']) ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Role</span>
            <span class="info-value">
                <?php if (jeAdmin()): ?>
                    <span class="badge badge-admin">⚙ Administrátor</span>
                <?php else: ?>
                    <span class="badge badge-user">👤 Uživatel</span>
                <?php endif; ?>
            </span>
        </div>
    </div>

    <!-- ── Úprava profilu ────────────────────────────────────── -->
    <div class="card">
        <div class="card-title">✏ Upravit údaje</div>

        <?php if (!empty($chyby) && $aktivni_tab === 'profil'): ?>
            <div class="errors">
                <strong>Opravte chyby:</strong>
                <ul><?php foreach ($chyby as $ch): ?><li><?= htmlspecialchars($ch) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <input type="hidden" name="akce" value="upravit_profil">

            <div class="form-group">
                <label for="uzivatelske_jmeno">Uživatelské jméno</label>
                <input type="text"
                       id="uzivatelske_jmeno"
                       name="uzivatelske_jmeno"
                       value="<?= htmlspecialchars($uzivatel['uzivatelske_jmeno']) ?>"
                       minlength="3"
                       maxlength="60"
                       required>
                <p class="field-hint">Povolená písmena, čísla, _, . a - (min. 3 znaky)</p>
            </div>

            <div class="form-group">
                <label for="email">E-mailová adresa</label>
                <input type="email"
                       id="email"
                       name="email"
                       value="<?= htmlspecialchars($uzivatel['email']) ?>"
                       required>
            </div>

            <button type="submit" class="btn btn-save">💾 Uložit změny</button>
        </form>
    </div>

    <!-- ── Změna hesla ───────────────────────────────────────── -->
    <div class="card">
        <div class="card-title">🔒 Změna hesla</div>

        <?php if (!empty($chyby) && $aktivni_tab === 'heslo'): ?>
            <div class="errors">
                <strong>Opravte chyby:</strong>
                <ul><?php foreach ($chyby as $ch): ?><li><?= htmlspecialchars($ch) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <input type="hidden" name="akce" value="zmenit_heslo">

            <div class="form-group">
                <label for="stare_heslo">Stávající heslo</label>
                <input type="password"
                       id="stare_heslo"
                       name="stare_heslo"
                       autocomplete="current-password"
                       required>
            </div>

            <div class="form-group">
                <label for="nove_heslo">Nové heslo</label>
                <input type="password"
                       id="nove_heslo"
                       name="nove_heslo"
                       autocomplete="new-password"
                       minlength="6"
                       required
                       oninput="kontrolaHesla()">
                <p class="field-hint">Minimálně 6 znaků</p>
            </div>

            <div class="form-group">
                <label for="heslo_znovu">Nové heslo znovu</label>
                <input type="password"
                       id="heslo_znovu"
                       name="heslo_znovu"
                       autocomplete="new-password"
                       required
                       oninput="kontrolaHesla()">
                <p class="field-hint" id="shoda-hint" style="display:none;"></p>
            </div>

            <button type="submit" class="btn btn-password">🔑 Změnit heslo</button>
        </form>
    </div>

</div><!-- /page-wrap -->

<script>
// Živá kontrola shody hesel
function kontrolaHesla() {
    const a    = document.getElementById('nove_heslo').value;
    const b    = document.getElementById('heslo_znovu').value;
    const hint = document.getElementById('shoda-hint');
    if (b.length === 0) { hint.style.display = 'none'; return; }
    hint.style.display = 'block';
    if (a === b) {
        hint.textContent = '✓ Hesla se shodují';
        hint.style.color = '#16a34a';
    } else {
        hint.textContent = '✗ Hesla se neshodují';
        hint.style.color = '#dc2626';
    }
}
</script>

</body>
</html>
