<?php
require_once __DIR__ . "/Student_Auth.php";
$activeStudentPage = "attendance";
require __DIR__ . "/Student_Header.php";
?>
<section class="student-page-heading">
    <p class="home-eyebrow">ABSENSI MAHASISWA</p>
    <h1>Verifikasi masuk ruangan</h1>
    <p>Pilih ruangan dan jadwal mata kuliah, lalu ikuti verifikasi lokasi (geofencing) dan biometrik untuk mencatat kehadiran.</p>
</section>

<section class="student-content-panel">
    <div id="network-status-banner" class="network-status-banner" hidden></div>
    <p id="attendance-test-mode-notice" class="form-help" role="status" hidden></p>
    <p id="verification-status" class="community-data-status attendance-status" role="status" aria-live="polite">Memuat status ruangan...</p>

    <ol class="attendance-progress" id="attendance-progress" aria-label="Tahapan absensi">
        <li class="attendance-progress-step is-current" data-attendance-step>
            <span class="attendance-step-number">1</span>
            <span class="attendance-step-copy"><strong>Pilih jadwal</strong><small>Menunggu pilihan</small></span>
        </li>
        <li class="attendance-progress-step is-upcoming" data-attendance-step>
            <span class="attendance-step-number">2</span>
            <span class="attendance-step-copy"><strong>Lokasi</strong><small>Menunggu</small></span>
        </li>
        <li class="attendance-progress-step is-upcoming" data-attendance-step>
            <span class="attendance-step-number">3</span>
            <span class="attendance-step-copy"><strong>Biometrik</strong><small>Menunggu</small></span>
        </li>
        <li class="attendance-progress-step is-upcoming" data-attendance-step>
            <span class="attendance-step-number">4</span>
            <span class="attendance-step-copy"><strong>Wajah</strong><small>Menunggu</small></span>
        </li>
        <li class="attendance-progress-step is-upcoming" data-attendance-step>
            <span class="attendance-step-number">5</span>
            <span class="attendance-step-copy"><strong>Simpan</strong><small>Menunggu</small></span>
        </li>
    </ol>

    <div class="verification-layout">
        <div class="verification-controls">
            <label for="room-select">Pilih ruangan</label>
            <select id="room-select">
                <option value="">Memuat ruangan...</option>
            </select>

            <label for="schedule-select">Jadwal mata kuliah</label>
            <select id="schedule-select" disabled>
                <option value="">Pilih ruangan terlebih dahulu</option>
            </select>
            <p id="schedule-hint" class="form-help" role="status"></p>

            <!-- TAHAP 1: GEOFENCING / GPS -->
            <button type="button" id="gps-button" class="room-action lock-action" disabled>
                1. Periksa lokasi GPS (Radius 50–100m)
            </button>

            <div id="gps-info-box" class="gps-info-box" hidden>
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <strong>Status Lokasi Geofence:</strong>
                    <span id="gps-badge" class="gps-badge gps-badge-pending">Belum diperiksa</span>
                </div>
                <div id="gps-details">Menunggu penentuan titik koordinat...</div>
            </div>

            <!-- TAHAP 2: FINGERPRINT -->
            <button type="button" id="fingerprint-button" class="room-action lock-action" disabled>
                2. Verifikasi biometrik perangkat
            </button>
            <p id="fingerprint-status" class="form-help" role="status" aria-live="polite"></p>

            <!-- TAHAP 3: KAMERA WAJAH -->
            <button type="button" id="face-button" class="room-action open-action" disabled>
                3. Verifikasi manusia &amp; cocokkan wajah
            </button>

            <!-- TAHAP 4: CATAT ABSENSI -->
            <button type="button" id="enter-room-button" class="home-button" disabled>
                Catat absensi
            </button>
        </div>

        <div class="face-preview">
            <video id="face-video" autoplay muted playsinline></video>
            <canvas id="face-landmarks-overlay" aria-hidden="true"></canvas>
            <div class="face-landmarks-legend">
                <span aria-hidden="true"></span>
                Titik sensor melacak fitur wajah
            </div>
            <span id="camera-status">Kamera belum aktif</span>
        </div>
    </div>

    <p class="community-privacy-note">
        <strong>Ketentuan Absensi:</strong> Mahasiswa harus berada di dalam radius geofencing ruangan (50–100 meter). Pencocokan wajah membandingkan kamera dengan ciri wajah akun yang terdaftar dan meminta tantangan acak berupa kedipan atau gerakan kepala. Pemeriksaan keaktifan ini berjalan di browser dan belum merupakan layanan anti-spoof tingkat produksi. Verifikasi biometrik perangkat menggunakan WebAuthn dan memerlukan perangkat yang sudah didaftarkan serta koneksi HTTPS (kecuali localhost).
    </p>

    <dialog id="attendance-success-screen" class="attendance-success-screen" aria-labelledby="attendance-success-title">
        <div class="attendance-success-card">
            <button class="attendance-success-close" id="attendance-success-close" type="button" aria-label="Tutup notifikasi absensi">&times;</button>
            <span class="attendance-success-icon" aria-hidden="true">✓</span>
            <h2 id="attendance-success-title">Absensi berhasil!</h2>
            <p id="attendance-success-message"></p>
            <a class="home-button" href="Beranda.php" id="attendance-home-button">Kembali ke halaman utama</a>
        </div>
    </dialog>
</section>

<script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/dist/face-api.js"></script>
<script>
    const FACE_MODEL_URL = "https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/model";
    let faceModelsReady = false;
    async function loadFaceModels() {
        if (faceModelsReady) return;
        if (!window.faceapi) throw new Error("Pustaka pengenalan wajah gagal dimuat. Periksa koneksi internet.");
        await Promise.all([faceapi.nets.ssdMobilenetv1.loadFromUri(FACE_MODEL_URL), faceapi.nets.faceLandmark68Net.loadFromUri(FACE_MODEL_URL), faceapi.nets.faceRecognitionNet.loadFromUri(FACE_MODEL_URL)]);
        faceModelsReady = true;
    }
    const roomCsrfToken = <?= json_encode($studentCsrfToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const webauthnSupported = Boolean(window.isSecureContext && window.PublicKeyCredential && navigator.credentials);
    const roomSelect = document.getElementById("room-select");
    const scheduleSelect = document.getElementById("schedule-select");
    const scheduleHint = document.getElementById("schedule-hint");
    const attendanceTestModeNotice = document.getElementById("attendance-test-mode-notice");
    const verificationStatus = document.getElementById("verification-status");
    const gpsButton = document.getElementById("gps-button");
    const gpsInfoBox = document.getElementById("gps-info-box");
    const gpsBadge = document.getElementById("gps-badge");
    const gpsDetails = document.getElementById("gps-details");
    const fingerprintButton = document.getElementById("fingerprint-button");
    const fingerprintStatus = document.getElementById("fingerprint-status");
    const faceButton = document.getElementById("face-button");
    const enterRoomButton = document.getElementById("enter-room-button");
    const faceVideo = document.getElementById("face-video");
    const faceLandmarksCanvas = document.getElementById("face-landmarks-overlay");
    const faceLandmarksContext = faceLandmarksCanvas.getContext("2d");
    const cameraStatus = document.getElementById("camera-status");
    const attendanceSuccessScreen = document.getElementById("attendance-success-screen");
    const attendanceSuccessMessage = document.getElementById("attendance-success-message");
    const attendanceSuccessClose = document.getElementById("attendance-success-close");
    const networkBanner = document.getElementById("network-status-banner");
    const attendanceProgressSteps = Array.from(document.querySelectorAll("[data-attendance-step]"));
    let activeAttendanceDate = <?= json_encode(date("Y-m-d"), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    let roomsData = [];
    let activeSchedules = [];
    let scheduleLoadError = "";
    let openMinutesBefore = 15;
    let attendanceTestMode = false;
    let attendanceSundayBlocked = false;
    let currentRoom = null;
    let gpsVerified = false;
    let gpsCheckInProgress = false;
    let gpsRequestId = 0;
    let userCoords = { latitude: null, longitude: null };
    let fingerprintVerified = false;
    let fingerprintInProgress = false;
    let fingerprintProof = null;
    let faceVerified = false;
    let faceInProgress = false;
    let attendanceSubmitting = false;
    let cameraStream = null;
    let faceProof = null;
    let landmarkTrackingActive = false;
    let landmarkAnimationFrame = 0;

    // --- FITUR UX: DETEKSI KONEKSI ONLINE/OFFLINE ---
    function updateNetworkStatus() {
        if (!navigator.onLine) {
            networkBanner.textContent = "⚠️ Koneksi offline. Menampilkan data tersimpan dari cache perangkat.";
            networkBanner.className = "network-status-banner offline";
            networkBanner.hidden = false;
        } else {
            networkBanner.textContent = "✅ Koneksi internet kembali online.";
            networkBanner.className = "network-status-banner online";
            networkBanner.hidden = false;
            setTimeout(() => { networkBanner.hidden = true; }, 3500);
        }
    }
    window.addEventListener("online", updateNetworkStatus);
    window.addEventListener("offline", updateNetworkStatus);
    if (!navigator.onLine) updateNetworkStatus();

    // --- FORMULA HAVERSINE (Hitung Jarak GPS di Client) ---
    function calculateHaversineDistance(lat1, lon1, lat2, lon2) {
        const R = 6371000; // Radius bumi dalam meter
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                  Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                  Math.sin(dLon / 2) * Math.sin(dLon / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return Math.round(R * c);
    }

    function calculateEyeAspectRatio(eye) {
        const distance = (first, second) => Math.hypot(first.x - second.x, first.y - second.y);
        const horizontal = distance(eye[0], eye[3]);
        if (horizontal === 0) return 0;
        return (distance(eye[1], eye[5]) + distance(eye[2], eye[4])) / (2 * horizontal);
    }

    function getNormalizedNoseOffset(detection) {
        const nose = detection.landmarks.getNose();
        const leftEye = detection.landmarks.getLeftEye();
        const rightEye = detection.landmarks.getRightEye();
        const noseX = nose.reduce((sum, point) => sum + point.x, 0) / nose.length;
        const eyesX = (
            leftEye.reduce((sum, point) => sum + point.x, 0) / leftEye.length +
            rightEye.reduce((sum, point) => sum + point.x, 0) / rightEye.length
        ) / 2;
        return (noseX - eyesX) / Math.max(detection.detection.box.width, 1);
    }

    async function captureFrontalFaceDetection() {
        const deadline = Date.now() + 10000;
        let stableFrames = 0;
        while (Date.now() < deadline) {
            const detection = await faceapi
                .detectSingleFace(faceVideo, new faceapi.SsdMobilenetv1Options({ minConfidence: 0.6 }))
                .withFaceLandmarks()
                .withFaceDescriptor();
            if (detection && Math.abs(getNormalizedNoseOffset(detection)) <= 0.06) {
                drawFaceLandmarks(detection.landmarks);
                stableFrames++;
                if (stableFrames >= 3) return detection;
            } else {
                stableFrames = 0;
            }
            await new Promise(resolve => setTimeout(resolve, 200));
        }
        throw new Error("Tantangan berhasil. Hadapkan wajah lurus ke kamera dan diam sebentar untuk pencocokan.");
    }

    function clearFaceLandmarks() {
        if (faceLandmarksContext) {
            faceLandmarksContext.clearRect(0, 0, faceLandmarksCanvas.width, faceLandmarksCanvas.height);
        }
    }

    function drawFaceLandmarks(landmarks) {
        if (faceLandmarksCanvas.width !== faceVideo.videoWidth || faceLandmarksCanvas.height !== faceVideo.videoHeight) {
            faceLandmarksCanvas.width = faceVideo.videoWidth;
            faceLandmarksCanvas.height = faceVideo.videoHeight;
        }
        clearFaceLandmarks();
        const pointRadius = Math.max(2, faceVideo.videoWidth / 240);
        landmarks.positions.forEach((point) => {
            faceLandmarksContext.beginPath();
            faceLandmarksContext.arc(point.x, point.y, pointRadius, 0, Math.PI * 2);
            faceLandmarksContext.fillStyle = "#67e8f9";
            faceLandmarksContext.fill();
            faceLandmarksContext.beginPath();
            faceLandmarksContext.arc(point.x, point.y, pointRadius * 2, 0, Math.PI * 2);
            faceLandmarksContext.strokeStyle = "rgba(103, 232, 249, 0.55)";
            faceLandmarksContext.lineWidth = Math.max(1, faceVideo.videoWidth / 640);
            faceLandmarksContext.stroke();
        });
    }

    function stopLandmarkTracking() {
        landmarkTrackingActive = false;
        if (landmarkAnimationFrame) {
            cancelAnimationFrame(landmarkAnimationFrame);
            landmarkAnimationFrame = 0;
        }
    }

    function startLandmarkTracking() {
        stopLandmarkTracking();
        landmarkTrackingActive = true;
        let lastDetectionAt = 0;

        const trackLandmarks = async (timestamp) => {
            if (!landmarkTrackingActive) return;
            try {
                if (timestamp - lastDetectionAt >= 180 && faceVideo.readyState >= 2) {
                    lastDetectionAt = timestamp;
                    const detection = await faceapi
                        .detectSingleFace(faceVideo, new faceapi.SsdMobilenetv1Options({ minConfidence: 0.6 }))
                        .withFaceLandmarks();
                    if (!landmarkTrackingActive) return;
                    if (detection) {
                        drawFaceLandmarks(detection.landmarks);
                    } else {
                        clearFaceLandmarks();
                    }
                }
            } catch (error) {
                stopLandmarkTracking();
                clearFaceLandmarks();
                cameraStatus.textContent = "Pelacakan titik wajah berhenti: " + (error.message || "terjadi kesalahan.");
                return;
            }
            if (landmarkTrackingActive) {
                landmarkAnimationFrame = requestAnimationFrame(trackLandmarks);
            }
        };

        landmarkAnimationFrame = requestAnimationFrame(trackLandmarks);
    }

    function showAttendanceSuccess(message) {
        attendanceSuccessMessage.textContent = message;
        resetAttendanceForm("Absensi berhasil dicatat. Pilih ruangan dan jadwal untuk absensi berikutnya.");
        attendanceSuccessScreen.showModal();
        attendanceSuccessClose.focus();
    }

    function resetAttendanceForm(message) {
        roomSelect.value = "";
        currentRoom = null;
        resetVerification(message);
        renderScheduleOptions();
        updateAttendanceProgress();
    }

    attendanceSuccessClose.addEventListener("click", () => attendanceSuccessScreen.close());

    attendanceSuccessScreen.addEventListener("cancel", (event) => {
        event.preventDefault();
    });

    function currentWitaDate() {
        const parts = new Intl.DateTimeFormat("en-US", {
            timeZone: "Asia/Makassar",
            year: "numeric",
            month: "2-digit",
            day: "2-digit"
        }).formatToParts(new Date());
        const values = Object.fromEntries(parts.map(part => [part.type, part.value]));
        return `${values.year}-${values.month}-${values.day}`;
    }

    function checkAttendanceDayChange() {
        const today = currentWitaDate();
        if (today === activeAttendanceDate) return;

        activeAttendanceDate = today;
        if (attendanceSuccessScreen.open) attendanceSuccessScreen.close();
        resetAttendanceForm("Hari baru dimulai. Pilih ruangan untuk memulai absensi hari ini.");
        loadActiveSchedules();
    }

    function stopCamera() {
        stopLandmarkTracking();
        clearFaceLandmarks();
        if (cameraStream) {
            cameraStream.getTracks().forEach((track) => track.stop());
            cameraStream = null;
        }
        faceVideo.srcObject = null;
        cameraStatus.textContent = "Kamera belum aktif";
    }

    function updateFingerprintStep() {
        updateGpsButton();
        fingerprintButton.disabled = !gpsVerified || fingerprintVerified || fingerprintInProgress;
        fingerprintButton.setAttribute("aria-busy", String(fingerprintInProgress));
        fingerprintButton.classList.toggle("is-verified", fingerprintVerified);
        fingerprintButton.textContent = fingerprintInProgress
            ? "Memverifikasi biometrik..."
            : fingerprintVerified
                ? "2. Biometrik perangkat terverifikasi"
                : "2. Verifikasi biometrik perangkat";
        faceButton.disabled = !fingerprintVerified || fingerprintInProgress;
        updateAttendanceProgress();
    }

    function updateGpsButton() {
        gpsButton.disabled = gpsCheckInProgress || !(roomSelect.value && scheduleSelect.value) || gpsVerified;
        gpsButton.setAttribute("aria-busy", String(gpsCheckInProgress));
        gpsButton.classList.toggle("is-verified", gpsVerified);
        gpsButton.textContent = gpsCheckInProgress
            ? "Mencari lokasi..."
            : gpsVerified
                ? "1. Lokasi terverifikasi"
                : "1. Periksa lokasi GPS (Radius 50–100m)";
    }

    function updateAttendanceProgress() {
        const hasSchedule = Boolean(roomSelect.value && scheduleSelect.value);
        const currentStep = !hasSchedule ? 0
            : !gpsVerified ? 1
                : !fingerprintVerified ? 2
                    : !faceVerified ? 3
                        : 4;
        const currentStatus = [
            "Pilih ruangan dan jadwal",
            "Siap memeriksa lokasi",
            "Siap memverifikasi",
            "Siap mencocokkan wajah",
            "Siap mencatat absensi"
        ];

        attendanceProgressSteps.forEach((step, index) => {
            const complete = index < currentStep;
            const current = index === currentStep;
            step.classList.toggle("is-complete", complete);
            step.classList.toggle("is-current", current);
            step.classList.toggle("is-upcoming", !complete && !current);
            if (current) step.setAttribute("aria-current", "step");
            else step.removeAttribute("aria-current");

            step.querySelector(".attendance-step-number").textContent = complete ? "✓" : String(index + 1);
            const status = step.querySelector(".attendance-step-copy small");
            status.textContent = complete ? "Selesai" : current
                ? attendanceSubmitting ? "Menyimpan..." : currentStatus[index]
                : "Menunggu";

            if (current && index === 2 && fingerprintInProgress) status.textContent = "Memproses biometrik...";
            if (current && index === 3 && faceInProgress) status.textContent = "Memindai wajah...";
        });
    }

    function resetVerification(message) {
        gpsRequestId += 1;
        gpsCheckInProgress = false;
        gpsVerified = false;
        fingerprintVerified = false;
        fingerprintInProgress = false;
        fingerprintProof = null;
        faceVerified = false;
        faceProof = null;
        userCoords = { latitude: null, longitude: null };

        updateGpsButton();
        gpsInfoBox.hidden = true;
        gpsBadge.textContent = "Belum diperiksa";
        gpsBadge.className = "gps-badge gps-badge-pending";

        fingerprintStatus.textContent = "";
        updateFingerprintStep();
        enterRoomButton.disabled = true;
        stopCamera();
        verificationStatus.textContent = message;
        updateAttendanceProgress();
    }

    async function loadRoomsForStudent() {
        try {
            const response = await fetch("../Koneksi/Room.php", { headers: { Accept: "application/json" } });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message);
            roomsData = result.rooms || [];

            // Simpan cache lokal untuk mode offline
            try { localStorage.setItem("siabak_rooms_cache", JSON.stringify(roomsData)); } catch (e) {}

            populateRoomsSelect(roomsData);
            verificationStatus.textContent = "Pilih ruangan, lalu periksa lokasi GPS untuk memulai absensi.";
        } catch (error) {
            // Coba ambil dari cache lokal jika offline
            const cached = localStorage.getItem("siabak_rooms_cache");
            if (cached) {
                try {
                    roomsData = JSON.parse(cached);
                    populateRoomsSelect(roomsData);
                    verificationStatus.textContent = "Memuat daftar ruangan dari penyimpanan cache lokal (Offline).";
                    return;
                } catch (e) {}
            }
            verificationStatus.textContent = error.message || "Daftar ruangan tidak dapat dimuat.";
        }
    }

    function formatClock(timeValue) {
        return timeValue ? String(timeValue).slice(0, 5) : "--:--";
    }

    async function loadActiveSchedules() {
        try {
            const response = await fetch("../Koneksi/Room.php?view=schedules", { headers: { Accept: "application/json" }, cache: "no-store" });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message);
            activeSchedules = result.schedules || [];
            scheduleLoadError = "";
            openMinutesBefore = result.open_minutes_before || openMinutesBefore;
            attendanceTestMode = result.test_mode === true;
            attendanceSundayBlocked = result.is_sunday === true;
            attendanceTestModeNotice.hidden = !attendanceTestMode;
            attendanceTestModeNotice.textContent = attendanceTestMode
                ? "MODE UJI COBA AKTIF: absensi dapat dilakukan kapan saja untuk jadwal terdaftar. Ruangan harus tetap terbuka, dan GPS, radius, serta verifikasi biometrik tetap diperiksa."
                : "";
        } catch (error) {
            activeSchedules = [];
            scheduleLoadError = error.message || "Periksa koneksi dan sesi login.";
            attendanceTestMode = false;
            attendanceSundayBlocked = false;
            attendanceTestModeNotice.hidden = true;
        }
        // Jangan mengubah pilihan saat mahasiswa sudah di tengah verifikasi.
        if (!gpsVerified) renderScheduleOptions();
    }

    function renderScheduleOptions() {
        const previous = scheduleSelect.value;
        const roomName = roomSelect.value;
        scheduleSelect.replaceChildren();
        scheduleHint.textContent = "";

        if (!roomName) {
            scheduleSelect.add(new Option("Pilih ruangan terlebih dahulu", ""));
            scheduleSelect.disabled = true;
            updateAttendanceProgress();
            return;
        }

        if (scheduleLoadError) {
            scheduleSelect.add(new Option("Jadwal gagal dimuat", ""));
            scheduleSelect.disabled = true;
            scheduleHint.textContent = `Jadwal mata kuliah tidak dapat dimuat: ${scheduleLoadError}`;
            updateGpsButton();
            updateAttendanceProgress();
            return;
        }

        const matches = activeSchedules.filter(item => String(item.RoomName).trim().toLowerCase() === roomName.trim().toLowerCase());
        if (matches.length === 0) {
            scheduleSelect.add(new Option(
                attendanceSundayBlocked
                    ? "Absensi tidak tersedia hari Minggu"
                    : attendanceTestMode
                        ? "Tidak ada jadwal terdaftar"
                        : "Tidak ada kelas berlangsung",
                ""
            ));
            scheduleSelect.disabled = true;
            scheduleHint.textContent = attendanceSundayBlocked
                ? "Absensi tidak tersedia pada hari Minggu."
                : attendanceTestMode
                    ? `Belum ada jadwal mata kuliah yang terdaftar di ${roomName}.`
                    : `Tidak ada mata kuliah di ${roomName} saat ini. Absensi dibuka ${openMinutesBefore} menit sebelum kelas dimulai sampai kelas selesai.`;
        } else {
            if (matches.length > 1 || attendanceTestMode) scheduleSelect.add(new Option("Pilih mata kuliah", ""));
            matches.forEach(item => {
                const day = attendanceTestMode ? `${item.DayName} · ` : "";
                scheduleSelect.add(new Option(`${day}${item.CourseName} (${formatClock(item.StartTime)}-${formatClock(item.EndTime)})`, item.Id));
            });
            scheduleSelect.disabled = !attendanceTestMode && matches.length === 1;
            if (matches.some(item => String(item.Id) === previous)) {
                scheduleSelect.value = previous;
            } else if (matches.length === 1 && !attendanceTestMode) {
                scheduleSelect.value = String(matches[0].Id);
            }
            scheduleHint.textContent = attendanceTestMode
                ? "Pilih jadwal terdaftar untuk uji radius lokasi; hari dan jam jadwal tidak membatasi absensi dalam mode uji coba."
                : matches.length === 1
                    ? "Mata kuliah dipilih otomatis sesuai jadwal ruangan ini."
                    : "Ada lebih dari satu kelas di ruangan ini. Pilih mata kuliah Anda.";
        }
        updateGpsButton();
        updateAttendanceProgress();
    }

    function populateRoomsSelect(rooms) {
        roomSelect.replaceChildren(new Option("Pilih ruangan", ""));
        rooms.forEach((room) => {
            const locked = room.RoomStatus === "locked";
            roomSelect.add(new Option(`${room.RoomName}${locked ? " - TERKUNCI" : " - TERBUKA"}`, room.RoomName));
        });
    }

    roomSelect.addEventListener("change", () => {
        const selectedName = roomSelect.value;
        currentRoom = roomsData.find(r => r.RoomName === selectedName) || null;
        resetVerification(selectedName
            ? "Pilih mata kuliah, lalu lakukan pemeriksaan lokasi GPS."
            : "Pilih ruangan terlebih dahulu.");
        renderScheduleOptions();
        updateAttendanceProgress();
        if (selectedName && scheduleSelect.value) {
            verificationStatus.textContent = "Tahap 1: Lakukan pemeriksaan lokasi GPS untuk memastikan Anda berada di ruangan kelas.";
        } else if (selectedName) {
            verificationStatus.textContent = scheduleHint.textContent || "Pilih mata kuliah terlebih dahulu.";
        }
    });

    scheduleSelect.addEventListener("change", () => {
        resetVerification(scheduleSelect.value
            ? "Tahap 1: Lakukan pemeriksaan lokasi GPS untuk memastikan Anda berada di ruangan kelas."
            : "Pilih mata kuliah terlebih dahulu.");
    });

    // --- TAHAP 1: VALIDASI GEOFENCING / GPS ---
    gpsButton.addEventListener("click", () => {
        if (!currentRoom) {
            verificationStatus.textContent = "Pilih ruangan terlebih dahulu.";
            return;
        }
        if (gpsCheckInProgress) return;

        const requestId = ++gpsRequestId;
        gpsCheckInProgress = true;
        updateGpsButton();
        gpsInfoBox.hidden = false;
        gpsBadge.textContent = "Mendeteksi...";
        gpsBadge.className = "gps-badge gps-badge-pending";
        gpsDetails.textContent = "Meminta koordinat GPS perangkat...";

        const hasRoomCoordinates = currentRoom.Latitude !== undefined && currentRoom.Latitude !== null &&
            String(currentRoom.Latitude).trim() !== "" &&
            currentRoom.Longitude !== undefined && currentRoom.Longitude !== null &&
            String(currentRoom.Longitude).trim() !== "";
        const targetLat = Number(currentRoom.Latitude);
        const targetLon = Number(currentRoom.Longitude);
        const maxRadius = currentRoom.RadiusMeters ? parseInt(currentRoom.RadiusMeters, 10) : 100;

        if (!hasRoomCoordinates || !Number.isFinite(targetLat) || !Number.isFinite(targetLon) ||
            targetLat < -90 || targetLat > 90 || targetLon < -180 || targetLon > 180) {
            gpsCheckInProgress = false;
            gpsVerified = false;
            gpsBadge.textContent = "Lokasi ruangan belum diatur ❌";
            gpsBadge.className = "gps-badge gps-badge-out-range";
            gpsDetails.textContent = "Koordinat ruangan belum dikonfigurasi. Minta dosen atau admin mengatur geofence ruangan.";
            updateFingerprintStep();
            return;
        }

        if (!navigator.geolocation) {
            gpsCheckInProgress = false;
            gpsBadge.textContent = "GPS Tidak Didukung ❌";
            gpsBadge.className = "gps-badge gps-badge-out-range";
            gpsDetails.textContent = "Perangkat browser Anda tidak mendukung Geolocation API.";
            updateGpsButton();
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (position) => {
                if (requestId !== gpsRequestId) return;
                gpsCheckInProgress = false;
                userCoords.latitude = position.coords.latitude;
                userCoords.longitude = position.coords.longitude;
                const distance = calculateHaversineDistance(userCoords.latitude, userCoords.longitude, targetLat, targetLon);

                if (distance <= maxRadius) {
                    gpsVerified = true;
                    gpsBadge.textContent = `Di dalam radius (${distance}m) ✅`;
                    gpsBadge.className = "gps-badge gps-badge-in-range";
                    gpsDetails.innerHTML = `Koordinat: ${userCoords.latitude.toFixed(6)}, ${userCoords.longitude.toFixed(6)}<br />Jarak ke ruangan: <strong>${distance} meter</strong> (Batas maksimal: ${maxRadius}m).`;
                    updateFingerprintStep();
                    verificationStatus.textContent = "Lokasi terverifikasi di area kampus. Lanjutkan ke Tahap 2: Verifikasi Sidik Jari.";
                } else {
                    gpsVerified = false;
                    gpsBadge.textContent = `Di luar radius (${distance}m) ❌`;
                    gpsBadge.className = "gps-badge gps-badge-out-range";
                    gpsDetails.innerHTML = `Koordinat Anda: ${userCoords.latitude.toFixed(6)}, ${userCoords.longitude.toFixed(6)}<br />Jarak Anda: <strong>${distance} meter</strong> (Melebihi batas maksimal ${maxRadius}m). Silakan berada di sekitar ruangan kelas.`;
                    updateFingerprintStep();
                    verificationStatus.textContent = "Akses absensi ditolak karena posisi Anda berada di luar radius ruangan.";
                }
            },
            (err) => {
                if (requestId !== gpsRequestId) return;
                gpsCheckInProgress = false;
                gpsVerified = false;
                gpsBadge.textContent = "Izin Ditolak / Gagal ❌";
                gpsBadge.className = "gps-badge gps-badge-out-range";
                gpsDetails.innerHTML = `Tidak dapat membaca GPS (${err.message}). Pastikan izin lokasi browser aktif.`;
                updateFingerprintStep();
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    });

    function decodeBase64Url(value) {
        const base64 = value.replace(/-/g, "+").replace(/_/g, "/");
        const padded = base64 + "=".repeat((4 - base64.length % 4) % 4);
        return Uint8Array.from(atob(padded), (character) => character.charCodeAt(0));
    }

    function encodeBase64Url(value) {
        const bytes = new Uint8Array(value);
        let binary = "";
        bytes.forEach((byte) => { binary += String.fromCharCode(byte); });
        return btoa(binary).replace(/\+/g, "-").replace(/\//g, "_").replace(/=+$/g, "");
    }

    async function requestWebAuthn(action, values = {}) {
        const form = new FormData();
        form.set("action", action);
        form.set("csrf_token", roomCsrfToken);
        Object.entries(values).forEach(([key, value]) => form.set(key, value));
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 20000);
        try {
            const response = await fetch("../Koneksi/WebAuthn.php", {
                method: "POST",
                body: form,
                headers: { Accept: "application/json" },
                signal: controller.signal
            });
            const responseText = await response.text();
            let result;
            try {
                result = JSON.parse(responseText);
            } catch {
                const contentType = response.headers.get("content-type") || "content-type tidak tersedia";
                throw new Error(
                    `Server mengirim respons bukan JSON (HTTP ${response.status}, ${contentType}). Periksa endpoint Koneksi/WebAuthn.php dan log PHP.`
                );
            }
            if (!result || typeof result !== "object") {
                throw new Error("Respons endpoint WebAuthn tidak memiliki format data yang valid.");
            }
            if (!response.ok || !result.success) throw new Error(result.message || "Verifikasi biometrik perangkat gagal.");
            return result;
        } catch (error) {
            if (error.name === "AbortError") {
                throw new Error("Server tidak merespons dalam 20 detik. Periksa koneksi lalu ulangi verifikasi.");
            }
            throw error;
        } finally {
            window.clearTimeout(timeout);
        }
    }

    // --- TAHAP 2: VERIFIKASI BIOMETRIK PERANGKAT ---
    fingerprintButton.addEventListener("click", async () => {
        if (!gpsVerified) {
            verificationStatus.textContent = "Verifikasi lokasi GPS Anda terlebih dahulu.";
            return;
        }
        if (!webauthnSupported) {
            const message = !window.isSecureContext
                ? "Verifikasi biometrik memerlukan HTTPS atau localhost."
                : "Browser tidak mendukung WebAuthn. Gunakan browser Android terbaru.";
            fingerprintStatus.textContent = message;
            verificationStatus.textContent = message;
            return;
        }
        fingerprintInProgress = true;
        fingerprintVerified = false;
        fingerprintProof = null;
        updateFingerprintStep();
        fingerprintStatus.textContent = "Menunggu konfirmasi sidik jari/perangkat...";
        verificationStatus.textContent = "Meminta verifikasi biometrik perangkat...";
        let authenticationTimedOut = false;
        let authenticationController;
        let authenticationTimeout;
        try {
            authenticationController = new AbortController();
            authenticationTimeout = window.setTimeout(() => {
                authenticationTimedOut = true;
                authenticationController.abort();
            }, 65000);
            const optionsResult = await requestWebAuthn("authentication_options", {
                room_name: roomSelect.value,
                schedule_id: scheduleSelect.value
            });
            const publicKey = optionsResult.publicKey;
            publicKey.challenge = decodeBase64Url(publicKey.challenge);
            publicKey.allowCredentials = publicKey.allowCredentials.map((credential) => ({
                ...credential,
                id: decodeBase64Url(credential.id)
            }));

            fingerprintStatus.textContent = "Konfirmasi sidik jari atau kunci layar pada perangkat.";
            verificationStatus.textContent = "Konfirmasi sidik jari atau kunci layar pada perangkat.";
            const credential = await navigator.credentials.get({
                publicKey,
                signal: authenticationController.signal
            });
            if (!credential) throw new Error("Verifikasi perangkat dibatalkan.");
            window.clearTimeout(authenticationTimeout);
            fingerprintStatus.textContent = "Biometrik diterima. Memverifikasi bukti perangkat dengan server...";
            verificationStatus.textContent = "Biometrik diterima. Memverifikasi bukti perangkat dengan server...";
            const response = credential.response;
            const payload = {
                id: credential.id,
                rawId: encodeBase64Url(credential.rawId),
                type: credential.type,
                response: {
                    clientDataJSON: encodeBase64Url(response.clientDataJSON),
                    authenticatorData: encodeBase64Url(response.authenticatorData),
                    signature: encodeBase64Url(response.signature),
                    userHandle: response.userHandle ? encodeBase64Url(response.userHandle) : null
                }
            };
            const result = await requestWebAuthn("authentication_verify", {
                credential: JSON.stringify(payload)
            });
            if (typeof result.proof !== "string" || result.proof === "") {
                throw new Error("Server tidak mengembalikan bukti verifikasi perangkat. Silakan coba kembali.");
            }
            fingerprintProof = result.proof;
            fingerprintVerified = true;
            fingerprintStatus.textContent = "Verifikasi berhasil. Tombol verifikasi wajah sudah aktif.";
            verificationStatus.textContent = result.message + " Tombol verifikasi wajah sudah aktif.";
        } catch (error) {
            if (error.name === "AbortError" && authenticationTimedOut) {
                fingerprintStatus.textContent = "Permintaan biometrik tidak menerima respons dalam 65 detik. Tekan tombol untuk mencoba lagi.";
                verificationStatus.textContent = "Permintaan biometrik tidak menerima respons dalam 65 detik. Coba verifikasi lagi.";
            } else if (error.name === "NotAllowedError") {
                fingerprintStatus.textContent = "Verifikasi perangkat dibatalkan atau waktunya habis. Tekan tombol untuk mencoba lagi.";
                verificationStatus.textContent = "Verifikasi perangkat dibatalkan atau waktunya habis. Tekan tombol biometrik untuk mencoba lagi.";
            } else {
                const message = error.message || "Verifikasi biometrik gagal. Pastikan perangkat sudah didaftarkan.";
                fingerprintStatus.textContent = message;
                verificationStatus.textContent = message;
            }
        } finally {
            if (authenticationTimeout) window.clearTimeout(authenticationTimeout);
            fingerprintInProgress = false;
            updateFingerprintStep();
        }
    });

    // --- TAHAP 3: TANTANGAN KEAKTIFAN + PENCOCOKAN WAJAH ---
    faceButton.addEventListener("click", async () => {
        if (!fingerprintVerified) {
            verificationStatus.textContent = "Selesaikan verifikasi sidik jari terlebih dahulu.";
            return;
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            verificationStatus.textContent = "Kamera memerlukan browser yang mendukung HTTPS atau localhost.";
            return;
        }
        faceButton.disabled = true;
        faceInProgress = true;
        faceButton.setAttribute("aria-busy", "true");
        faceButton.textContent = "Memindai dan mencocokkan wajah...";
        faceVerified = false;
        faceProof = null;
        updateAttendanceProgress();
        stopLandmarkTracking();
        clearFaceLandmarks();
        try {
            await loadFaceModels();
            if (!faceLandmarksContext) throw new Error("Overlay sensor wajah tidak dapat diinisialisasi.");
            if (!cameraStream) {
                cameraStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: "user" }, audio: false });
                faceVideo.srcObject = cameraStream;
                await new Promise(resolve => faceVideo.onloadedmetadata = resolve);
                await faceVideo.play();
            }
            const challenge = Math.random() < 0.5 ? "blink" : "turn";
            cameraStatus.textContent = "Pemeriksaan manusia aktif";
            verificationStatus.textContent = challenge === "blink"
                ? "Tantangan keaktifan: kedipkan mata sekali, lalu buka kembali saat melihat kamera."
                : "Tantangan keaktifan: gerakkan kepala perlahan ke kiri lalu ke kanan.";
            const offsets = [];
            const openEyeRatios = [];
            let openEyeBaseline = null;
            let eyesClosed = false;
            let livenessPassed = false;
            let missedDetections = 0;
            const challengeDeadline = Date.now() + 12000;
            while (Date.now() < challengeDeadline && !livenessPassed) {
                await new Promise(resolve => setTimeout(resolve, 180));
                const detection = await faceapi.detectSingleFace(faceVideo, new faceapi.SsdMobilenetv1Options({ minConfidence: 0.6 })).withFaceLandmarks().withFaceDescriptor();
                if (!detection) {
                    missedDetections++;
                    if (missedDetections >= 3) {
                        throw new Error("Wajah tidak terdeteksi. Hadapkan wajah ke kamera dan pastikan pencahayaan cukup.");
                    }
                    continue;
                }
                missedDetections = 0;
                drawFaceLandmarks(detection.landmarks);
                const leftEye = detection.landmarks.getLeftEye();
                const rightEye = detection.landmarks.getRightEye();
                offsets.push(getNormalizedNoseOffset(detection));

                if (challenge === "turn") {
                    livenessPassed = Math.max(...offsets) - Math.min(...offsets) >= 0.035;
                } else {
                    const eyeRatio = (calculateEyeAspectRatio(leftEye) + calculateEyeAspectRatio(rightEye)) / 2;
                    if (openEyeBaseline === null) {
                        if (eyeRatio > 0.12) openEyeRatios.push(eyeRatio);
                        if (openEyeRatios.length === 4) {
                            openEyeBaseline = openEyeRatios.reduce((sum, value) => sum + value, 0) / openEyeRatios.length;
                        }
                    } else if (eyeRatio < openEyeBaseline * 0.68) {
                        eyesClosed = true;
                    } else if (eyesClosed && eyeRatio > openEyeBaseline * 0.82) {
                        livenessPassed = true;
                    }
                }
            }
            if (!livenessPassed) {
                throw new Error(challenge === "blink"
                    ? "Kedipan belum terdeteksi. Coba lagi dengan pencahayaan yang cukup dan buka mata setelah berkedip."
                    : "Gerakan kepala belum terdeteksi. Coba lagi dengan menoleh perlahan ke kiri lalu ke kanan.");
            }
            verificationStatus.textContent = "Tantangan berhasil. Hadapkan wajah lurus ke kamera dan diam sebentar untuk pencocokan.";
            cameraStatus.textContent = "Mengambil ciri wajah dari posisi depan...";
            const matchDetection = await captureFrontalFaceDetection();
            const form = new FormData();
            form.set("csrf_token", roomCsrfToken);
            form.set("descriptor", JSON.stringify(Array.from(matchDetection.descriptor)));
            const verifyResponse = await fetch("../Koneksi/Face_Verify.php", { method: "POST", body: form, headers: { Accept: "application/json" } });
            const verifyResult = await verifyResponse.json();
            if (!verifyResponse.ok || !verifyResult.success) throw new Error(verifyResult.message || "Wajah tidak cocok.");
            faceProof = verifyResult.proof;
            faceVerified = true;
            enterRoomButton.disabled = false;
            cameraStatus.textContent = "Wajah cocok dengan akun terdaftar ✓";
            verificationStatus.textContent = verifyResult.message + " Tantangan keaktifan berhasil.";
            startLandmarkTracking();
        } catch (error) {
            faceVerified = false;
            faceProof = null;
            stopLandmarkTracking();
            clearFaceLandmarks();
            cameraStatus.textContent = "Verifikasi wajah belum berhasil";
            verificationStatus.textContent = error.message || "Verifikasi wajah gagal. Silakan coba lagi.";
        } finally {
            faceInProgress = false;
            faceButton.disabled = !fingerprintVerified;
            faceButton.setAttribute("aria-busy", "false");
            faceButton.classList.toggle("is-verified", faceVerified);
            faceButton.textContent = faceVerified
                ? "3. Wajah terverifikasi"
                : "3. Verifikasi manusia & cocokkan wajah";
            updateAttendanceProgress();
        }
    });

    // --- TAHAP 4: CATAT ABSENSI ---
    enterRoomButton.addEventListener("click", async () => {
        if (attendanceSubmitting) return;
        if (!roomSelect.value || !scheduleSelect.value || !gpsVerified || !fingerprintVerified || !faceVerified) {
            verificationStatus.textContent = "Lengkapi seluruh tahapan verifikasi terlebih dahulu.";
            return;
        }
        const submittedRoomName = roomSelect.value;
        const submittedCourseName = scheduleSelect.options[scheduleSelect.selectedIndex]?.text || "";
        attendanceSubmitting = true;
        enterRoomButton.disabled = true;
        enterRoomButton.setAttribute("aria-busy", "true");
        enterRoomButton.textContent = "Menyimpan absensi...";
        updateAttendanceProgress();
        verificationStatus.textContent = "Mengirim dan mencatat data absensi...";

        const form = new FormData();
        form.set("action", "verify_access");
        form.set("room_name", submittedRoomName);
        form.set("schedule_id", scheduleSelect.value);
        form.set("fingerprint_proof", fingerprintProof || "");
        form.set("face_verified", "1");
        form.set("face_proof", faceProof || "");
        form.set("user_latitude", userCoords.latitude !== null ? userCoords.latitude : "");
        form.set("user_longitude", userCoords.longitude !== null ? userCoords.longitude : "");
        form.set("csrf_token", roomCsrfToken);

        try {
            const response = await fetch("../Koneksi/Room.php", {
                method: "POST",
                body: form,
                headers: { Accept: "application/json" }
            });
            const result = await response.json();
            verificationStatus.textContent = result.message;

            if (response.ok && result.success) {
                showAttendanceSuccess(result.message);
                // Simpan cache riwayat lokal
                try {
                    const localHistory = JSON.parse(localStorage.getItem("siabak_history_cache") || "[]");
                    localHistory.unshift({
                        roomName: submittedRoomName,
                        courseName: submittedCourseName,
                        time: new Date().toLocaleString("id-ID"),
                        distance: result.distance_meters || "0"
                    });
                    localStorage.setItem("siabak_history_cache", JSON.stringify(localHistory.slice(0, 20)));
                } catch (e) {}
            }
        } catch (error) {
            verificationStatus.textContent = "Absensi tidak dapat diproses karena gangguan server atau jaringan.";
        } finally {
            attendanceSubmitting = false;
            enterRoomButton.setAttribute("aria-busy", "false");
            enterRoomButton.textContent = "Catat absensi";
            enterRoomButton.disabled = !(roomSelect.value && scheduleSelect.value && gpsVerified && fingerprintVerified && faceVerified);
            updateAttendanceProgress();
        }
    });

    window.addEventListener("beforeunload", stopCamera);
    loadRoomsForStudent().then(loadActiveSchedules);
    setInterval(loadActiveSchedules, 60000);
    setInterval(checkAttendanceDayChange, 60000);
</script>
<?php require __DIR__ . "/Student_Footer.php"; ?>
