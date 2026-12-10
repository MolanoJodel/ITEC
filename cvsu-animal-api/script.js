// *** Global state ***
const storageKey = 'cvsuAnimalReports';
let markPoint = null;
let reports = [];
let currentRole = 'guest';
let isAdminLogged = false;

// DOM refs
const navHomeBtn = document.getElementById('navHomeBtn');
const navReportBtn = document.getElementById('navReportBtn');
const navAdminBtn = document.getElementById('navAdminBtn');
const homeSection = document.getElementById('homeSection');
const reportSection = document.getElementById('reportSection');
const adminSection = document.getElementById('adminSection');
const currentRoleLabel = document.getElementById('currentRoleLabel');
const reportForm = document.getElementById('reportForm');
const locationText = document.getElementById('locationText');
const toast = document.getElementById('toast');
const notifications = document.getElementById('notifications');
const reportTableWrapper = document.getElementById('reportTableWrapper');
const clearReportBtn = document.getElementById('clearReportBtn');
const adminLoginForm = document.getElementById('adminLoginForm');
const adminStatus = document.getElementById('adminStatus');
const adminPanel = document.getElementById('adminPanel');
const adminReportTable = document.getElementById('adminReportTable');
const adminLogoutBtn = document.getElementById('adminLogoutBtn');

const ADMIN_USER = 'admin';
const ADMIN_PASS = 'cvsu123';

// Initialize map centered on CvSU
const map = L.map('map').setView([14.198, 120.876], 16);

// Load map tiles
L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.fr/hot", {
  attribution: "© OpenStreetMap & CARTO"
}).addTo(map);
let marker = null;

// click on map to select location
map.on('click', function(e) {
    if (marker) {
        map.removeLayer(marker);
    }
    marker = L.marker(e.latlng).addTo(map);
    markPoint = e.latlng;
    locationText.value = `${e.latlng.lat.toFixed(6)}, ${e.latlng.lng.toFixed(6)}`;
});

// Load saved reports
function loadReports() {
    const saved = localStorage.getItem(storageKey);
    reports = saved ? JSON.parse(saved) : [];
}

// Save reports
function saveReports() {
    localStorage.setItem(storageKey, JSON.stringify(reports));
}

function showToast(message, duration = 3000) {
    toast.textContent = message;
    toast.classList.add('visible');
    clearTimeout(showToast.timeout);
    showToast.timeout = setTimeout(() => {
        toast.classList.remove('visible');
    }, duration);
}

function addNotification(message) {
    const item = document.createElement('div');
    item.className = 'notification-item';
    item.textContent = `[${new Date().toLocaleTimeString()}] ${message}`;
    notifications.prepend(item);
}

function renderReports() {
    const filtered = reports;
    if (!filtered.length) {
        reportTableWrapper.innerHTML = '<p>No reports yet. Be the first to submit one!</p>';
        adminReportTable.innerHTML = '<p>No reports yet.</p>';
        return;
    }

    const table = document.createElement('table');
    table.innerHTML = `
        <thead>
            <tr>
                <th>ID</th>
                <th>Reporter</th>
                <th>Type</th>
                <th>Condition</th>
                <th>Location</th>
                <th>Status</th>
                <th>Time</th>
                <th>Actions</th>
            </tr>
        </thead>`;
    const tbody = document.createElement('tbody');

    filtered.slice().reverse().forEach(report => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${report.id}</td>
            <td>${report.reporterName} (${report.reporterType})</td>
            <td>${report.animalType}</td>
            <td>${report.condition}</td>
            <td>${report.locationText}</td>
            <td>${report.status}</td>
            <td>${new Date(report.createdAt).toLocaleString()}</td>
            <td></td>
        `;

        const actionCell = tr.querySelector('td:last-child');
        if (isAdminLogged) {
            const respondBtn = document.createElement('button');
            respondBtn.textContent = report.status === 'Pending' ? 'Mark Responded' : 'Responded';
            respondBtn.disabled = report.status !== 'Pending';
            respondBtn.onclick = () => {
                report.status = 'Responded';
                saveReports();
                showToast(`Report ${report.id} marked responded`);
                renderReports();
            };
            actionCell.appendChild(respondBtn);

            const resolveBtn = document.createElement('button');
            resolveBtn.textContent = report.status === 'Resolved' ? 'Resolved' : 'Mark Resolved';
            resolveBtn.disabled = report.status === 'Resolved';
            resolveBtn.onclick = () => {
                report.status = 'Resolved';
                saveReports();
                showToast(`Report ${report.id} resolved`);
                renderReports();
            };
            actionCell.appendChild(resolveBtn);
        } else {
            if (report.status === 'Pending') {
                const cancelBtn = document.createElement('button');
                cancelBtn.textContent = 'Withdraw';
                cancelBtn.onclick = () => {
                    reports = reports.filter(r => r.id !== report.id);
                    saveReports();
                    showToast(`Report ${report.id} withdrawn`);
                    renderReports();
                };
                actionCell.appendChild(cancelBtn);
            }
        }

        tbody.appendChild(tr);
    });
    table.appendChild(tbody);

    reportTableWrapper.innerHTML = '';
    reportTableWrapper.appendChild(table);

    if (isAdminLogged) {
        adminReportTable.innerHTML = '';
        adminReportTable.appendChild(table.cloneNode(true));
    } else {
        adminReportTable.innerHTML = '<p>Log in as admin to manage reports.</p>';
    }
}

function showSection(sectionId) {
    [homeSection, reportSection, adminSection].forEach(s => {
        s.style.display = s.id === sectionId ? 'block' : 'none';
    });

    if (sectionId === 'reportSection') {
        currentRole = 'user';
        currentRoleLabel.textContent = 'user';
    }
    if (sectionId === 'homeSection') {
        currentRole = 'guest';
        currentRoleLabel.textContent = 'guest';
    }
    if (sectionId === 'adminSection') {
        currentRole = isAdminLogged ? 'admin' : 'guest';
        currentRoleLabel.textContent = isAdminLogged ? 'admin' : 'guest';
    }
}

navHomeBtn.addEventListener('click', () => showSection('homeSection'));
navReportBtn.addEventListener('click', () => showSection('reportSection'));
navAdminBtn.addEventListener('click', () => showSection('adminSection'));

reportForm.addEventListener('submit', e => {
    e.preventDefault();

    if (!markPoint) {
        showToast('Please click the map to choose location.');
        return;
    }

    const reporterName = document.getElementById('reporterName').value.trim();
    const reporterType = document.getElementById('reporterType').value;
    const animalType = document.getElementById('animalType').value.trim();
    const condition = document.getElementById('condition').value;
    const description = document.getElementById('description').value.trim();
    const location = `${markPoint.lat.toFixed(6)}, ${markPoint.lng.toFixed(6)}`;

    const report = {
        id: `${Date.now()}`,
        reporterName,
        reporterType,
        animalType,
        condition,
        description,
        locationText: location,
        status: 'Pending',
        createdAt: Date.now()
    };

    reports.push(report);
    saveReports();
    addNotification(`Vet department notified about ${animalType} (${condition}) reported by ${reporterName}`);
    showToast('Report submitted and Vet department notified.');

    reportForm.reset();
    locationText.value = '';
    if (marker) { map.removeLayer(marker); marker = null; markPoint = null; }

    renderReports();
});

clearReportBtn.addEventListener('click', () => {
    reportForm.reset();
    locationText.value = '';
    if (marker) { map.removeLayer(marker); marker = null; markPoint = null; }
});

adminLoginForm.addEventListener('submit', e => {
    e.preventDefault();
    const username = document.getElementById('adminUser').value.trim();
    const password = document.getElementById('adminPass').value;

    if (username === ADMIN_USER && password === ADMIN_PASS) {
        isAdminLogged = true;
        adminStatus.textContent = 'Admin is logged in.';
        adminPanel.style.display = 'block';
        currentRole = 'admin';
        currentRoleLabel.textContent = 'admin';
        renderReports();
        showToast('Admin login successful.');
    } else {
        isAdminLogged = false;
        adminStatus.textContent = 'Invalid admin credentials.';
        adminPanel.style.display = 'none';
        showToast('Admin login failed.');
    }
});

adminLogoutBtn.addEventListener('click', () => {
    isAdminLogged = false;
    currentRole = 'guest';
    currentRoleLabel.textContent = 'guest';
    adminPanel.style.display = 'none';
    adminStatus.textContent = 'Admin logged out.';
    renderReports();
    showSection('homeSection');
    showToast('Admin logged out.');
});

// startup
loadReports();
showSection('homeSection');
renderReports();