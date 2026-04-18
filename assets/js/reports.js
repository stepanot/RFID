(function () {
    const button = document.getElementById('downloadDailyPdf');
    const table = document.getElementById('dailySummaryTable');

    if (!button || !table) {
        return;
    }

    function getCellText(row, index) {
        const cell = row.children[index];

        if (!cell) {
            return '';
        }

        return (cell.textContent || '').trim();
    }

    function collectRows() {
        const rows = [];
        const exportRows = table.querySelectorAll('tbody tr[data-export-row="1"]');

        exportRows.forEach(function (row) {
            rows.push([
                getCellText(row, 0),
                getCellText(row, 1),
                getCellText(row, 2),
                getCellText(row, 3),
                getCellText(row, 4),
                getCellText(row, 5)
            ]);
        });

        return rows;
    }

    button.addEventListener('click', function () {
        const namespace = window.jspdf || {};
        const JsPdfCtor = namespace.jsPDF;

        if (typeof JsPdfCtor !== 'function') {
            window.alert('PDF library is not loaded. Refresh and try again.');
            return;
        }

        const reportDate = button.getAttribute('data-date') || '';
        const cutoff = button.getAttribute('data-cutoff') || '';
        const total = button.getAttribute('data-total') || '0';
        const present = button.getAttribute('data-present') || '0';
        const late = button.getAttribute('data-late') || '0';
        const absent = button.getAttribute('data-absent') || '0';

        const pdf = new JsPdfCtor({
            orientation: 'landscape',
            unit: 'pt',
            format: 'a4'
        });

        pdf.setFontSize(16);
        pdf.text('Daily Attendance Summary', 40, 42);

        pdf.setFontSize(10);
        pdf.text('Date: ' + reportDate + ' | Late cutoff: ' + cutoff, 40, 62);
        pdf.text('Total: ' + total + ' | Present: ' + present + ' | Late: ' + late + ' | Absent: ' + absent, 40, 78);

        const rows = collectRows();
        const body = rows.length > 0 ? rows : [['', '', 'No attendance rows found', '', '', '']];

        if (typeof pdf.autoTable === 'function') {
            pdf.autoTable({
                startY: 96,
                head: [['Student No', 'Name', 'Grade/Section', 'Check In', 'Check Out', 'Status']],
                body: body,
                styles: {
                    fontSize: 9,
                    cellPadding: 5
                },
                headStyles: {
                    fillColor: [17, 24, 39]
                }
            });
        }

        const fileSafeDate = reportDate !== '' ? reportDate : 'daily-summary';
        pdf.save('attendance-summary-' + fileSafeDate + '.pdf');
    });
})();
