
<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('citizen');

$pageTitle = 'Submit a Complaint';

$userId = (int) ($_SESSION['user_id'] ?? 0);
$errors = [];

$formData = [
    'ward_id' => '',
    'category_id' => '',
    'title' => '',
    'description' => '',
    'location' => '',
];

$wards = [];
$categories = [];

/*
|--------------------------------------------------------------------------
| Load active wards and categories
|--------------------------------------------------------------------------
*/

$wardResult = $conn->query(
    "SELECT id, ward_number, ward_name
     FROM wards
     WHERE is_active = 1
     ORDER BY ward_number ASC"
);

while ($ward = $wardResult->fetch_assoc()) {
    $wards[] = $ward;
}

$categoryResult = $conn->query(
    "SELECT id, category_name
     FROM complaint_categories
     WHERE is_active = 1
     ORDER BY category_name ASC"
);

while ($category = $categoryResult->fetch_assoc()) {
    $categories[] = $category;
}

/*
|--------------------------------------------------------------------------
| Handle complaint submission
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['ward_id'] = trim($_POST['ward_id'] ?? '');
    $formData['category_id'] = trim($_POST['category_id'] ?? '');
    $formData['title'] = trim($_POST['title'] ?? '');
    $formData['description'] = trim($_POST['description'] ?? '');
    $formData['location'] = trim($_POST['location'] ?? '');

    $wardId = filter_var($formData['ward_id'], FILTER_VALIDATE_INT);
    $categoryId = filter_var($formData['category_id'], FILTER_VALIDATE_INT);

    $latitudeInput = trim($_POST['latitude'] ?? '');
    $longitudeInput = trim($_POST['longitude'] ?? '');

    $latitude = null;
    $longitude = null;

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session verification failed. Please refresh the page and try again.';
    }

    if (!$wardId || $wardId < 1) {
        $errors[] = 'Please select a valid ward.';
    }

    if (!$categoryId || $categoryId < 1) {
        $errors[] = 'Please select a complaint category.';
    }

    if (mb_strlen($formData['title']) < 5 || mb_strlen($formData['title']) > 150) {
        $errors[] = 'The complaint title must be between 5 and 150 characters.';
    }

    if (mb_strlen($formData['description']) < 20 || mb_strlen($formData['description']) > 5000) {
        $errors[] = 'The description must be between 20 and 5000 characters.';
    }

    if ($formData['location'] === '' || mb_strlen($formData['location']) > 255) {
        $errors[] = 'Please enter the complaint location or a nearby landmark (maximum 255 characters).';
    }

    /*
    |--------------------------------------------------------------------------
    | Validate map coordinates
    |--------------------------------------------------------------------------
    */

    if ($latitudeInput !== '' || $longitudeInput !== '') {
        if (
            $latitudeInput === '' ||
            $longitudeInput === '' ||
            !is_numeric($latitudeInput) ||
            !is_numeric($longitudeInput)
        ) {
            $errors[] = 'Please select a valid location on the map.';
        } else {
            $latitude = (float) $latitudeInput;
            $longitude = (float) $longitudeInput;

            if (
                $latitude < -90 ||
                $latitude > 90 ||
                $longitude < -180 ||
                $longitude > 180
            ) {
                $errors[] = 'The selected map coordinates are invalid.';
                $latitude = null;
                $longitude = null;
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Confirm selected ward and category are active
    |--------------------------------------------------------------------------
    */

    if ($wardId && $wardId > 0) {
        $wardCheck = $conn->prepare(
            "SELECT id
             FROM wards
             WHERE id = ? AND is_active = 1
             LIMIT 1"
        );

        $wardCheck->bind_param('i', $wardId);
        $wardCheck->execute();

        $validWard = $wardCheck->get_result()->num_rows > 0;
        $wardCheck->close();

        if (!$validWard) {
            $errors[] = 'The selected ward is unavailable.';
        }
    }

    if ($categoryId && $categoryId > 0) {
        $categoryCheck = $conn->prepare(
            "SELECT id
             FROM complaint_categories
             WHERE id = ? AND is_active = 1
             LIMIT 1"
        );

        $categoryCheck->bind_param('i', $categoryId);
        $categoryCheck->execute();

        $validCategory = $categoryCheck->get_result()->num_rows > 0;
        $categoryCheck->close();

        if (!$validCategory) {
            $errors[] = 'The selected complaint category is unavailable.';
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validate uploaded photographs
    |--------------------------------------------------------------------------
    */

    $validUploads = [];
    $maxFiles = 3;
    $maxFileSize = 5 * 1024 * 1024;

    $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (isset($_FILES['images']) && is_array($_FILES['images']['name'])) {
        $fileCount = count($_FILES['images']['name']);
        $selectedFiles = 0;

        for ($i = 0; $i < $fileCount; $i++) {
            if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_NO_FILE) {
                $selectedFiles++;
            }
        }

        if ($selectedFiles > $maxFiles) {
            $errors[] = 'You can upload a maximum of 3 photographs.';
        } else {
            $fileInfo = new finfo(FILEINFO_MIME_TYPE);

            for ($i = 0; $i < $fileCount; $i++) {
                $uploadError = $_FILES['images']['error'][$i];

                if ($uploadError === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                if ($uploadError !== UPLOAD_ERR_OK) {
                    $errors[] = 'One of the photographs could not be uploaded. Please try again.';
                    continue;
                }

                $temporaryPath = $_FILES['images']['tmp_name'][$i];
                $fileSize = (int) $_FILES['images']['size'][$i];

                if (!is_uploaded_file($temporaryPath)) {
                    $errors[] = 'An invalid photograph upload was detected.';
                    continue;
                }

                if ($fileSize <= 0 || $fileSize > $maxFileSize) {
                    $errors[] = 'Each photograph must be smaller than 5 MB.';
                    continue;
                }

                $mimeType = $fileInfo->file($temporaryPath);

                if (!isset($allowedMimeTypes[$mimeType])) {
                    $errors[] = 'Only JPG, PNG, and WEBP photographs are allowed.';
                    continue;
                }

                $imageInfo = @getimagesize($temporaryPath);

                if ($imageInfo === false) {
                    $errors[] = 'One of the uploaded files is not a valid image.';
                    continue;
                }

                $validUploads[] = [
                    'tmp_name' => $temporaryPath,
                    'extension' => $allowedMimeTypes[$mimeType],
                ];
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Check upload directory
    |--------------------------------------------------------------------------
    */

    if (empty($errors)) {
        $uploadDirectory = __DIR__ . '/../uploads/complaints/';

        if (!is_dir($uploadDirectory)) {
            if (!mkdir($uploadDirectory, 0755, true)) {
                $errors[] = 'The upload directory could not be created.';
            }
        }

        if (!is_writable($uploadDirectory) && empty($errors)) {
            $errors[] = 'The photograph upload directory is not writable.';
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Save complaint and photographs
    |--------------------------------------------------------------------------
    */

    if (empty($errors)) {
        $movedFiles = [];
        $transactionStarted = false;

        try {
            $conn->begin_transaction();
            $transactionStarted = true;

            /*
             * Generate a unique complaint reference number.
             */
            $complaintNumber = '';
            $numberFound = false;

            for ($attempt = 0; $attempt < 10; $attempt++) {
                $complaintNumber = 'NS-' . date('Ymd') . '-' .
                    strtoupper(bin2hex(random_bytes(4)));

                $numberCheck = $conn->prepare(
                    "SELECT id
                     FROM complaints
                     WHERE complaint_number = ?
                     LIMIT 1"
                );

                $numberCheck->bind_param('s', $complaintNumber);
                $numberCheck->execute();

                $exists = $numberCheck->get_result()->num_rows > 0;
                $numberCheck->close();

                if (!$exists) {
                    $numberFound = true;
                    break;
                }
            }

            if (!$numberFound) {
                throw new RuntimeException('Could not generate a complaint reference number.');
            }

            $title = $formData['title'];
            $description = $formData['description'];
            $location = $formData['location'];
            $priority = 'medium';
            $status = 'submitted';
            $firstImagePath = null;

            $latitudeDb = $latitude === null ? null : (string) $latitude;
            $longitudeDb = $longitude === null ? null : (string) $longitude;

            $insertComplaint = $conn->prepare(
                "INSERT INTO complaints
                    (
                        complaint_number,
                        citizen_id,
                        ward_id,
                        category_id,
                        title,
                        description,
                        location,
                        image_path,
                        latitude,
                        longitude,
                        priority,
                        status
                    )
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $insertComplaint->bind_param(
                'siiissssssss',
                $complaintNumber,
                $userId,
                $wardId,
                $categoryId,
                $title,
                $description,
                $location,
                $firstImagePath,
                $latitudeDb,
                $longitudeDb,
                $priority,
                $status
            );

            $insertComplaint->execute();
            $complaintId = (int) $conn->insert_id;
            $insertComplaint->close();

            /*
             * Move uploaded files and save their database records.
             */
            foreach ($validUploads as $upload) {
                $fileName = 'complaint_' . $complaintId . '_' .
                    bin2hex(random_bytes(12)) . '.' . $upload['extension'];

                $destination = $uploadDirectory . $fileName;
                $relativePath = 'uploads/complaints/' . $fileName;

                if (!move_uploaded_file($upload['tmp_name'], $destination)) {
                    throw new RuntimeException('A photograph could not be saved. Please try again.');
                }

                $movedFiles[] = $destination;

                $imageInsert = $conn->prepare(
                    "INSERT INTO complaint_images (complaint_id, image_path)
                     VALUES (?, ?)"
                );

                $imageInsert->bind_param('is', $complaintId, $relativePath);
                $imageInsert->execute();
                $imageInsert->close();

                if ($firstImagePath === null) {
                    $firstImagePath = $relativePath;
                }
            }

            /*
             * Keep the first photograph in the legacy image_path column.
             */
            if ($firstImagePath !== null) {
                $imageUpdate = $conn->prepare(
                    "UPDATE complaints
                     SET image_path = ?
                     WHERE id = ?"
                );

                $imageUpdate->bind_param('si', $firstImagePath, $complaintId);
                $imageUpdate->execute();
                $imageUpdate->close();
            }

            /*
             * Record initial complaint history.
             */
            $oldStatus = null;
            $updateMessage = 'Complaint submitted by citizen.';

            $historyInsert = $conn->prepare(
                "INSERT INTO complaint_updates
                    (complaint_id, updated_by, old_status, new_status, update_message)
                 VALUES (?, ?, ?, ?, ?)"
            );

            $historyInsert->bind_param(
                'iisss',
                $complaintId,
                $userId,
                $oldStatus,
                $status,
                $updateMessage
            );

            $historyInsert->execute();
            $historyInsert->close();

            logAudit(
                'complaint_submitted',
                'complaint',
                $complaintId,
                'Citizen submitted complaint ' . $complaintNumber . '.'
            );

            $conn->commit();
            $transactionStarted = false;

            header('Location: my-complaints.php?submitted=1');
            exit;

        } catch (Throwable $e) {
            if ($transactionStarted) {
                $conn->rollback();
            }

            foreach ($movedFiles as $filePath) {
                if (is_file($filePath)) {
                    unlink($filePath);
                }
            }

            error_log('NagarSewa complaint submission error: ' . $e->getMessage());
            $errors[] = 'Your complaint could not be submitted. Please try again.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .complaint-form-wrap {
        max-width: 1050px;
        margin: 0 auto;
    }

    .complaint-intro {
        margin-bottom: 24px;
    }

    .complaint-intro h1 {
        margin-bottom: 8px;
    }

    .complaint-intro p {
        color: var(--text-muted, #64748b);
        margin: 0;
    }

    .form-section {
        margin-bottom: 25px;
    }

    .form-section-title {
        font-size: 16px;
        font-weight: 700;
        margin-bottom: 15px;
        color: var(--text-primary, #172b4d);
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
    }

    .form-group {
        margin-bottom: 17px;
    }

    .form-group.full-width {
        grid-column: 1 / -1;
    }

    .form-group label {
        display: block;
        font-weight: 600;
        margin-bottom: 7px;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        box-sizing: border-box;
    }

    .form-help {
        display: block;
        color: var(--text-muted, #64748b);
        font-size: 13px;
        margin-top: 6px;
    }

    .map-panel {
        border: 1px solid var(--border-color, #dce3ec);
        border-radius: 12px;
        overflow: hidden;
        background: #fff;
    }

    .map-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        padding: 14px;
    }

    .map-toolbar p {
        margin: 0;
        font-size: 13px;
        color: var(--text-muted, #64748b);
    }

    #complaintMap {
        width: 100%;
        height: 350px;
        background: #e8edf2;
        z-index: 1;
    }

    .map-coordinates {
        padding: 12px 14px;
        font-size: 13px;
        background: #f8fafc;
        border-top: 1px solid var(--border-color, #dce3ec);
        color: #475569;
    }

    .map-link {
        display: none;
        margin-top: 8px;
    }

    .map-link a {
        font-weight: 600;
    }

    .photo-upload-box {
        border: 1px dashed var(--border-color, #cbd5e1);
        border-radius: 12px;
        padding: 18px;
        background: #f8fafc;
    }

    .photo-preview-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
        margin-top: 14px;
    }

    .photo-preview {
        border: 1px solid #dce3ec;
        border-radius: 9px;
        overflow: hidden;
        background: #fff;
    }

    .photo-preview img {
        display: block;
        width: 100%;
        height: 130px;
        object-fit: cover;
    }

    .photo-preview span {
        display: block;
        padding: 7px;
        font-size: 12px;
        overflow-wrap: anywhere;
    }

    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        margin-top: 24px;
        flex-wrap: wrap;
    }

    .location-status {
        font-size: 13px;
        color: #475569;
        margin-top: 8px;
    }

    @media (max-width: 700px) {
        .form-grid {
            grid-template-columns: 1fr;
        }

        #complaintMap {
            height: 290px;
        }

        .photo-preview-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .form-actions {
            flex-direction: column;
        }

        .form-actions button,
        .form-actions a {
            width: 100%;
            text-align: center;
        }
    }
</style>

<div class="complaint-form-wrap">

    <div class="page-header complaint-intro">
        <div>
            <span class="eyebrow">Citizen Services</span>
            <h1>Submit a Complaint</h1>
            <p>Report a municipal issue to Godawari Municipality.</p>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert">
            <strong>Please correct the following:</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">

            <form method="POST" enctype="multipart/form-data" id="complaintForm">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                <input type="hidden" name="latitude" id="latitude"
                       value="<?= e($_POST['latitude'] ?? '') ?>">

                <input type="hidden" name="longitude" id="longitude"
                       value="<?= e($_POST['longitude'] ?? '') ?>">

                <div class="form-section">
                    <h2 class="form-section-title">1. Complaint Information</h2>

                    <div class="form-grid">

                        <div class="form-group">
                            <label for="ward_id">Ward <span aria-hidden="true">*</span></label>

                            <select name="ward_id" id="ward_id" required>
                                <option value="">Select your ward</option>

                                <?php foreach ($wards as $ward): ?>
                                    <option
                                        value="<?= (int) $ward['id'] ?>"
                                        <?= (string) $formData['ward_id'] === (string) $ward['id'] ? 'selected' : '' ?>
                                    >
                                        Ward <?= (int) $ward['ward_number'] ?> — <?= e($ward['ward_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="category_id">Complaint Category <span aria-hidden="true">*</span></label>

                            <select name="category_id" id="category_id" required>
                                <option value="">Select a category</option>

                                <?php foreach ($categories as $category): ?>
                                    <option
                                        value="<?= (int) $category['id'] ?>"
                                        <?= (string) $formData['category_id'] === (string) $category['id'] ? 'selected' : '' ?>
                                    >
                                        <?= e($category['category_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group full-width">
                            <label for="title">Complaint Title <span aria-hidden="true">*</span></label>

                            <input
                                type="text"
                                id="title"
                                name="title"
                                maxlength="150"
                                minlength="5"
                                value="<?= e($formData['title']) ?>"
                                placeholder="Briefly describe the issue"
                                required
                            >
                        </div>

                        <div class="form-group full-width">
                            <label for="description">Complaint Description <span aria-hidden="true">*</span></label>

                            <textarea
                                id="description"
                                name="description"
                                rows="6"
                                minlength="20"
                                maxlength="5000"
                                placeholder="Explain the issue, when you noticed it, and how it affects the community..."
                                required
                            ><?= e($formData['description']) ?></textarea>

                            <span class="form-help">
                                Provide clear details so the responsible team can understand the issue.
                            </span>
                        </div>

                        <div class="form-group full-width">
                            <label for="location">Location Details / Nearby Landmark <span aria-hidden="true">*</span></label>

                            <input
                                type="text"
                                id="location"
                                name="location"
                                maxlength="255"
                                value="<?= e($formData['location']) ?>"
                                placeholder="Example: Near the local health post, Godawari"
                                required
                            >

                            <span class="form-help">
                                Enter a road name, landmark, neighbourhood, or other useful location description.
                            </span>
                        </div>

                    </div>
                </div>

                <div class="form-section">
                    <h2 class="form-section-title">2. Pin the Complaint Location</h2>

                    <div class="map-panel">
                        <div class="map-toolbar">
                            <p>Click on the map to mark where the issue is located.</p>

                            <button
                                type="button"
                                class="btn btn-secondary btn-sm"
                                id="useCurrentLocation"
                            >
                                <span aria-hidden="true">◎</span> Use My Current Location
                            </button>
                        </div>

                        <div id="complaintMap" aria-label="Map for selecting complaint location"></div>

                        <div class="map-coordinates">
                            <div id="coordinateText">No map location selected yet.</div>

                            <div class="map-link" id="googleMapsLink">
                                <a
                                    href="#"
                                    id="openGoogleMaps"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    Open selected location in Google Maps
                                </a>
                            </div>
                        </div>
                    </div>

                    <p class="form-help">
                        Selecting a map location is optional. Your browser will ask permission before sharing your current location.
                    </p>

                    <div class="location-status" id="locationStatus" role="status"></div>
                </div>

                <div class="form-section">
                    <h2 class="form-section-title">3. Attach Photographs</h2>

                    <div class="photo-upload-box">
                        <div class="form-group">
                            <label for="images">Upload Complaint Photographs</label>

                            <input
                                type="file"
                                id="images"
                                name="images[]"
                                accept="image/jpeg,image/png,image/webp"
                                multiple
                            >

                            <span class="form-help">
                                You may attach up to 3 photographs. JPG, PNG, or WEBP only.
                                Maximum 5 MB per photograph.
                            </span>
                        </div>

                        <div class="photo-preview-grid" id="photoPreview"></div>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>

                    <button type="submit" class="btn btn-primary" id="submitButton">
                        Submit Complaint
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
    crossorigin=""
>

<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""
></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');
    const coordinateText = document.getElementById('coordinateText');
    const googleMapsLink = document.getElementById('googleMapsLink');
    const openGoogleMaps = document.getElementById('openGoogleMaps');
    const locationStatus = document.getElementById('locationStatus');
    const currentLocationButton = document.getElementById('useCurrentLocation');

    const defaultLatitude = 27.592;
    const defaultLongitude = 85.377;

    const map = L.map('complaintMap').setView(
        [defaultLatitude, defaultLongitude],
        13
    );

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    let marker = null;

    function setSelectedLocation(latitude, longitude) {
        latitude = Number(latitude);
        longitude = Number(longitude);

        if (
            !Number.isFinite(latitude) ||
            !Number.isFinite(longitude) ||
            latitude < -90 ||
            latitude > 90 ||
            longitude < -180 ||
            longitude > 180
        ) {
            locationStatus.textContent = 'The selected coordinates are invalid.';
            return;
        }

        latitudeInput.value = latitude.toFixed(7);
        longitudeInput.value = longitude.toFixed(7);

        if (marker) {
            marker.setLatLng([latitude, longitude]);
        } else {
            marker = L.marker([latitude, longitude]).addTo(map);
        }

        coordinateText.textContent =
            'Selected coordinates: ' +
            latitude.toFixed(6) + ', ' +
            longitude.toFixed(6);

        openGoogleMaps.href =
            'https://www.google.com/maps/search/?api=1&query=' +
            encodeURIComponent(latitude + ',' + longitude);

        googleMapsLink.style.display = 'block';
        locationStatus.textContent = 'Location selected successfully.';
    }

    map.on('click', function (event) {
        setSelectedLocation(event.latlng.lat, event.latlng.lng);
    });

    /*
     * Restore coordinates after a validation error.
     */
    if (latitudeInput.value !== '' && longitudeInput.value !== '') {
        const savedLatitude = Number(latitudeInput.value);
        const savedLongitude = Number(longitudeInput.value);

        if (
            Number.isFinite(savedLatitude) &&
            Number.isFinite(savedLongitude) &&
            savedLatitude >= -90 &&
            savedLatitude <= 90 &&
            savedLongitude >= -180 &&
            savedLongitude <= 180
        ) {
            map.setView([savedLatitude, savedLongitude], 16);
            setSelectedLocation(savedLatitude, savedLongitude);
        }
    }

    /*
     * Browser geolocation.
     */
    currentLocationButton.addEventListener('click', function () {
        if (!navigator.geolocation) {
            locationStatus.textContent = 'Your browser does not support location sharing.';
            return;
        }

        currentLocationButton.disabled = true;
        currentLocationButton.textContent = 'Finding location...';
        locationStatus.textContent = 'Waiting for location permission...';

        navigator.geolocation.getCurrentPosition(
            function (position) {
                const latitude = position.coords.latitude;
                const longitude = position.coords.longitude;

                map.setView([latitude, longitude], 17);
                setSelectedLocation(latitude, longitude);

                currentLocationButton.disabled = false;
                currentLocationButton.textContent = '◎ Use My Current Location';
            },
            function (error) {
                let message = 'Could not get your current location.';

                if (error.code === error.PERMISSION_DENIED) {
                    message = 'Location permission was denied. You can still select a point on the map.';
                } else if (error.code === error.POSITION_UNAVAILABLE) {
                    message = 'Your device could not determine its location.';
                } else if (error.code === error.TIMEOUT) {
                    message = 'Location request timed out. Please try again.';
                }

                locationStatus.textContent = message;
                currentLocationButton.disabled = false;
                currentLocationButton.textContent = '◎ Use My Current Location';
            },
            {
                enableHighAccuracy: true,
                timeout: 15000,
                maximumAge: 60000
            }
        );
    });

    /*
     * Photograph previews and client-side checks.
     */
    const imageInput = document.getElementById('images');
    const photoPreview = document.getElementById('photoPreview');

    const maxFiles = 3;
    const maxFileSize = 5 * 1024 * 1024;
    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

    let previewUrls = [];

    imageInput.addEventListener('change', function () {
        previewUrls.forEach(function (url) {
            URL.revokeObjectURL(url);
        });

        previewUrls = [];
        photoPreview.innerHTML = '';

        const files = Array.from(imageInput.files);

        if (files.length > maxFiles) {
            alert('You can select a maximum of 3 photographs.');
            imageInput.value = '';
            return;
        }

        for (const file of files) {
            if (!allowedTypes.includes(file.type)) {
                alert('Only JPG, PNG, and WEBP photographs are allowed.');
                imageInput.value = '';
                photoPreview.innerHTML = '';
                return;
            }

            if (file.size > maxFileSize) {
                alert('Each photograph must be smaller than 5 MB.');
                imageInput.value = '';
                photoPreview.innerHTML = '';
                return;
            }
        }

        files.forEach(function (file) {
            const previewUrl = URL.createObjectURL(file);
            previewUrls.push(previewUrl);

            const wrapper = document.createElement('div');
            wrapper.className = 'photo-preview';

            const image = document.createElement('img');
            image.src = previewUrl;
            image.alt = 'Selected complaint photograph';

            const name = document.createElement('span');
            name.textContent = file.name;

            wrapper.appendChild(image);
            wrapper.appendChild(name);
            photoPreview.appendChild(wrapper);
        });
    });

    window.addEventListener('beforeunload', function () {
        previewUrls.forEach(function (url) {
            URL.revokeObjectURL(url);
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
