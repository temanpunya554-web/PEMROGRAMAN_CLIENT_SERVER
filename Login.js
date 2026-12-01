const loginButton = document.getElementById("login-button");
const loginModal = document.getElementById("login-modal");
const serviceModal = document.getElementById("service-modal");
const closeServiceButton = document.getElementById("close-service");
const closeLoginButton = document.getElementById("close-login");
const loginForm = document.getElementById("login-form");
const loginRoleSelect = document.getElementById("login-role");
const loginTitle = document.getElementById("login-title");
const passwordInput = document.getElementById("password");
const passwordToggle = document.getElementById("password-toggle");
const loginMessage = document.getElementById("login-message");
const registerButton = document.getElementById("register-button");
const dashboardButton = document.getElementById("dashboard-button");
const logoutButton = document.getElementById("logout-button");
const accountMessage = document.getElementById("account-message");
const communityJoinButton = document.getElementById("community-join-button");
const registerModal = document.getElementById("register-modal");
const closeRegisterButton = document.getElementById("close-register");
const openRegisterButton = document.getElementById("open-register");
const openLoginButton = document.getElementById("open-login");
const registerForm = document.getElementById("register-form");
const registerMessage = document.getElementById("register-message");
const registerTitle = document.getElementById("register-title");
const registerDetailsFields = document.getElementById("register-details-fields");
const registerVerificationFields = document.getElementById("register-verification-fields");
const registerVerificationCode = document.getElementById("register-verification-code");
const registerVerificationEmail = document.getElementById("register-verification-email");
const registerResendCodeButton = document.getElementById("register-resend-code");
const registerBackToDetailsButton = document.getElementById("register-back-to-details");
const registerSubmitButton = document.getElementById("register-submit");
const locationButton = document.getElementById("get-location");
const clearLocationButton = document.getElementById("clear-location");
const locationStatus = document.getElementById("location-status");
const latitudeInput = document.getElementById("register-latitude");
const longitudeInput = document.getElementById("register-longitude");
const locationPicker = window.createSiabakLocationPicker({
	countrySelect: document.getElementById("register-country"),
	countryManualInput: document.getElementById("register-country-manual"),
	countryLabel: document.querySelector('label[for="register-country"]'),
	countryStatus: document.getElementById("country-status"),
	indonesiaLocationFields: document.getElementById("indonesia-location-fields"),
	manualLocationFields: document.getElementById("manual-location-fields"),
	locationStatusMessage: document.getElementById("location-status-message"),
	manualLocationStatus: document.getElementById("manual-location-status"),
	provinceSelect: document.getElementById("register-province"),
	regencySelect: document.getElementById("register-regency"),
	districtSelect: document.getElementById("register-district"),
	villageSelect: document.getElementById("register-village"),
	manualProvinceInput: document.getElementById("register-province-manual"),
	manualRegencyInput: document.getElementById("register-regency-manual"),
	manualDistrictInput: document.getElementById("register-district-manual"),
	manualVillageInput: document.getElementById("register-village-manual"),
	internationalProvinceOptions: document.getElementById("international-province-options"),
});

async function sendRegistrationRequest(formData) {
	const controller = new AbortController();
	const timeout = window.setTimeout(() => controller.abort(), 60000);

	try {
		const response = await fetch("Koneksi/Register.php", {
			method: "POST",
			body: formData,
			headers: { Accept: "application/json" },
			signal: controller.signal,
		});
		return { response, result: await response.json() };
	} finally {
		window.clearTimeout(timeout);
	}
}

function openLoginModal(event) {
	if (event) {
		event.preventDefault();
	}
	registerModal.hidden = true;
	loginModal.hidden = false;
	document.body.style.overflow = "hidden";
	document.getElementById("username").focus();
}

function openRegisterModal() {
	loginModal.hidden = true;
	registerModal.hidden = false;
	document.body.style.overflow = "hidden";
	registerMessage.textContent = "";
	document.getElementById("register-name").focus();
}

function closeLoginModal() {
	loginModal.hidden = true;
	if (registerModal.hidden) {
		document.body.style.overflow = "";
	}
}

function closeRegisterModal() {
	registerModal.hidden = true;
	if (loginModal.hidden) {
		document.body.style.overflow = "";
	}
}

function openServiceModal(event) {
	if (event) {
		event.preventDefault();
	}
	registerModal.hidden = true;
	loginModal.hidden = true;
	serviceModal.hidden = false;
	document.body.style.overflow = "hidden";
}

function closeServiceModal() {
	serviceModal.hidden = true;
	document.body.style.overflow = "";
}

loginButton.addEventListener("click", openServiceModal);
communityJoinButton?.addEventListener("click", openServiceModal);
closeLoginButton.addEventListener("click", closeLoginModal);
closeServiceButton.addEventListener("click", closeServiceModal);
serviceModal.addEventListener("click", (event) => {
	if (event.target === serviceModal) {
		closeServiceModal();
	}
});
document.querySelectorAll(".service-card").forEach((card) => {
	card.addEventListener("click", () => {
		const role = card.dataset.role;
		const roleLabel = {
			dosen: "Dosen",
			mahasiswa: "Mahasiswa",
			admin: "Operator",
		};
		loginRoleSelect.value = role;
		loginTitle.textContent = `Masuk Sebagai ${roleLabel[role] || "Pengguna"}`;
		const authSwitch = loginForm.querySelector(".auth-switch");
		authSwitch.hidden = role !== "mahasiswa";
		closeServiceModal();
		loginModal.hidden = false;
		document.body.style.overflow = "hidden";
		loginMessage.textContent = "";
		document.getElementById("username").focus();
	});
});
registerButton.addEventListener("click", openRegisterModal);
logoutButton.addEventListener("click", async () => {
	logoutButton.disabled = true;
	accountMessage.hidden = true;

	try {
		const response = await fetch("Koneksi/Logout.php", {
			method: "POST",
			headers: { Accept: "application/json" },
		});
		const result = await response.json();
		if (!response.ok || !result.success) {
			throw new Error(result.message || "Logout gagal.");
		}
		window.location.href = "SIABAK.html?login=1";
	} catch {
		accountMessage.textContent = "Logout gagal. Periksa koneksi server lalu coba lagi.";
		accountMessage.hidden = false;
		logoutButton.disabled = false;
	}
});
openRegisterButton.addEventListener("click", openRegisterModal);
openLoginButton.addEventListener("click", () => {
	closeRegisterModal();
	loginModal.hidden = false;
	document.body.style.overflow = "hidden";
	document.getElementById("username").focus();
});
closeRegisterButton.addEventListener("click", closeRegisterModal);

loginModal.addEventListener("click", (event) => {
	if (event.target === loginModal) {
		closeLoginModal();
	}
});

registerModal.addEventListener("click", (event) => {
	if (event.target === registerModal) {
		closeRegisterModal();
	}
});

document.addEventListener("keydown", (event) => {
	if (event.key === "Escape") {
		if (!registerModal.hidden) {
			closeRegisterModal();
		} else if (!loginModal.hidden) {
			closeLoginModal();
		} else if (!serviceModal.hidden) {
			closeServiceModal();
		}
	}
});

passwordToggle.addEventListener("click", () => {
	const isPasswordHidden = passwordInput.type === "password";
	passwordInput.type = isPasswordHidden ? "text" : "password";
	passwordToggle.setAttribute(
		"aria-label",
		isPasswordHidden ? "Sembunyikan kata sandi" : "Tampilkan kata sandi"
	);
	passwordToggle.setAttribute(
		"title",
		isPasswordHidden ? "Sembunyikan kata sandi" : "Tampilkan kata sandi"
	);
});

locationButton.addEventListener("click", () => {
	if (!navigator.geolocation) {
		locationStatus.textContent = "Browser ini tidak mendukung fitur lokasi.";
		return;
	}

	locationButton.disabled = true;
	locationStatus.textContent = "Meminta izin lokasi...";
	navigator.geolocation.getCurrentPosition(
		(position) => {
			latitudeInput.value = String(position.coords.latitude);
			longitudeInput.value = String(position.coords.longitude);
			locationStatus.textContent = "Lokasi berhasil diambil dan akan disimpan saat akun dibuat.";
			clearLocationButton.hidden = false;
			locationButton.disabled = false;
		},
		(error) => {
			const messages = {
				1: "Izin lokasi ditolak. Kamu tetap dapat mendaftar tanpa lokasi.",
				2: "Lokasi tidak tersedia. Kamu tetap dapat mendaftar tanpa lokasi.",
				3: "Waktu permintaan lokasi habis. Silakan coba lagi atau lanjut tanpa lokasi.",
			};
			locationStatus.textContent = messages[error.code] || "Lokasi gagal diambil. Kamu tetap dapat mendaftar tanpa lokasi.";
			locationButton.disabled = false;
		},
		{ enableHighAccuracy: false, maximumAge: 60000, timeout: 10000 }
	);
});

clearLocationButton.addEventListener("click", () => {
	latitudeInput.value = "";
	longitudeInput.value = "";
	clearLocationButton.hidden = true;
	locationStatus.textContent = "Lokasi dihapus. Pendaftaran akan dilanjutkan tanpa lokasi.";
});

registerForm.addEventListener("submit", async (event) => {
	event.preventDefault();
	const password = registerForm.elements.password.value;
	const passwordConfirm = registerForm.elements.password_confirm.value;

	if (password !== passwordConfirm) {
		registerMessage.textContent = "Kata sandi dan konfirmasi kata sandi tidak sama.";
		registerForm.elements.password_confirm.focus();
		return;
	}

	const action = registerVerificationFields.hidden ? "send_code" : "complete_registration";
	registerForm.elements.action.value = action;
	registerSubmitButton.disabled = true;
	registerMessage.textContent = action === "send_code"
		? "Mengirim kode verifikasi..."
		: "Memverifikasi kode dan membuat akun...";

	try {
		const formData = new FormData(registerForm);
		const { response, result } = await sendRegistrationRequest(formData);

		if (!response.ok || !result.success) {
			registerMessage.textContent = result.message || "Pendaftaran gagal. Silakan coba lagi.";
			return;
		}

		if (result.verification_required) {
			registerDetailsFields.hidden = true;
			registerVerificationFields.hidden = false;
			registerVerificationCode.required = true;
			registerVerificationEmail.textContent = registerForm.elements.email.value;
			registerTitle.textContent = "Verifikasi Email";
			registerSubmitButton.textContent = "Verifikasi dan buat akun";
			registerMessage.textContent = result.message;
			registerVerificationCode.focus();
			return;
		}

		const registeredUsername = registerForm.elements.username.value;
		registerForm.reset();
		registerDetailsFields.hidden = false;
		registerVerificationFields.hidden = true;
		registerVerificationCode.required = false;
		registerTitle.textContent = "Daftar Akun";
		registerSubmitButton.textContent = "Kirim kode verifikasi";
		locationPicker.reset();
		latitudeInput.value = "";
		longitudeInput.value = "";
		clearLocationButton.hidden = true;
		locationStatus.textContent = "Belum ada lokasi yang dipilih.";
		closeRegisterModal();
		loginModal.hidden = false;
		document.body.style.overflow = "hidden";
		document.getElementById("username").value = registeredUsername;
		document.getElementById("password").focus();
		loginMessage.textContent = "Akun berhasil dibuat. Silakan login.";
	} catch (error) {
		registerMessage.textContent = error && error.name === "AbortError"
			? "Permintaan terlalu lama. Periksa koneksi SMTP dan Railway Variables, lalu coba lagi."
			: "Tidak dapat memproses pendaftaran. Pastikan aplikasi dan database dapat diakses.";
	} finally {
		registerSubmitButton.disabled = false;
	}
});

registerBackToDetailsButton.addEventListener("click", () => {
	registerDetailsFields.hidden = false;
	registerVerificationFields.hidden = true;
	registerVerificationCode.required = false;
	registerVerificationCode.value = "";
	registerTitle.textContent = "Daftar Akun";
	registerSubmitButton.textContent = "Kirim kode verifikasi";
	registerMessage.textContent = "Periksa kembali data pendaftaran, lalu kirim ulang kode verifikasi.";
	registerForm.elements.email.focus();
});

registerResendCodeButton.addEventListener("click", async () => {
	registerResendCodeButton.disabled = true;
	registerSubmitButton.disabled = true;
	registerMessage.textContent = "Mengirim ulang kode verifikasi...";

	try {
		const formData = new FormData(registerForm);
		formData.set("action", "send_code");
		formData.delete("verification_code");
		const { response, result } = await sendRegistrationRequest(formData);
		registerMessage.textContent = result.message || "Kode verifikasi gagal dikirim.";
		if (response.ok && result.success) {
			registerVerificationCode.value = "";
			registerVerificationCode.focus();
		}
	} catch (error) {
		registerMessage.textContent = error && error.name === "AbortError"
			? "Permintaan terlalu lama. Periksa koneksi SMTP dan Railway Variables, lalu coba lagi."
			: "Tidak dapat mengirim kode. Periksa koneksi aplikasi dan database.";
	} finally {
		registerResendCodeButton.disabled = false;
		registerSubmitButton.disabled = false;
	}
});

loginForm.addEventListener("submit", async (event) => {
	event.preventDefault();
	const submitButton = loginForm.querySelector('[type="submit"]');
	submitButton.disabled = true;
	loginMessage.textContent = "Memeriksa data login...";

	try {
		const response = await fetch("Koneksi/Login.php", {
			method: "POST",
			body: new FormData(loginForm),
			headers: { Accept: "application/json" },
		});
		const result = await response.json();

		if (!response.ok || !result.success) {
			loginMessage.textContent = result.message || "Nama pengguna atau kata sandi salah.";
			return;
		}

		loginMessage.textContent = "Login berhasil. Mengalihkan ke beranda...";
		window.location.href = result.role === "admin"
			? "Dasbor/Admin.php"
			: (result.role === "dosen" ? "Dasbor/Dosen.php" : "Dasbor/Beranda.php");
	} catch {
		loginMessage.textContent = "Tidak dapat memproses login. Periksa koneksi server.";
	} finally {
		submitButton.disabled = false;
	}
});

async function updateAccountButtons() {
	try {
		const response = await fetch("Koneksi/Session.php", {
			headers: { Accept: "application/json" },
		});
		const result = await response.json();
		if (!response.ok || !result.success) {
			throw new Error("Status sesi tidak tersedia.");
		}

		registerButton.hidden = result.authenticated;
		loginButton.hidden = result.authenticated;
		dashboardButton.hidden = !result.authenticated;
		if (result.authenticated) {
			dashboardButton.href = result.role === "admin"
				? "Dasbor/Admin.php"
				: (result.role === "dosen" ? "Dasbor/Dosen.php" : "Dasbor/Beranda.php");
		}
		if (communityJoinButton) {
			communityJoinButton.textContent = result.authenticated ? "Buka dashboard" : "Mulai absensi";
		}
		logoutButton.hidden = !result.authenticated;
		accountMessage.hidden = true;
	} catch {
		accountMessage.textContent = "Status sesi tidak dapat diperiksa. Pastikan server aktif.";
		accountMessage.hidden = false;
	}
}

updateAccountButtons();
if (new URLSearchParams(window.location.search).get("login") === "1") {
	openLoginModal();
}