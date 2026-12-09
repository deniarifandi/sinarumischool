<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bulk Print Report Card - <?= esc($class['class_name'] ?? '') ?></title>
    <style>
        :root {
            --bg: #f3f4f6;
            --card: #ffffff;
            --line: #dbe2ea;
            --text: #1f2937;
            --muted: #6b7280;
            --primary: #2563eb;
            --primary-soft: #eff6ff;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: var(--bg);
            color: var(--text);
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: rgba(255,255,255,.96);
            border-bottom: 1px solid var(--line);
            padding: 12px 16px;
            box-shadow: 0 1px 2px rgba(0,0,0,.04);
        }
        .toolbar-inner {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .title {
            font-size: 16px;
            font-weight: 700;
            margin: 0 0 2px 0;
        }
        .subtitle {
            font-size: 12px;
            color: var(--muted);
        }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .btn {
            border: 1px solid var(--line);
            background: #fff;
            color: var(--text);
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn:hover { background: #f9fafb; }
        .btn-primary {
            background: var(--primary);
            border-color: var(--primary);
            color: #fff;
        }
        .btn-primary:hover { background: #1d4ed8; }
        .meta-pill {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            font-size: 12px;
            color: #374151;
            margin-right: 6px;
            margin-top: 6px;
        }
        .wrap {
            max-width: 1400px;
            margin: 16px auto;
            padding: 0 16px 24px;
        }
        .note {
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 12px;
            margin-bottom: 14px;
        }
        .sheet {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 12px;
            margin-bottom: 18px;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(0,0,0,.03);
        }
        .sheet-head {
            padding: 10px 14px;
            border-bottom: 1px solid #eef2f7;
            background: #fafcff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .sheet-name {
            font-weight: 700;
            font-size: 14px;
        }
        .sheet-sub {
            font-size: 12px;
            color: var(--muted);
        }
        .sheet-actions { display: flex; gap: 8px; align-items: center; }
        .frame-wrap {
            background: #fff;
        }
        iframe.report-frame {
            width: 100%;
            border: 0;
            min-height: 1000px;
            display: block;
            background: #fff;
            overflow: hidden !important;
        }
        .loading {
            padding: 24px;
            font-size: 13px;
            color: var(--muted);
        }
        @media print {
            body { background: #fff; }
            .toolbar, .note { display: none !important; }
            .wrap { max-width: none; margin: 0; padding: 0; }
            .sheet {
                border: 0;
                border-radius: 0;
                box-shadow: none;
                margin: 0;
                break-after: page;
                page-break-after: always;
            }
            .sheet:last-child {
                break-after: auto;
                page-break-after: auto;
            }
            .sheet-head { display: none !important; }
            .sheet-subprint {
                display: none !important;
            }
            iframe.report-frame {
                overflow: hidden !important;
            }
        }
    </style>
</head>
<body>
    <?php $type = $type ?? 'nilai'; ?>
    <div class="toolbar">
        <div class="toolbar-inner">
            <div>
                <div class="title">Bulk Print <?= $type === 'holistic' ? 'Lampiran (Holistic)' : 'Raport Nilai' ?></div>
                <div class="subtitle">
                    <?= esc($class['grade_name'] ?? '') ?> - <?= esc($class['class_name'] ?? '') ?>
                    &middot; <?= esc($term['academic_year_name'] ?? '') ?> / Term <?= esc($term['name'] ?? '') ?>
                </div>
                <div>
                    <span class="meta-pill"><?= count($students ?? []) ?> siswa</span>
                    <span class="meta-pill">Term ID: <?= (int) ($term['id'] ?? 0) ?></span>
                    <span class="meta-pill"><?= $type === 'holistic' ? 'Lampiran / Holistic' : 'Raport Nilai' ?></span>
                </div>
            </div>
            <div class="actions">
                <a class="btn" href="<?= esc(base_url('report-card/class/' . (int) ($class['id'] ?? 0)), 'attr') ?>">&#8592; Kembali</a>
                <button type="button" id="print-all-button" class="btn btn-primary" onclick="window.printBulkReports ? window.printBulkReports() : window.print()" disabled>&#128424; Memuat laporan (0/<?= count($students ?? []) ?>)</button>
            </div>
        </div>
    </div>

    <div class="wrap">
        <div class="note">
            <span id="bulk-load-status">Menyiapkan <?= count($students ?? []) ?> raport...</span>
            Halaman ini memuat <strong><?= $type === 'holistic' ? 'lampiran (Holistic Progress Report)' : 'raport nilai' ?></strong> tiap siswa yang dipilih. Tombol Print Semua aktif setelah seluruh raport siap.
            Untuk hasil paling rapi, gunakan pengaturan print browser: <strong>A4</strong>, margin default/minimum sesuai kebutuhan.
        </div>

        <?php if (empty($students)): ?>
            <div class="sheet"><div class="loading">Tidak ada siswa dipilih / siswa tidak valid untuk kelas ini.</div></div>
        <?php else: ?>
            <?php foreach (($students ?? []) as $i => $st): ?>
                <?php
                    $sid = (int) $st['id'];
                    $url = base_url('report-card/student/' . $sid) . '?class_id=' . (int) ($class['id'] ?? 0) . '&term_id=' . (int) ($term['id'] ?? 0) . '&part=' . rawurlencode($type);
                ?>
                <div class="sheet" id="sheet-<?= $sid ?>">
                    <div class="sheet-head">
                        <div>
                            <div class="sheet-name"><?= ($i + 1) ?>. <?= esc($st['name'] ?? '-') ?></div>
                            <div class="sheet-sub">Student ID: <?= $sid ?></div>
                        </div>
                    </div>
                    <div class="frame-wrap">
                        <iframe class="report-frame" src="<?= esc($url, 'attr') ?>" title="Report <?= esc($st['name'] ?? (string)$sid, 'attr') ?>" loading="eager" scrolling="no"></iframe>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script>
    (function () {
        var frames = Array.prototype.slice.call(document.querySelectorAll('iframe.report-frame'));
        var loadedCount = 0;
        var printTriggered = false;
        var nativePrintTriggered = false;
        var printButton = document.getElementById('print-all-button');
        var loadStatus = document.getElementById('bulk-load-status');

        function updateLoadStatus() {
            if (printButton) {
                if (frames.length > 0 && loadedCount < frames.length) {
                    printButton.disabled = true;
                    printButton.textContent = 'Memuat laporan (' + loadedCount + '/' + frames.length + ')';
                } else {
                    printButton.disabled = false;
                    printButton.textContent = '🖨 Print Semua';
                }
            }
            if (loadStatus) {
                loadStatus.textContent = loadedCount < frames.length
                    ? 'Laporan siap ' + loadedCount + ' dari ' + frames.length + '. Menunggu sisanya selesai dimuat.'
                    : 'Semua ' + frames.length + ' raport sudah siap dicetak.';
            }
        }

        function resizeFrame(frame) {
            try {
                var doc = frame.contentDocument || frame.contentWindow.document;
                if (!doc) return;
                var body = doc.body;
                var html = doc.documentElement;

                // Prevent inner scrollbars from appearing/being printed.
                if (html) {
                    html.style.overflow = 'hidden';
                    html.style.overflowX = 'hidden';
                    html.style.overflowY = 'hidden';
                    html.style.height = 'auto';
                }
                if (body) {
                    body.style.overflow = 'hidden';
                    body.style.overflowX = 'hidden';
                    body.style.overflowY = 'hidden';
                    body.style.height = 'auto';
                }
                frame.style.overflow = 'hidden';
                frame.setAttribute('scrolling', 'no');

                var h = Math.max(
                    body ? body.scrollHeight : 0,
                    body ? body.offsetHeight : 0,
                    html ? html.scrollHeight : 0,
                    html ? html.offsetHeight : 0
                );
                if (h && h > 300) {
                    frame.style.height = (h + 40) + 'px';
                }
            } catch (e) {
                // ignore cross-frame errors (should not happen same-origin)
            }
        }

        function buildPrintableHtml() {
            // Build one combined document so internal page-breaks (e.g. LEVEL OF PROFICIENCY)
            // work correctly. Printing the parent page with iframes can ignore breaks inside iframes.
            var firstDoc = null;
            for (var i = 0; i < frames.length; i++) {
                try {
                    var d = frames[i].contentDocument || frames[i].contentWindow.document;
                    if (d && d.body) { firstDoc = d; break; }
                } catch (e) {}
            }
            if (!firstDoc) return null;

            var headHtml = '';
            try {
                // Copy styles/links from the first report.
                var headNodes = firstDoc.head ? firstDoc.head.querySelectorAll('style, link[rel="stylesheet"]') : [];
                headNodes.forEach(function (n) { headHtml += n.outerHTML + '\n'; });
            } catch (e) {}

            var bodyParts = [];
            frames.forEach(function (frame, idx) {
                try {
                    var doc = frame.contentDocument || frame.contentWindow.document;
                    if (!doc || !doc.body) return;
                    // Clone body content and remove no-print controls.
                    var clone = doc.body.cloneNode(true);
                    clone.querySelectorAll('.no-print, .print-button, script').forEach(function (el) { el.remove(); });
                    bodyParts.push(
                        '<div class="bulk-report-page" style="page-break-after: always; break-after: page;">' +
                        clone.innerHTML +
                        '</div>'
                    );
                } catch (e) {}
            });

            if (bodyParts.length === 0) return null;

            // Remove last forced page break.
            var last = bodyParts.length - 1;
            bodyParts[last] = bodyParts[last].replace('page-break-after: always; break-after: page;', 'page-break-after: auto; break-after: auto;');

            return '<!DOCTYPE html><html><head><meta charset="utf-8">' +
                headHtml +
                '<style>' +
                'html,body{margin:0;padding:0;background:#fff;overflow:visible !important;}' +
                '.bulk-report-page{background:#fff;}' +
                '@media print{.bulk-report-page{page-break-after:always;break-after:page;}.bulk-report-page:last-child{page-break-after:auto;break-after:auto;}}' +
                '</style>' +
                '</head><body>' + bodyParts.join('\n') + '</body></html>';
        }

        function doPrint() {
            if (printTriggered) return;
            if (loadedCount < frames.length) {
                updateLoadStatus();
                return;
            }
            printTriggered = true;

            function printOnce() {
                if (nativePrintTriggered) return;
                nativePrintTriggered = true;
                window.print();
            }

            frames.forEach(resizeFrame);

            var html = buildPrintableHtml();
            if (!html) {
                printOnce();
                return;
            }

            // Render combined printable document in the current window.
            // This avoids popup blockers and avoids iframe print issues (scrollbars/page-breaks).
            document.open();
            document.write(html);
            document.close();

            window.onload = function () {
                setTimeout(printOnce, 600);
            };
            // Fallback if onload doesn't fire after document.write in some browsers.
            setTimeout(function () {
                try { printOnce(); } catch (e) {}
            }, 1200);
        }

        function hookFrame(frame) {
            frame.addEventListener('load', function () {
                if (frame.dataset.reportReady === '1') return;
                resizeFrame(frame);
                // Some report pages (charts/fonts) settle a bit later.
                setTimeout(function () { resizeFrame(frame); }, 400);
                setTimeout(function () { resizeFrame(frame); }, 1200);
                setTimeout(function () { resizeFrame(frame); }, 2500);
                setTimeout(function () {
                    if (frame.dataset.reportReady === '1') return;
                    frame.dataset.reportReady = '1';
                    loadedCount++;
                    updateLoadStatus();
                }, 500);
            });
        }

        frames.forEach(hookFrame);

        // Manual print button should use combined print too.
        window.printBulkReports = function () {
            doPrint();
        };

        window.addEventListener('beforeprint', function () {
            frames.forEach(resizeFrame);
        });
        updateLoadStatus();
    })();
    </script>
</body>
</html>
