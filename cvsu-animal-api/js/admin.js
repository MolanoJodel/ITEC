// ==========================
// ELEMENTS
// ==========================

const reportsContainer = document.getElementById("reportsContainer");

const totalReports = document.getElementById("totalReports");
const pendingReports = document.getElementById("pendingReports");
const verifiedReports = document.getElementById("verifiedReports");
const progressReports = document.getElementById("progressReports");
const resolvedReports = document.getElementById("resolvedReports");
const archivedReports = document.getElementById("archivedReports");

const activeReportsTab = document.getElementById("activeReportsTab");
const archivedReportsTab = document.getElementById("archivedReportsTab");

const searchInput = document.getElementById("searchInput");

const detailsModal = document.getElementById("detailsModal");
const modalBody = document.getElementById("modalBody");
const closeModalBtn = document.getElementById("closeModalBtn");

const csrfToken = document.querySelector(
    'meta[name="csrf-token"]'
).content;

// ==========================
// GLOBAL DATA
// ==========================

let reports = [];
let mapMarkers = [];
let currentTab = "active";

function isArchived(report) {
    return Number(report.isArchived) === 1;
}

// ==========================
// XSS PROTECTION
// ==========================

function escapeHTML(value) {

    return String(value ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");

}

// ==========================
// MAP
// ==========================

const adminMap = L.map("adminMap").setView(
    [14.197, 120.881],
    17
);

L.tileLayer(
    "https://tile.openstreetmap.org/{z}/{x}/{y}.png",
    {
        attribution: "&copy; OpenStreetMap contributors",
        maxZoom: 19
    }
).addTo(adminMap);

// ==========================
// LOAD REPORTS
// ==========================

async function loadReports() {

    try {

        const response = await fetch(
            "php/get_reports.php"
        );

        const data = await response.json();

        if (!response.ok || !Array.isArray(data)) {

            throw new Error("Unable to retrieve reports.");

        }

        reports = data;

        updateStats(reports);

        renderMapMarkers(
            reports.filter(report => !isArchived(report))
        );

        renderCurrentTab();

    } catch (error) {

        console.error(error);

        alert("Unable to load reports.");

    }

}

// ==========================
// DASHBOARD STATS
// ==========================

function updateStats(data) {

    totalReports.textContent = data.length;

    pendingReports.textContent =
        data.filter(r => r.status === "Pending").length;

    verifiedReports.textContent =
        data.filter(r => r.status === "Verified").length;

    progressReports.textContent =
        data.filter(r => r.status === "In Progress").length;

    resolvedReports.textContent =
        data.filter(r => r.status === "Resolved").length;

    archivedReports.textContent =
        data.filter(isArchived).length;

}

// ==========================
// MAP MARKERS
// ==========================

function renderMapMarkers(data) {

    mapMarkers.forEach(marker =>
        adminMap.removeLayer(marker)
    );

    mapMarkers = [];

    data.forEach(report => {

        if (!report.coordinates) return;

        const match = report.coordinates.match(
            /Lat:\s*([-\d.]+),\s*Lng:\s*([-\d.]+)/
        );

        if (!match) return;

        const lat = parseFloat(match[1]);
        const lng = parseFloat(match[2]);

        if (
            !Number.isFinite(lat) ||
            !Number.isFinite(lng) ||
            lat < -90 ||
            lat > 90 ||
            lng < -180 ||
            lng > 180
        ) {
            return;
        }

        const marker = L.marker(
            [lat, lng]
        ).addTo(adminMap);

        marker.bindPopup(`

            <strong>
                ${escapeHTML(report.animalType)}
            </strong><br>

            ${escapeHTML(report.condition)}<br>

            ${escapeHTML(report.buildingArea)}

        `);

        mapMarkers.push(marker);

    });

}

// ==========================
// RENDER REPORTS
// ==========================

function renderReports(data = reports) {

    reportsContainer.innerHTML = "";

    if (data.length === 0) {

        reportsContainer.innerHTML = `

            <div class="no-reports">

                <h2>
                    ${currentTab === "archived"
                        ? "No archived reports found"
                        : "No active reports found"}
                </h2>

                <p>No matching reports available.</p>

            </div>

        `;

        return;

    }

    data.forEach(report => {

        const archived = isArchived(report);

        let badgeClass = "pending";

        if (report.status === "Verified") {

            badgeClass = "verified";

        }

        if (report.status === "In Progress") {

            badgeClass = "inprogress";

        }

        if (report.status === "Resolved") {

            badgeClass = "resolved";

        }

        // Validate image path

        const imagePath = report.images?.[0] ?? "";

        const validImage =
            typeof imagePath === "string" &&
            /^uploads\/[a-zA-Z0-9_.-]+\.(jpg|jpeg|png)$/i.test(
                imagePath
            );

        const imageHTML = validImage
            ? `<img
                    src="${escapeHTML(imagePath)}"
                    class="report-image"
                    alt="Animal report photo"
               >`
            : "";

        const card = document.createElement("div");

        card.className = "report-item";

        card.innerHTML = `

            <div class="report-top">

                <div class="report-id">

                    ${escapeHTML(report.reportId)}

                </div>

                <span class="badge ${badgeClass}">

                    ${escapeHTML(report.status)}

                </span>

            </div>

            <div class="report-meta">

                ${escapeHTML(report.animalType)} •

                ${escapeHTML(report.condition)}

            </div>

            ${imageHTML}

            <div class="report-description">

                ${escapeHTML(report.description)}

            </div>

            <div class="report-location">

                <strong>Location:</strong>

                ${escapeHTML(report.buildingArea)} -

                ${escapeHTML(report.specificLocation)}

            </div>

            <div class="report-date">

                <strong>Submitted:</strong>

                ${escapeHTML(report.submittedAt)}

            </div>

            <div class="report-reporter">

                <strong>Reporter:</strong>

                ${escapeHTML(report.reporterName)}

            </div>

            ${archived ? `

                <div class="report-date">

                    <strong>Archived:</strong>

                    ${escapeHTML(report.archivedAt)}

                </div>

            ` : ""}

            <div class="report-actions">

                <div>

                    <label>Status</label>

                    <select
                        class="status-select"
                        ${archived ||
                          report.status === "Resolved"
                            ? "disabled"
                            : ""}
                    >

                        <option
                            value="${escapeHTML(report.status)}"
                            selected
                            disabled
                        >

                            ${escapeHTML(report.status)}

                        </option>

                        ${report.status === "Pending" ? `

                            <option value="Verified">
                                Verified
                            </option>

                        ` : ""}

                        ${report.status === "Verified" ? `

                            <option value="In Progress">
                                In Progress
                            </option>

                        ` : ""}

                        ${report.status === "In Progress" ? `

                            <option value="Resolved">
                                Resolved
                            </option>

                        ` : ""}

                    </select>

                </div>

                <div>

                    <button
                        type="button"
                        class="view-btn"
                    >
                        View Details
                    </button>

                    ${archived ? "" :

                        report.status === "Resolved" ? `

                            <button
                                type="button"
                                class="archive-btn"
                            >
                                Archive
                            </button>

                        ` : `

                            <button
                                type="button"
                                class="delete-btn"
                            >
                                Delete
                            </button>

                        `

                    }

                </div>

            </div>

        `;

        // ==========================
        // SECURE EVENT LISTENERS
        // ==========================

        // Update report status

        card.querySelector(".status-select")
            .addEventListener("change", async function () {

                this.disabled = true;

                await updateStatus(
                    report.reportId,
                    this.value
                );

            });

        // View report details

        card.querySelector(".view-btn")
            .addEventListener("click", function () {

                openDetails(report.id);

            });

        // Delete report

        card.querySelector(".delete-btn")
            ?.addEventListener("click", function () {

                deleteReport(report.reportId);

            });

        // Archive report

        card.querySelector(".archive-btn")
            ?.addEventListener("click", function () {

                archiveReport(
                    report.reportId,
                    this
                );

            });

        reportsContainer.appendChild(card);

    });

}

// ==========================
// UPDATE STATUS
// ==========================

async function updateStatus(id, status) {

    const report = reports.find(
        r => r.reportId === id
    );

    if (
        !report ||
        isArchived(report) ||
        report.status === "Resolved"
    ) {

        alert("This report cannot be updated.");

        return;

    }

    const formData = new FormData();

    formData.append("id", id);
    formData.append("status", status);
    formData.append("csrf_token", csrfToken);

    try {

        const response = await fetch(
            "php/update_status.php",
            {
                method: "POST",
                body: formData
            }
        );

        const result = await response.json();

        if (response.ok && result.success) {

            alert("Report status updated successfully.");

        } else {

            alert(
                result.message ||
                "Unable to update report status."
            );

        }

    } catch (error) {

        console.error(error);

        alert(
            "Unable to confirm the status update. Please check the report before retrying."
        );

    } finally {

        await loadReports();

    }

}

// ==========================
// ARCHIVE REPORT
// ==========================

async function archiveReport(reportId, button) {

    const report = reports.find(
        r => r.reportId === reportId
    );

    if (!report) {

        alert("Report not found.");

        return;

    }

    if (isArchived(report)) {

        alert("This report is already archived.");

        return;

    }

    if (report.status !== "Resolved") {

        alert("Only resolved reports can be archived.");

        return;

    }

    if (button.disabled) return;

    const confirmed = confirm(

        "Are you sure you want to archive this resolved report?\n\n" +

        "The report and its case response history will be preserved in Archived Reports."

    );

    if (!confirmed) return;

    const formData = new FormData();

    formData.append("id", reportId);
    formData.append("csrf_token", csrfToken);

    const originalText = button.textContent;

    button.disabled = true;

    button.textContent = "Archiving...";

    try {

        const response = await fetch(
            "php/archive_report.php",
            {
                method: "POST",
                body: formData
            }
        );

        const result = await response.json();

        if (response.ok && result.success) {

            alert("Report archived successfully.");

        } else {

            alert(
                result.message ||
                "Unable to archive report."
            );

        }

    } catch (error) {

        console.error("Archive report error:", error);

        alert(

            "Unable to confirm the archive request. " +

            "Please check Archived Reports before retrying."

        );

    } finally {

        await loadReports();

        button.disabled = false;

        button.textContent = originalText;

    }

}

// ==========================
// DELETE REPORT
// ==========================

async function deleteReport(reportId) {

    const report = reports.find(
        r => r.reportId === reportId
    );

    if (!report) {

        alert("Report not found.");

        return;

    }

    if (
        isArchived(report) ||
        report.status === "Resolved"
    ) {

        alert(
            "Resolved and archived reports cannot be deleted."
        );

        return;

    }

    if (!confirm(
        "Are you sure you want to delete this report?"
    )) {

        return;

    }

    const formData = new FormData();

    formData.append("id", reportId);
    formData.append("csrf_token", csrfToken);

    try {

        const response = await fetch(
            "php/delete_report.php",
            {
                method: "POST",
                body: formData
            }
        );

        const result = await response.json();

        if (response.ok && result.success) {

            alert("Report deleted successfully.");

            await loadReports();

        } else {

            alert(
                result.message ||
                "Unable to delete report."
            );

        }

    } catch (error) {

        console.error("Delete error:", error);

        alert(
            "Unable to confirm deletion. Please check the report before retrying."
        );

        await loadReports();

    }

}

// ==========================
// VIEW DETAILS
// ==========================

function openDetails(id) {

    const report = reports.find(
        r => String(r.id) === String(id)
    );

    if (!report) return;

    // Validate image paths

    const validImages = Array.isArray(report.images)

        ? report.images.filter(img =>

            typeof img === "string" &&

            /^uploads\/[a-zA-Z0-9_.-]+\.(jpg|jpeg|png)$/i.test(
                img
            )

        )

        : [];

    const imagesHTML = validImages.length > 0

        ? validImages.map(img => `

            <img

                src="${escapeHTML(img)}"

                alt="Animal report photo"

                style="
                    width:100%;
                    max-width:350px;
                    border-radius:12px;
                    margin-top:10px;
                "

            >

        `).join("")

        : "<p>No image uploaded.</p>";

    modalBody.innerHTML = `

        <div class="modal-grid">

            <div class="modal-box">

                <h4>Animal Information</h4>

                <p>

                    <strong>Animal:</strong>

                    ${escapeHTML(report.animalType)}

                </p>

                <p>

                    <strong>Condition:</strong>

                    ${escapeHTML(report.condition)}

                </p>

                <p>

                    <strong>Status:</strong>

                    ${escapeHTML(report.status)}

                </p>

                ${isArchived(report) ? `

                    <p>

                        <strong>Archive Status:</strong>

                        Archived

                    </p>

                    <p>

                        <strong>Archived At:</strong>

                        ${escapeHTML(report.archivedAt)}

                    </p>

                ` : ""}

                <p>
                    <strong>Description:</strong>
                </p>

                <p>
                    ${escapeHTML(report.description)}
                </p>

            </div>

            <div class="modal-box">

                <h4>Location</h4>

                <p>

                    <strong>Building:</strong>

                    ${escapeHTML(report.buildingArea)}

                </p>

                <p>

                    <strong>Specific Location:</strong>

                    ${escapeHTML(report.specificLocation)}

                </p>

                <p>

                    <strong>Coordinates:</strong>

                    ${escapeHTML(report.coordinates)}

                </p>

                <p>

                    <strong>Submitted:</strong>

                    ${escapeHTML(report.submittedAt)}

                </p>

            </div>

            <div class="modal-box">

                <h4>Reporter</h4>

                <p>

                    <strong>Name:</strong>

                    ${escapeHTML(report.reporterName)}

                </p>

                <p>

                    <strong>Email:</strong>

                    ${escapeHTML(report.email)}

                </p>

                <p>

                    <strong>Phone:</strong>

                    ${escapeHTML(report.phone)}

                </p>

            </div>

            <div class="modal-box">

                <h4>Photo</h4>

                ${imagesHTML}

            </div>

        </div>

    `;

    // ==========================
    // CASE RESPONSE SECTION
    // ==========================

    modalBody.insertAdjacentHTML(

        "beforeend",

        renderResponseSection(report)

    );

    detailsModal.classList.remove("hidden");

    const responseForm =

        modalBody.querySelector("#caseResponseForm");

    const historyContainer =

        modalBody.querySelector("#caseResponseHistory");

    if (responseForm) {

        responseForm.addEventListener(
            "submit",
            function (event) {

                event.preventDefault();

                saveCaseResponse(

                    report.reportId,

                    responseForm,

                    historyContainer

                );

            }
        );

    }

    loadCaseResponses(

        report.reportId,

        historyContainer

    );

}

// ==========================
// RENDER CASE RESPONSE SECTION
// ==========================

function renderResponseSection(report) {

    const canRecordResponse =

        !isArchived(report) &&

        [
            "Verified",
            "In Progress"
        ].includes(report.status);

    // Current Philippine date and time

    const now = new Date();

    const parts = new Intl.DateTimeFormat("en-CA", {

        timeZone: "Asia/Manila",

        year: "numeric",

        month: "2-digit",

        day: "2-digit",

        hour: "2-digit",

        minute: "2-digit",

        hourCycle: "h23"

    }).formatToParts(now);

    const dateParts = Object.fromEntries(

        parts.map(part => [
            part.type,
            part.value
        ])

    );

    const currentDateTime =

        `${dateParts.year}-${dateParts.month}-${dateParts.day}T${dateParts.hour}:${dateParts.minute}`;

    return `

        <div class="case-response-section">

            ${canRecordResponse ? `

                <div class="modal-box">

                    <h4>Record Case Response</h4>

                    <form
                        id="caseResponseForm"
                        class="case-response-form"
                    >

                        <label for="responderName">

                            Responding Personnel *

                        </label>

                        <input

                            type="text"

                            id="responderName"

                            name="responder_name"

                            maxlength="150"

                            placeholder="Enter personnel name"

                            required

                        >

                        <label for="actionTaken">

                            Action Taken *

                        </label>

                        <textarea

                            id="actionTaken"

                            name="action_taken"

                            maxlength="3000"

                            rows="4"

                            placeholder="Describe the veterinary action performed"

                            required

                        ></textarea>

                        <label for="responseAt">

                            Response Date and Time *

                        </label>

                        <input

                            type="datetime-local"

                            id="responseAt"

                            name="response_at"

                            value="${currentDateTime}"

                            required

                        >

                        <label for="responseRemarks">

                            Additional Remarks

                        </label>

                        <textarea

                            id="responseRemarks"

                            name="remarks"

                            maxlength="3000"

                            rows="3"

                            placeholder="Additional observations (optional)"

                        ></textarea>

                        <button

                            type="submit"

                            class="save-response-btn"

                        >

                            Save Response

                        </button>

                    </form>

                </div>

            ` : `

                <div class="modal-box">

                    <h4>Record Case Response</h4>

                    <p>

                        ${isArchived(report)

                            ? "This case has been archived. Previous response records remain available below."

                            : report.status === "Resolved"

                                ? "This case has been resolved. Previous response records remain available below."

                                : "The report must be verified before recording a case response."

                        }

                    </p>

                </div>

            `}

            <div class="modal-box">

                <h4>Case Response History</h4>

                <div id="caseResponseHistory">

                    <p>Loading response history...</p>

                </div>

            </div>

        </div>

    `;

}

// ==========================
// SAVE CASE RESPONSE
// ==========================

async function saveCaseResponse(

    reportId,

    form,

    historyContainer

) {

    const submitBtn =

        form.querySelector('button[type="submit"]');

    if (submitBtn.disabled) return;

    const formData = new FormData(form);

    formData.append("report_id", reportId);

    formData.append("csrf_token", csrfToken);

    const originalText = submitBtn.textContent;

    submitBtn.disabled = true;

    submitBtn.textContent = "Saving...";

    try {

        const response = await fetch(

            "php/save_response.php",

            {
                method: "POST",
                body: formData
            }

        );

        const result = await response.json();

        if (response.ok && result.success) {

            alert("Case response recorded successfully.");

            form.reset();

            await loadCaseResponses(

                reportId,

                historyContainer

            );

        } else {

            alert(

                result.message ||

                "Unable to save case response."

            );

        }

    } catch (error) {

        console.error("Save response error:", error);

        alert(

            "Unable to confirm the saved response. Check the response history before retrying."

        );

        await loadCaseResponses(

            reportId,

            historyContainer

        );

    } finally {

        submitBtn.disabled = false;

        submitBtn.textContent = originalText;

    }

}

// ==========================
// LOAD CASE RESPONSES
// ==========================

async function loadCaseResponses(

    reportId,

    historyContainer

) {

    if (!historyContainer) return;

    historyContainer.textContent =

        "Loading response history...";

    try {

        const response = await fetch(

            "php/get_responses.php?report_id=" +

            encodeURIComponent(reportId)

        );

        const result = await response.json();

        if (!response.ok || !result.success) {

            historyContainer.textContent =

                result.message ||

                "Unable to load response history.";

            return;

        }

        renderCaseResponses(

            result.responses,

            historyContainer

        );

    } catch (error) {

        console.error("Load responses error:", error);

        historyContainer.textContent =

            "Unable to retrieve case response history.";

    }

}

// ==========================
// RENDER CASE RESPONSE HISTORY
// ==========================

function renderCaseResponses(

    responses,

    historyContainer

) {

    if (!Array.isArray(responses)) {

        historyContainer.textContent =

            "Invalid response history.";

        return;

    }

    if (responses.length === 0) {

        historyContainer.innerHTML = `

            <p class="no-case-responses">

                No case responses recorded yet.

            </p>

        `;

        return;

    }

    historyContainer.innerHTML = `

        <p class="response-count">

            ${responses.length} response record(s)

        </p>

        ${responses.map(response => `

            <div class="case-response-item">

                <div class="case-response-date">

                    ${escapeHTML(response.response_at)}

                </div>

                <p>

                    <strong>Responding Personnel:</strong>

                    ${escapeHTML(response.responder_name)}

                </p>

                <p>
                    <strong>Action Taken:</strong>
                </p>

                <p class="response-text">

                    ${escapeHTML(response.action_taken)}

                </p>

                <p>
                    <strong>Remarks:</strong>
                </p>

                <p class="response-text">

                    ${escapeHTML(

                        response.remarks ||

                        "No additional remarks."

                    )}

                </p>

            </div>

        `).join("")}

    `;

}

// ==========================
// CLOSE MODAL BUTTON
// ==========================

closeModalBtn.addEventListener("click", function () {

    detailsModal.classList.add("hidden");

});

// ==========================
// CLOSE MODAL OUTSIDE CLICK
// ==========================

detailsModal.addEventListener("click", function (e) {

    if (e.target === detailsModal) {

        detailsModal.classList.add("hidden");

    }

});

// ==========================
// FILTER CURRENT REPORT TAB
// ==========================

function renderCurrentTab() {

    const keyword =

        searchInput.value.trim().toLowerCase();

    const filtered = reports.filter(report => {

        const archived = isArchived(report);

        // Separate active and archived reports

        if (archived !== (currentTab === "archived")) {

            return false;

        }

        // Search within the selected tab

        const searchableFields = [

            report.animalType,

            report.buildingArea,

            report.specificLocation,

            report.description,

            report.reportId

        ];

        return searchableFields.some(value =>

            String(value ?? "")

                .toLowerCase()

                .includes(keyword)

        );

    });

    renderReports(filtered);

}

// ==========================
// SWITCH REPORT TAB
// ==========================

function switchReportTab(tab) {

    currentTab = tab;

    activeReportsTab.classList.toggle(

        "active",

        tab === "active"

    );

    archivedReportsTab.classList.toggle(

        "active",

        tab === "archived"

    );

    activeReportsTab.setAttribute(

        "aria-pressed",

        String(tab === "active")

    );

    archivedReportsTab.setAttribute(

        "aria-pressed",

        String(tab === "archived")

    );

    searchInput.value = "";

    renderCurrentTab();

}

// ==========================
// ACTIVE REPORTS TAB
// ==========================

activeReportsTab.addEventListener("click", function () {

    switchReportTab("active");

});

// ==========================
// ARCHIVED REPORTS TAB
// ==========================

archivedReportsTab.addEventListener("click", function () {

    switchReportTab("archived");

});

// ==========================
// SEARCH
// ==========================

searchInput.addEventListener(

    "input",

    renderCurrentTab

);

// ==========================
// INITIALIZE
// ==========================

loadReports();