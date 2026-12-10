// ==========================
// ELEMENTS
// ==========================
const form = document.getElementById("reportForm");
const submitBtn = document.getElementById("submitBtn");

const photoUpload = document.getElementById("photoUpload");
const previewContainer = document.getElementById("previewContainer");

// ==========================
// CLIENT-SIDE IMAGE COMPRESSION
// ==========================

async function compressImage(file) {

    const allowedTypes = ["image/jpeg", "image/png"];
    const maxSize = 10 * 1024 * 1024;

    if (!allowedTypes.includes(file.type)) {
        throw new Error("Only JPG and PNG images are allowed.");
    }

    if (file.size > maxSize) {
        throw new Error("Image must not exceed 10MB.");
    }

    const maxWidth = 1280;
    const maxHeight = 1280;
    const quality = 0.8;

    const image = new Image();
    const imageURL = URL.createObjectURL(file);

    try {

        await new Promise((resolve, reject) => {

            image.onload = resolve;

            image.onerror = () => {
                reject(new Error("Unable to read the selected image."));
            };

            image.src = imageURL;

        });

        const scale = Math.min(
            maxWidth / image.naturalWidth,
            maxHeight / image.naturalHeight,
            1
        );

        const canvas = document.createElement("canvas");

        canvas.width = Math.max(
            1,
            Math.round(image.naturalWidth * scale)
        );

        canvas.height = Math.max(
            1,
            Math.round(image.naturalHeight * scale)
        );

        const ctx = canvas.getContext("2d");

        if (!ctx) {
            throw new Error("Image compression is unavailable.");
        }

        // Prevent transparent PNG areas from becoming black
        ctx.fillStyle = "#ffffff";
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        ctx.drawImage(
            image,
            0,
            0,
            canvas.width,
            canvas.height
        );

        const blob = await new Promise((resolve, reject) => {

            canvas.toBlob(
                (blob) => {

                    if (blob) {
                        resolve(blob);
                    } else {
                        reject(new Error("Image compression failed."));
                    }

                },
                "image/jpeg",
                quality
            );

        });

        // Keep the original if compression increases file size
        if (blob.size >= file.size) {

            console.log("Original image retained.");

            return file;

        }

        const compressedFile = new File(
            [blob],
            "compressed_" + Date.now() + ".jpg",
            {
                type: "image/jpeg",
                lastModified: Date.now()
            }
        );

        console.log(
            "Original size:",
            (file.size / 1024).toFixed(2) + " KB"
        );

        console.log(
            "Compressed size:",
            (compressedFile.size / 1024).toFixed(2) + " KB"
        );

        console.log(
            "Size reduction:",
            ((1 - compressedFile.size / file.size) * 100)
                .toFixed(2) + "%"
        );

        return compressedFile;

    } finally {

        URL.revokeObjectURL(imageURL);

    }

}

// ==========================
// IMAGE PREVIEW
// ==========================
if (photoUpload) {

    photoUpload.addEventListener("change", function () {

        previewContainer.innerHTML = "";

        const file = photoUpload.files[0];

        if (!file) return;

        const allowedTypes = ["image/jpeg", "image/png"];
        const maxSize = 10 * 1024 * 1024;

        if (!allowedTypes.includes(file.type)) {
            alert("Only JPG and PNG images are allowed.");
            photoUpload.value = "";
            return;
        }

        if (file.size > maxSize) {
            alert("Image must not exceed 10MB.");
            photoUpload.value = "";
            return;
        }


        const reader = new FileReader();

        reader.onload = function (e) {

            const img = document.createElement("img");

            img.src = e.target.result;

            previewContainer.appendChild(img);

        };

        reader.readAsDataURL(file);

    });

}


// ==========================
// LEAFLET MAP AND DEVICE GPS
// ==========================

let marker = null;

const gpsLocationBtn =
    document.getElementById("gpsLocationBtn");

const gpsLocationStatus =
    document.getElementById("gpsLocationStatus");

const coordinatesInput =
    document.getElementById("coordinates");

if (document.getElementById("map")) {

    const map = L.map("map").setView(
        [14.197, 120.881],
        17
    );

    L.tileLayer(
        "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
        {
            attribution: "© OpenStreetMap"
        }
    ).addTo(map);

    // Prevent outdated GPS results from
    // overriding a manually selected location

    let locationRequestId = 0;

    // ==========================
    // LOCATION STATUS MESSAGE
    // ==========================

    function setLocationStatus(message, type = "info") {

        if (!gpsLocationStatus) return;

        gpsLocationStatus.textContent = message;

        gpsLocationStatus.className =
            "gps-location-status " + type;

    }

    // ==========================
    // RESET GPS BUTTON
    // ==========================

    function resetGPSButton() {

        if (!gpsLocationBtn) return;

        gpsLocationBtn.disabled = false;

        gpsLocationBtn.textContent =
            "📍 Use My Current Location";

    }

    // ==========================
    // COORDINATE VALIDATION
    // ==========================

    function validCoordinates(lat, lng) {

        return (
            Number.isFinite(lat) &&
            Number.isFinite(lng) &&
            lat >= -90 &&
            lat <= 90 &&
            lng >= -180 &&
            lng <= 180
        );

    }

    // ==========================
    // UPDATE COORDINATES INPUT
    // ==========================

    function updateCoordinates(lat, lng) {

        if (!validCoordinates(lat, lng)) {

            return false;

        }

        coordinatesInput.value =
            `Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}`;

        return true;

    }

    // ==========================
    // PLACE OR UPDATE MARKER
    // ==========================

    function placeMarker(lat, lng) {

        if (!validCoordinates(lat, lng)) {

            return false;

        }

        if (marker) {

            marker.setLatLng([lat, lng]);

        } else {

            marker = L.marker(
                [lat, lng],
                {
                    draggable: true
                }
            ).addTo(map);

            // Update coordinates after dragging

            marker.on("dragstart", function () {

                locationRequestId++;

                resetGPSButton();

            });

            marker.on("dragend", function () {

                const position = marker.getLatLng();

                const normalized = position.wrap();

                marker.setLatLng(normalized);

                updateCoordinates(
                    normalized.lat,
                    normalized.lng
                );

                setLocationStatus(
                    "Animal location adjusted manually.",
                    "success"
                );

            });

        }

        updateCoordinates(lat, lng);

        return true;

    }

    // ==========================
    // MANUAL MAP SELECTION
    // ==========================

    map.on("click", function (e) {

        // Cancel any pending GPS result

        locationRequestId++;

        resetGPSButton();

        const { lat, lng } = e.latlng.wrap();

        if (placeMarker(lat, lng)) {

            setLocationStatus(
                "Location selected manually.",
                "success"
            );

        }

    });

    // ==========================
    // DEVICE GPS LOCATION
    // ==========================

    if (gpsLocationBtn) {

        gpsLocationBtn.addEventListener(
            "click",
            function () {

                // Check secure browser context

                if (!window.isSecureContext) {

                    setLocationStatus(
                        "Location access requires HTTPS or localhost. Please select the location manually.",
                        "error"
                    );

                    return;

                }

                // Check browser compatibility

                if (!navigator.geolocation) {

                    setLocationStatus(
                        "Location detection is not supported by your browser. Please select the location manually.",
                        "error"
                    );

                    return;

                }

                const requestId = ++locationRequestId;

                gpsLocationBtn.disabled = true;

                gpsLocationBtn.textContent =
                    "Detecting location...";

                setLocationStatus(
                    "Please allow location access and wait while your location is being detected.",
                    "info"
                );

                // Request current device location

                navigator.geolocation.getCurrentPosition(

                    // ==========================
                    // SUCCESS CALLBACK
                    // ==========================

                    function (position) {

                        if (requestId !== locationRequestId) {

                            return;

                        }

                        const lat = position.coords.latitude;

                        const lng = position.coords.longitude;

                        const accuracy =
                            position.coords.accuracy;

                        if (!placeMarker(lat, lng)) {

                            setLocationStatus(
                                "Invalid location detected. Please select the location manually.",
                                "error"
                            );

                            resetGPSButton();

                            return;

                        }

                        // Center map on detected location

                        map.setView([lat, lng], 18);

                        // Display estimated accuracy

                        const accuracyMessage =
                            Number.isFinite(accuracy)
                                ? ` Estimated accuracy: ${Math.round(accuracy)} meters.`
                                : "";

                        setLocationStatus(
                            "Current location detected." +
                            accuracyMessage +
                            " Please adjust the marker to the animal's exact location.",
                            "success"
                        );

                        resetGPSButton();

                    },

                    // ==========================
                    // ERROR CALLBACK
                    // ==========================

                    function (error) {

                        if (requestId !== locationRequestId) {

                            return;

                        }

                        let message;

                        switch (error.code) {

                            case 1:

                                message =
                                    "Location permission denied.";

                                break;

                            case 2:

                                message =
                                    "Your current location is unavailable.";

                                break;

                            case 3:

                                message =
                                    "Location detection timed out.";

                                break;

                            default:

                                message =
                                    "Unable to detect your location.";

                        }

                        setLocationStatus(
                            message +
                            " Please select the location manually on the map.",
                            "error"
                        );

                        resetGPSButton();

                    },

                    // ==========================
                    // GEOLOCATION OPTIONS
                    // ==========================

                    {
                        enableHighAccuracy: true,
                        timeout: 15000,
                        maximumAge: 0
                    }

                );

            }
        );

    }

}


// ==========================
// SUBMIT REPORT
// ==========================

submitBtn.addEventListener("click", async function () {

    // HTML required validation
    if (!form.checkValidity()) {

        form.reportValidity();

        return;

    }

    submitBtn.disabled = true;
    submitBtn.innerText = "Submitting...";

    try {

       
        const formData = new FormData(form);

        // Compress image before uploading
        if (photoUpload.files.length > 0) {

            submitBtn.innerText = "Optimizing image...";

            const originalFile = photoUpload.files[0];

            const compressedFile = await compressImage(originalFile);

            formData.set("photo", compressedFile);

        }

        submitBtn.innerText = "Submitting...";


        const response = await fetch("php/submit_report.php", {

            method: "POST",
            body: formData

        });

        const responseText = await response.text();

        console.log("HTTP Status:", response.status);
        console.log("PHP Response:", responseText);

        const result = JSON.parse(responseText);

        if (result.success) {

            alert(
`Report submitted successfully!

Your Report ID:

${result.reportId}

Please save this Report ID.

You will use it to track your report.`
            );

            form.reset();

            previewContainer.innerHTML = "";

            window.location.href = "track.php";

        } else {

            alert(result.message || "Failed to submit report.");

        }

    } catch (error) {

        console.error(error);

        alert("An error occurred while submitting the report.");

    }

    submitBtn.disabled = false;
    submitBtn.innerText = "Submit Report";

});