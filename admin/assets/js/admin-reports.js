/**
 * RK ADMIN — REPORT EXPORTS (Excel, PDF, Print) and the overview chart
 *
 * Reads the tables rendered by reports.php (.js-report-table inside #rkReport).
 * Each cell carries data-x (the plain value) and data-n (when it is a number),
 * so Excel gets real numbers and the PDF matches what is on screen.
 * Columns marked .rk-noexport (buttons) are left out; .rk-export-only columns
 * are hidden on screen but included in downloads.
 */
(function () {
    'use strict';

    var report = document.getElementById('rkReport');
    if (!report) { return; }

    var meta = {
        store:  report.getAttribute('data-store') || 'Clothing Store',
        title:  report.getAttribute('data-title') || 'Report',
        period: report.getAttribute('data-period') || '',
        file:   report.getAttribute('data-file') || 'rk-report'
    };

    function generatedAt() {
        return new Date().toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    }

    /** Every report table as { name, head, body, foot, numeric[] } */
    function collectTables() {
        return Array.prototype.map.call(report.querySelectorAll('.js-report-table'), function (table) {
            var keep = function (cell) { return !cell.classList.contains('rk-noexport'); };
            var head = Array.prototype.filter.call(table.querySelectorAll('thead th'), keep)
                .map(function (th) { return th.textContent.trim(); });
            var numeric = Array.prototype.filter.call(table.querySelectorAll('thead th'), keep)
                .map(function (th) { return th.classList.contains('rk-num'); });
            var readRow = function (tr) {
                return Array.prototype.filter.call(tr.children, keep).map(function (td) {
                    var raw = td.getAttribute('data-x');
                    if (raw === null) { raw = td.textContent.trim(); }
                    return td.getAttribute('data-n') ? Number(raw) : raw;
                });
            };
            return {
                name: table.getAttribute('data-sheet') || meta.title,
                head: head,
                numeric: numeric,
                body: Array.prototype.map.call(table.querySelectorAll('tbody tr'), readRow),
                foot: Array.prototype.map.call(table.querySelectorAll('tfoot tr'), readRow)
            };
        });
    }

    /** Money columns: numeric columns whose header is not a count or a percentage. */
    function moneyColumns(t) {
        return t.head.map(function (h, i) {
            return t.numeric[i] && !/^(#|pcs|orders|delivered|cancelled|open|paid|pending|refunded|pieces|alert threshold|customers|share|rate|all-time)/i.test(h);
        });
    }

    function nothingToExport(tables) {
        if (tables.length && tables.some(function (t) { return t.body.length; })) { return false; }
        window.rkAlert('There is nothing to download for this period. Try a wider date range.');
        return true;
    }

    /* ---------------------------------------------------------------- Excel */
    function exportExcel() {
        if (!window.XLSX) { window.rkAlert('The Excel library did not load. Check your internet connection and try again.'); return; }
        var tables = collectTables();
        if (nothingToExport(tables)) { return; }

        var wb = XLSX.utils.book_new();
        var used = {};
        tables.forEach(function (t) {
            var aoa = [
                [meta.store + ' - ' + meta.title],
                ['Period: ' + meta.period],
                ['Generated: ' + generatedAt()],
                [],
                t.head
            ].concat(t.body, t.foot);
            var ws = XLSX.utils.aoa_to_sheet(aoa);

            // Amounts always with paise (#,##0.00), counts as whole numbers
            var money = moneyColumns(t);
            var range = XLSX.utils.decode_range(ws['!ref']);
            for (var r = 5; r <= range.e.r; r++) {
                for (var c = 0; c <= range.e.c; c++) {
                    var cell = ws[XLSX.utils.encode_cell({ r: r, c: c })];
                    if (cell && cell.t === 'n') {
                        cell.z = money[c] ? '#,##0.00' : (Number.isInteger(cell.v) ? '#,##0' : '0.##');
                    }
                }
            }
            // Column widths from the longest value in each column
            ws['!cols'] = t.head.map(function (h, i) {
                var longest = String(h).length;
                t.body.concat(t.foot).forEach(function (row) {
                    longest = Math.max(longest, String(row[i] === undefined ? '' : row[i]).length);
                });
                return { wch: Math.min(Math.max(longest + 2, 8), 48) };
            });
            ws['!merges'] = [{ s: { r: 0, c: 0 }, e: { r: 0, c: Math.max(t.head.length - 1, 0) } }];

            var name = t.name.replace(/[\[\]\*\?\/\\:]/g, ' ').slice(0, 31) || 'Report';
            var unique = name, n = 2;
            while (used[unique]) { unique = name.slice(0, 28) + ' ' + n++; }
            used[unique] = true;
            XLSX.utils.book_append_sheet(wb, ws, unique);
        });
        XLSX.writeFile(wb, meta.file + '.xlsx');
    }

    /* ------------------------------------------------------------------ PDF */
    function pdfText(v) {
        // The built-in PDF fonts have no ₹ sign or typographic dashes
        return String(v === undefined || v === null ? '' : v)
            .replace(/₹\s?/g, 'Rs. ')
            .replace(/[–—]/g, '-')
            .replace(/[·•]/g, '-');
    }
    function pdfNumber(v, isMoneyColumn) {
        if (typeof v !== 'number') { return pdfText(v); }
        return isMoneyColumn
            ? 'Rs. ' + v.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
            : v.toLocaleString('en-IN');
    }

    function exportPdf() {
        if (!window.jspdf || !window.jspdf.jsPDF) { window.rkAlert('The PDF library did not load. Check your internet connection and try again.'); return; }
        var tables = collectTables();
        if (nothingToExport(tables)) { return; }

        var doc = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'pt', format: 'a4' });
        var pageW = doc.internal.pageSize.getWidth();
        var maroon = [84, 11, 20];
        var y = 40;

        doc.setFont('helvetica', 'bold');
        doc.setFontSize(16);
        doc.setTextColor(maroon[0], maroon[1], maroon[2]);
        doc.text(pdfText(meta.store), 40, y);
        doc.setFontSize(12);
        doc.setTextColor(30, 30, 30);
        doc.text(pdfText(meta.title), 40, y + 18);
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(9);
        doc.setTextColor(110, 110, 110);
        doc.text('Period: ' + pdfText(meta.period), 40, y + 33);
        doc.text('Generated: ' + generatedAt(), pageW - 40, y + 33, { align: 'right' });
        doc.setDrawColor(207, 164, 81);
        doc.setLineWidth(1);
        doc.line(40, y + 42, pageW - 40, y + 42);
        y += 62;

        tables.forEach(function (t, ti) {
            var money = moneyColumns(t);
            if (ti > 0) {
                if (y > doc.internal.pageSize.getHeight() - 120) { doc.addPage(); y = 40; }
            }
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(11);
            doc.setTextColor(30, 30, 30);
            doc.text(pdfText(t.name), 40, y);

            var colStyles = {};
            t.numeric.forEach(function (isNum, i) { if (isNum) { colStyles[i] = { halign: 'right' }; } });
            var fmtRow = function (row) {
                return row.map(function (v, i) {
                    if (/share|rate/i.test(t.head[i]) && typeof v === 'number') { return v + '%'; }
                    return pdfNumber(v, money[i]);
                });
            };

            doc.autoTable({
                startY: y + 8,
                head: [t.head.map(pdfText)],
                body: t.body.map(fmtRow),
                foot: t.foot.map(fmtRow),
                margin: { left: 40, right: 40 },
                styles: { font: 'helvetica', fontSize: 8, cellPadding: 4, overflow: 'linebreak', lineColor: [230, 224, 214], lineWidth: 0.4 },
                headStyles: { fillColor: maroon, textColor: [255, 248, 235], fontStyle: 'bold' },
                footStyles: { fillColor: [247, 241, 230], textColor: [30, 30, 30], fontStyle: 'bold' },
                alternateRowStyles: { fillColor: [252, 250, 246] },
                columnStyles: colStyles,
                showFoot: 'lastPage'
            });
            y = doc.lastAutoTable.finalY + 30;
        });

        // Page numbers
        var pages = doc.internal.getNumberOfPages();
        for (var p = 1; p <= pages; p++) {
            doc.setPage(p);
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(8);
            doc.setTextColor(140, 140, 140);
            doc.text(pdfText(meta.store) + ' - ' + pdfText(meta.title), 40, doc.internal.pageSize.getHeight() - 20);
            doc.text('Page ' + p + ' of ' + pages, pageW - 40, doc.internal.pageSize.getHeight() - 20, { align: 'right' });
        }
        doc.save(meta.file + '.pdf');
    }

    document.querySelectorAll('[data-rk-export]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var kind = btn.getAttribute('data-rk-export');
            if (kind === 'xlsx') { exportExcel(); }
            if (kind === 'pdf') { exportPdf(); }
            if (kind === 'print') { window.print(); }
        });
    });

    /* --------------------------------------------------------- Sales chart */
    var canvas = document.getElementById('rkSalesChart');
    var dataEl = document.getElementById('rkChartData');
    if (canvas && dataEl && window.Chart) {
        var d = JSON.parse(dataEl.textContent);
        new Chart(canvas, {
            data: {
                labels: d.labels,
                datasets: [
                    { type: 'line', label: 'Sales (Rs.)', data: d.sales, yAxisID: 'y', borderColor: '#540b14',
                      backgroundColor: 'rgba(84, 11, 20, 0.08)', fill: true, tension: 0.3, pointRadius: 3 },
                    { type: 'bar', label: 'Orders', data: d.orders, yAxisID: 'y1', backgroundColor: 'rgba(207, 164, 81, 0.55)',
                      borderRadius: 4, maxBarThickness: 26 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { position: 'bottom' } },
                scales: {
                    y:  { beginAtZero: true, ticks: { callback: function (v) { return '₹' + Number(v).toLocaleString('en-IN'); } } },
                    y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { precision: 0 } }
                }
            }
        });
    }
})();
