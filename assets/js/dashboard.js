(function () {
    const config = window.smartAttendanceConfig || {};
    const recentBody = document.getElementById('recentScansBody');
    const refreshBtn = document.getElementById('refreshScans');
    const quickForm = document.getElementById('quickScanForm');
    const quickUid = document.getElementById('quickUid');
    const quickResult = document.getElementById('quickScanResult');

    function resultClass(result) {
        if (result === 'IN' || result === 'OUT') {
            return 'border-emerald-300 bg-emerald-50 text-emerald-800';
        }

        if (result === 'UNKNOWN' || result === 'DENIED') {
            return 'border-red-300 bg-red-50 text-red-700';
        }

        return 'border-amber-300 bg-amber-50 text-amber-800';
    }

    function setQuickResult(result, message) {
        if (!quickResult) {
            return;
        }

        quickResult.className = 'mt-4 rounded-xl border p-4 text-sm ' + resultClass(result || 'UNKNOWN');
        quickResult.textContent = (result || 'UNKNOWN') + ': ' + (message || 'No message');
    }

    function renderScans(scans) {
        if (!recentBody) {
            return;
        }

        recentBody.innerHTML = '';

        if (!Array.isArray(scans) || scans.length === 0) {
            const row = document.createElement('tr');
            const cell = document.createElement('td');
            cell.colSpan = 5;
            cell.className = 'px-2 py-4 text-center text-sm text-slate-500';
            cell.textContent = 'No scan logs yet.';
            row.appendChild(cell);
            recentBody.appendChild(row);
            return;
        }

        scans.forEach(function (scan) {
            const row = document.createElement('tr');
            row.className = 'border-b border-slate-100 text-slate-700';

            const timeCell = document.createElement('td');
            timeCell.className = 'px-2 py-2';
            timeCell.textContent = scan.scan_time || '';

            const studentCell = document.createElement('td');
            studentCell.className = 'px-2 py-2';
            studentCell.textContent = scan.full_name || 'Unknown Card';

            const uidCell = document.createElement('td');
            uidCell.className = 'px-2 py-2 font-mono text-xs';
            uidCell.textContent = scan.normalized_uid || '';

            const resultCell = document.createElement('td');
            resultCell.className = 'px-2 py-2 font-semibold';
            resultCell.textContent = scan.scan_result || '';

            const noteCell = document.createElement('td');
            noteCell.className = 'px-2 py-2';
            noteCell.textContent = scan.note || '';

            row.appendChild(timeCell);
            row.appendChild(studentCell);
            row.appendChild(uidCell);
            row.appendChild(resultCell);
            row.appendChild(noteCell);
            recentBody.appendChild(row);
        });
    }

    async function fetchRecentScans() {
        if (!config.apiRecent || !recentBody) {
            return;
        }

        try {
            const response = await fetch(config.apiRecent, {
                method: 'GET',
                headers: {
                    Accept: 'application/json'
                }
            });

            const data = await response.json();

            if (data && data.ok) {
                renderScans(data.scans || []);
            }
        } catch (error) {
            // Polling errors are ignored to avoid UI noise.
        }
    }

    async function submitQuickScan(uid) {
        if (!config.apiScan) {
            return;
        }

        setQuickResult('DUPLICATE', 'Sending scan...');

        try {
            const response = await fetch(config.apiScan, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    uid: uid,
                    source: 'WEB_DASHBOARD',
                    csrf_token: config.csrfToken
                })
            });

            const result = await response.json();
            setQuickResult(result.result || 'UNKNOWN', result.message || 'No response message.');
            fetchRecentScans();
        } catch (error) {
            setQuickResult('DENIED', 'Unable to reach API endpoint.');
        }
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', fetchRecentScans);
    }

    if (quickForm && quickUid) {
        quickForm.addEventListener('submit', function (event) {
            event.preventDefault();
            const uid = quickUid.value.trim();

            if (!uid) {
                return;
            }

            submitQuickScan(uid);
            quickUid.value = '';
            quickUid.focus();
        });
    }

    fetchRecentScans();

    if (recentBody) {
        window.setInterval(fetchRecentScans, 7000);
    }
})();
