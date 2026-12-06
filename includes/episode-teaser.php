<?php
// Teaser-pagina voor een aflevering met status 'upcoming'.
// Wordt geïncludeerd door episode.php met $conn en $ep (incl. season_title / season_number / season_id).
// Toont titel, teaser, cover en — als er een releasemoment is — een live countdown. De tekst zelf wordt nooit meegestuurd.

$relTs   = episodeReleaseTs($ep);
$hasCd   = $relTs !== null && $relTs > time();
$epId    = (int)$ep['id'];

$cover = $conn->query("SELECT image FROM episode_covers WHERE episode_id = $epId ORDER BY position = 'start' DESC, sort_order ASC, id ASC LIMIT 1");
$cover = $cover ? $cover->fetch_assoc() : null;
$coverSrc = ($cover && file_exists(__DIR__ . '/../uploads/covers/ep_' . $epId . '/' . $cover['image']))
    ? 'uploads/covers/ep_' . $epId . '/' . $cover['image'] : '';

// Vorige gepubliceerde aflevering in dit seizoen, om de lezer een "lees eerst dit"-link te geven
$sid  = (int)$ep['season_id'];
$prev = $conn->query("
    SELECT id, number, title FROM episodes
    WHERE season_id = $sid AND status = 'published' AND (sort_order < " . (int)$ep['sort_order'] . " OR (sort_order = " . (int)$ep['sort_order'] . " AND number < " . (int)$ep['number'] . "))
    ORDER BY sort_order DESC, number DESC LIMIT 1
")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Binnenkort: <?= htmlspecialchars($ep['title']) ?> — The Greatest Journey</title>
    <?php include __DIR__ . '/fonts.php'; ?>
    <link rel="stylesheet" href="styles.css">
    <style>
    .tz-page { background: #0b0a12; color: #e8e4f0; min-height: 100vh; }
    .tz-hero {
        position: relative; overflow: hidden;
        min-height: calc(100vh - var(--nav-h, 64px));
        display: flex; align-items: center; justify-content: center;
        padding: 60px 20px 80px; text-align: center;
    }
    .tz-bg {
        position: absolute; inset: -40px;
        background-size: cover; background-position: center;
        filter: blur(18px) brightness(.35) saturate(1.2);
        transform: scale(1.08);
    }
    .tz-bg-plain { background: radial-gradient(ellipse at 50% 30%, rgba(124,58,237,.35) 0%, transparent 60%), #0b0a12; filter: none; }
    .tz-hero::after {
        content: ''; position: absolute; inset: 0;
        background: linear-gradient(180deg, rgba(11,10,18,.2) 0%, rgba(11,10,18,.85) 100%);
    }
    .tz-inner { position: relative; z-index: 1; max-width: 760px; width: 100%; }
    .tz-cover {
        display: block; margin: 0 auto 28px;
        max-width: min(340px, 80vw); max-height: 46vh; width: auto; height: auto;
        border-radius: 10px;
        box-shadow: 0 20px 70px rgba(0,0,0,.7), 0 0 0 1px rgba(255,255,255,.08);
        filter: saturate(.9);
    }
    .tz-badge {
        display: inline-flex; align-items: center; gap: 8px;
        font-size: .68rem; font-weight: 800; letter-spacing: .18em; text-transform: uppercase;
        color: #c4b5fd; background: rgba(124,58,237,.18);
        border: 1px solid rgba(124,58,237,.45); border-radius: 100px;
        padding: 6px 16px; margin-bottom: 18px;
    }
    .tz-badge .dot { width: 7px; height: 7px; border-radius: 50%; background: #a78bfa; animation: tz-pulse 1.6s ease-in-out infinite; }
    @keyframes tz-pulse { 0%,100% { opacity: .35; transform: scale(.85); } 50% { opacity: 1; transform: scale(1.15); } }
    .tz-eyebrow { font-size: .8rem; color: var(--gold, #d4af37); font-weight: 700; letter-spacing: .08em; margin-bottom: 8px; }
    .tz-title {
        font-family: var(--font-display); font-weight: 700;
        font-size: clamp(1.8rem, 5vw, 3.2rem); line-height: 1.1; color: #fff;
        margin: 0 0 16px; text-shadow: 0 4px 30px rgba(124,58,237,.45);
    }
    .tz-desc { font-size: .98rem; line-height: 1.75; color: rgba(232,228,240,.72); max-width: 600px; margin: 0 auto 34px; }

    .tz-cd { display: flex; justify-content: center; gap: 12px; margin-bottom: 14px; }
    .tz-cd-box {
        min-width: 88px; padding: 16px 10px 12px;
        background: rgba(255,255,255,.04);
        border: 1px solid rgba(124,58,237,.35); border-radius: 14px;
        backdrop-filter: blur(6px);
    }
    .tz-cd-val { display: block; font-size: 2.4rem; font-weight: 900; line-height: 1; color: #fff; font-variant-numeric: tabular-nums; }
    .tz-cd-unit { display: block; margin-top: 6px; font-size: .62rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: rgba(255,255,255,.4); }
    .tz-when { font-size: .82rem; color: rgba(255,255,255,.45); margin-bottom: 34px; }
    .tz-when strong { color: rgba(255,255,255,.8); }
    .tz-released { font-size: 1.2rem; font-weight: 800; color: var(--gold, #d4af37); margin-bottom: 34px; }
    .tz-nodate { font-size: .95rem; color: rgba(255,255,255,.55); margin-bottom: 34px; }

    .tz-actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
    .tz-btn {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 11px 20px; border-radius: 12px; text-decoration: none;
        font-size: .84rem; font-weight: 700; transition: all .15s;
        border: 1px solid rgba(255,255,255,.15); color: rgba(255,255,255,.8); background: rgba(255,255,255,.05);
    }
    .tz-btn:hover { background: rgba(255,255,255,.12); color: #fff; }
    .tz-btn-primary { background: #7c3aed; border-color: #7c3aed; color: #fff; }
    .tz-btn-primary:hover { background: #6d28d9; }

    @media (max-width: 520px) {
        .tz-cd { gap: 7px; }
        .tz-cd-box { min-width: 64px; padding: 12px 6px 10px; }
        .tz-cd-val { font-size: 1.7rem; }
    }
    </style>
</head>
<body class="page tz-page">
<?php include __DIR__ . '/navbar.php'; ?>

<section class="tz-hero">
    <?php if ($coverSrc): ?>
    <div class="tz-bg" style="background-image:url('<?= htmlspecialchars($coverSrc) ?>')"></div>
    <?php else: ?>
    <div class="tz-bg tz-bg-plain"></div>
    <?php endif; ?>

    <div class="tz-inner">
        <?php if ($coverSrc): ?>
        <img class="tz-cover" src="<?= htmlspecialchars($coverSrc) ?>" alt="Cover <?= htmlspecialchars($ep['title']) ?>">
        <?php endif; ?>

        <div class="tz-badge"><span class="dot"></span> Binnenkort</div>
        <div class="tz-eyebrow">Seizoen <?= (int)$ep['season_number'] ?> — <?= htmlspecialchars($ep['season_title']) ?> · Aflevering <?= (int)$ep['number'] ?></div>
        <h1 class="tz-title"><?= htmlspecialchars($ep['title']) ?></h1>
        <?php if (!empty($ep['description'])): ?>
        <p class="tz-desc"><?= nl2br(htmlspecialchars($ep['description'])) ?></p>
        <?php endif; ?>

        <?php if ($hasCd): ?>
        <div class="tz-cd" id="tz-cd" data-ts="<?= $relTs * 1000 ?>">
            <div class="tz-cd-box"><span class="tz-cd-val" data-u="d">--</span><span class="tz-cd-unit">dagen</span></div>
            <div class="tz-cd-box"><span class="tz-cd-val" data-u="h">--</span><span class="tz-cd-unit">uren</span></div>
            <div class="tz-cd-box"><span class="tz-cd-val" data-u="m">--</span><span class="tz-cd-unit">min</span></div>
            <div class="tz-cd-box"><span class="tz-cd-val" data-u="s">--</span><span class="tz-cd-unit">sec</span></div>
        </div>
        <div class="tz-when" id="tz-when">Verschijnt op <strong><?= date('d-m-Y', $relTs) ?> om <?= date('H:i', $relTs) ?></strong></div>
        <?php else: ?>
        <div class="tz-nodate">🔒 Deze aflevering verschijnt binnenkort. De releasedatum wordt nog bekendgemaakt.</div>
        <?php endif; ?>

        <div class="tz-actions">
            <?php if ($prev): ?>
            <a class="tz-btn tz-btn-primary" href="episode.php?id=<?= (int)$prev['id'] ?>">📖 Lees eerst Afl. <?= (int)$prev['number'] ?>: <?= htmlspecialchars($prev['title']) ?></a>
            <?php endif; ?>
            <a class="tz-btn" href="seasons.php#sn-<?= $sid ?>">← Terug naar seizoen</a>
        </div>
    </div>
</section>

<?php if ($hasCd): ?>
<script>
(function() {
    const el = document.getElementById('tz-cd');
    const target = +el.dataset.ts;
    const pad = n => String(n).padStart(2, '0');
    let timer;
    function tick() {
        const diff = target - Date.now();
        if (diff <= 0) {
            clearInterval(timer);
            el.outerHTML = '<div class="tz-released">🎉 De aflevering is uit!</div>';
            document.getElementById('tz-when')?.remove();
            // Server publiceert hem bij de volgende request; max. 1 reload per minuut (klokverschil-vangnet)
            const last = +sessionStorage.getItem('tgj_cd_reload') || 0;
            if (Date.now() - last > 60000) {
                sessionStorage.setItem('tgj_cd_reload', Date.now());
                setTimeout(() => location.reload(), 2000);
            }
            return;
        }
        const t = { d: Math.floor(diff / 86400000), h: Math.floor(diff % 86400000 / 3600000), m: Math.floor(diff % 3600000 / 60000), s: Math.floor(diff % 60000 / 1000) };
        el.querySelectorAll('[data-u]').forEach(v => { v.textContent = pad(t[v.dataset.u]); });
    }
    tick(); timer = setInterval(tick, 1000);
})();
</script>
<?php endif; ?>
</body>
</html>
