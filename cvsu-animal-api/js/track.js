
// ==========================
// TRACK REPORT ELEMENTS
// ==========================

const trackBtn = document.getElementById("trackBtn");
const trackInput = document.getElementById("trackInput");
const resultCard = document.getElementById("resultCard");
const resultContent = document.getElementById("resultContent");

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
// TRACK REPORT
// ==========================

trackBtn.addEventListener("click", async () => {

    const reportId = trackInput.value
        .trim()
        .toUpperCase();

    // ==========================
    // REQUIRED INPUT
    // ==========================

    if (reportId === "") {

        alert("Please enter your Report ID.");
        return;

    }

    // ==========================
    // REPORT ID VALIDATION
    // ==========================

    const validReportId =
        /^RPT-(?:[A-F0-9]{16}|[0-9]{10})$/.test(reportId);

    if (!validReportId) {

        alert("Please enter a valid Report ID.");
        return;

    }

    // ==========================
    // LOADING STATE
    // ==========================

    trackBtn.disabled = true;

    const originalButtonText = trackBtn.textContent;

    trackBtn.textContent = "Searching...";

    resultCard.classList.add("hidden");

    try {

        const response = await fetch(
            "php/track_report.php?reportId=" +
            encodeURIComponent(reportId)
        );

        const report = await response.json();

        resultCard.classList.remove("hidden");

        // ==========================
        // ERROR HANDLING
        // ==========================

        if (!response.ok || report.success === false) {

            resultContent.innerHTML = `
                <p style="color:red;">
                    ${escapeHTML(
                        report.message || "No report found."
                    )}
                </p>
            `;

            return;

        }

            
            // ==========================
            // STATUS BADGE
            // ==========================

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


            // ==========================
            // STATUS MESSAGE
            // ==========================

            let statusMessage = "Report status is currently unavailable.";

            if (report.status === "Pending") {

                statusMessage =
                    "Your report has been received and is waiting for veterinary review.";

            }

            if (report.status === "Verified") {

                statusMessage =
                    "Your report has been verified by the Veterinary Department and is awaiting an appropriate response.";

            }

            if (report.status === "In Progress") {

                statusMessage =
                    "The veterinary team is responding to this report.";

            }

            if (report.status === "Resolved") {

                statusMessage =
                    "The veterinary team has marked this report as resolved.";

            }


        // ==========================
        // DISPLAY REPORT SAFELY
        // ==========================

        resultContent.innerHTML = `

            <div class="report-top">

                <div class="report-id">
                    ${escapeHTML(report.report_id)}
                </div>

                <span class="badge ${badgeClass}">
                    ${escapeHTML(report.status)}
                </span>

            </div>

            <div class="report-description">

                <strong>Animal:</strong>
                ${escapeHTML(report.animal_type)}
                <br><br>

                <strong>Condition:</strong>
                ${escapeHTML(report.animal_condition)}
                <br><br>

                <strong>Location:</strong>
                ${escapeHTML(report.building_area)} -
                ${escapeHTML(report.specific_location)}
                <br><br>

                <strong>Submitted:</strong>
                ${escapeHTML(report.submitted_at)}
                <br><br>

                <strong>Latest Update</strong>

                <p style="margin-top:10px;">
                    ${escapeHTML(statusMessage)}
                </p>

            </div>

        `;

    } catch (error) {

        console.error("Tracking error:", error);

        resultCard.classList.remove("hidden");

        resultContent.innerHTML = `
            <p style="color:red;">
                Unable to connect to the server.
                Please try again.
            </p>
        `;

    } finally {

        // Restore tracking button
        trackBtn.disabled = false;

        trackBtn.textContent = originalButtonText;

    }

});
