(function () {
    const config = window.smartAttendanceConfig || {};
    const form = document.getElementById('scannerSimulatorForm');
    const uidInput = document.getElementById('simUid');
    const resultPanel = document.getElementById('scanResultPanel');
    const historyContainer = document.getElementById('scanHistory');

    if (!form || !uidInput || !resultPanel || !historyContainer || !config.apiScan) {
        return;
    }

    function resultClass(result) {
        if (result === 'IN' || result === 'OUT') {
            return 'border-emerald-300 bg-emerald-50 text-emerald-800';
        }

        if (result === 'UNKNOWN' || result === 'DENIED') {
            return 'border-red-300 bg-red-50 text-red-700';
        }

        return 'border-amber-300 bg-amber-50 text-amber-800';
    }

    function pushHistory(item) {
        const entry = document.createElement('div');
        entry.className = 'rounded-xl border px-3 py-2 text-sm ' + resultClass(item.result);

        const studentName = item.student && item.student.full_name ? item.student.full_name : 'Unknown card';
        entry.innerHTML = `
            <p class="font-semibold">${studentName}</p>
            <p class="text-xs">${item.timestamp || ''} | ${item.result}</p>
            <p class="text-xs">${item.message || ''}</p>
        `;

        const placeholder = historyContainer.querySelector('.text-slate-500');

        if (placeholder) {
            placeholder.remove();
        }

        historyContainer.prepend(entry);

        while (historyContainer.children.length > 8) {
            historyContainer.removeChild(historyContainer.lastChild);
        }
    }

    async function sendScan(uid) {
        const payload = {
            uid: uid,
            source: 'WEB_SIMULATOR',
            csrf_token: config.csrfToken
        };

        const response = await fetch(config.apiScan, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        return response.json();
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        const uid = uidInput.value.trim();

        if (!uid) {
            return;
        }

        resultPanel.className = 'mt-5 rounded-xl border border-slate-200 bg-white/80 p-4 text-sm text-slate-700';
        resultPanel.textContent = 'Submitting scan...';

        try {
            const result = await sendScan(uid);
            resultPanel.className = 'mt-5 rounded-xl border p-4 text-sm ' + resultClass(result.result || 'UNKNOWN');
            resultPanel.textContent = `${result.result || 'UNKNOWN'}: ${result.message || 'No message from server.'}`;
            pushHistory(result);
        } catch (error) {
            resultPanel.className = 'mt-5 rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-700';
            resultPanel.textContent = 'Failed to contact scanner API.';
        }

        uidInput.value = '';
        uidInput.focus();
    });
})();
