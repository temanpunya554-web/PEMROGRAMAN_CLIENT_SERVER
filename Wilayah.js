window.createSiabakLocationPicker = function (elements) {
	const {
		countrySelect,
		countryManualInput,
		countryLabel,
		countryStatus,
		indonesiaLocationFields,
		manualLocationFields,
		locationStatusMessage,
		manualLocationStatus,
		provinceSelect,
		regencySelect,
		districtSelect,
		villageSelect,
		manualProvinceInput,
		manualRegencyInput,
		manualDistrictInput,
		manualVillageInput,
		internationalProvinceOptions,
	} = elements;
	const countryStateCache = new Map();
	const locationSelects = [provinceSelect, regencySelect, districtSelect, villageSelect];
	const manualLocationInputs = [manualProvinceInput, manualRegencyInput, manualDistrictInput, manualVillageInput];
	const locationPlaceholders = ["Pilih provinsi", "Pilih kabupaten/kota", "Pilih kecamatan", "Pilih desa/kelurahan"];
	let indonesiaCountryName = "Indonesia";

	async function fetchLocationData(url, options = {}) {
		const controller = new AbortController();
		const timeout = window.setTimeout(() => controller.abort(), 12000);

		try {
			const response = await fetch(url, {
				...options,
				signal: controller.signal,
				headers: { Accept: "application/json", ...options.headers },
			});
			if (!response.ok) {
				throw new Error(`Permintaan data lokasi gagal (${response.status}).`);
			}
			return await response.json();
		} finally {
			window.clearTimeout(timeout);
		}
	}

	function resetLocationSelect(select, placeholder) {
		select.replaceChildren(new Option(placeholder, ""));
		select.disabled = true;
	}

	function populateLocationSelect(select, entries, placeholder) {
		const options = entries
			.filter((entry) => typeof entry.code === "string" && typeof entry.name === "string" && entry.name.trim() !== "")
			.map((entry) => {
				const option = new Option(entry.name, entry.name);
				option.dataset.code = entry.code;
				return option;
			});
		select.replaceChildren(new Option(placeholder, ""), ...options);
		select.disabled = options.length === 0;
		return options.length;
	}

	async function fetchIndonesianRegions(path) {
		const result = await fetchLocationData(`https://www.emsifa.com/api-wilayah-indonesia/api/${path}`);
		if (!Array.isArray(result)) {
			throw new Error("Format data wilayah Indonesia tidak valid.");
		}
		return result
			.filter((region) => typeof region.id === "string" && typeof region.name === "string")
			.map((region) => ({ code: region.id, name: region.name }));
	}

	function clearManualLocationInputs() {
		manualLocationInputs.forEach((input) => { input.value = ""; });
		internationalProvinceOptions.replaceChildren();
	}

	function enableManualLocationFields(message) {
		indonesiaLocationFields.hidden = true;
		manualLocationFields.hidden = false;
		locationSelects.forEach((select) => { select.disabled = true; });
		manualLocationInputs.forEach((input) => { input.disabled = false; });
		clearManualLocationInputs();
		manualLocationStatus.textContent = message;
	}

	async function loadInternationalProvinces(country) {
		manualLocationStatus.textContent = `Memuat saran provinsi/daerah untuk ${country}...`;
		if (countryStateCache.has(country)) {
			populateLocationSelect(
				internationalProvinceOptions,
				countryStateCache.get(country).map((name) => ({ code: name, name })),
				""
			);
			manualLocationStatus.textContent = "Saran provinsi/daerah tersedia. Kabupaten/kota, kecamatan, dan desa diisi manual.";
			return;
		}

		try {
			const result = await fetchLocationData("https://countriesnow.space/api/v0.1/countries/states", {
				method: "POST",
				headers: { "Content-Type": "application/json" },
				body: JSON.stringify({ country }),
			});
			if (result.error) {
				throw new Error("Data provinsi/daerah tidak tersedia.");
			}

			const countryData = Array.isArray(result.data)
				? result.data.find((item) => item.name === country)
				: result.data;
			if (selectedCountry() !== country) {
				return;
			}
			const regions = Array.isArray(countryData && countryData.states)
				? countryData.states.map((state) => state.name).filter((name) => typeof name === "string" && name.trim() !== "")
				: [];
			countryStateCache.set(country, regions);
			populateLocationSelect(
				internationalProvinceOptions,
				regions.map((name) => ({ code: name, name })),
				""
			);
			manualLocationStatus.textContent = regions.length > 0
				? "Saran provinsi/daerah tersedia. Kabupaten/kota, kecamatan, dan desa diisi manual."
				: "Saran provinsi tidak tersedia. Semua rincian wilayah dapat diisi manual.";
		} catch {
			if (selectedCountry() === country) {
				manualLocationStatus.textContent = "Saran provinsi tidak dapat dimuat. Semua rincian wilayah dapat diisi manual.";
			}
		}
	}

	function selectedCountry() {
		return countrySelect.disabled ? countryManualInput.value : countrySelect.value;
	}

	async function loadProvinces() {
		locationSelects.forEach((select, index) => resetLocationSelect(select, locationPlaceholders[index]));
		locationStatusMessage.textContent = "Memuat daftar provinsi Indonesia...";

		try {
			const provinces = await fetchIndonesianRegions("provinces.json");
			if (!countrySelect.disabled && countrySelect.value.toLocaleLowerCase("id") !== "indonesia") {
				return;
			}
			if (populateLocationSelect(provinceSelect, provinces, locationPlaceholders[0]) === 0) {
				throw new Error("Daftar provinsi Indonesia kosong.");
			}
			locationStatusMessage.textContent = "Pilih provinsi untuk memuat kabupaten/kota.";
		} catch {
			if (selectedCountry().toLocaleLowerCase("id") === "indonesia") {
				enableManualLocationFields("API wilayah Indonesia tidak dapat dimuat. Silakan isi provinsi, kabupaten/kota, kecamatan, dan desa secara manual.");
			}
		}
	}

	async function loadRegencies(provinceCode) {
		resetLocationSelect(regencySelect, locationPlaceholders[1]);
		resetLocationSelect(districtSelect, locationPlaceholders[2]);
		resetLocationSelect(villageSelect, locationPlaceholders[3]);
		locationStatusMessage.textContent = "Memuat kabupaten/kota...";
		try {
			const regencies = await fetchIndonesianRegions(`regencies/${encodeURIComponent(provinceCode)}.json`);
			if (provinceSelect.selectedOptions[0]?.dataset.code !== provinceCode) {
				return;
			}
			if (populateLocationSelect(regencySelect, regencies, locationPlaceholders[1]) === 0) {
				throw new Error("Daftar kabupaten/kota kosong.");
			}
			locationStatusMessage.textContent = "Pilih kabupaten/kota untuk memuat kecamatan.";
		} catch {
			enableManualLocationFields("Kabupaten/kota gagal dimuat. Silakan isi provinsi, kabupaten/kota, kecamatan, dan desa secara manual.");
		}
	}

	async function loadDistricts(regencyCode) {
		resetLocationSelect(districtSelect, locationPlaceholders[2]);
		resetLocationSelect(villageSelect, locationPlaceholders[3]);
		locationStatusMessage.textContent = "Memuat kecamatan...";
		try {
			const districts = await fetchIndonesianRegions(`districts/${encodeURIComponent(regencyCode)}.json`);
			if (regencySelect.selectedOptions[0]?.dataset.code !== regencyCode) {
				return;
			}
			if (populateLocationSelect(districtSelect, districts, locationPlaceholders[2]) === 0) {
				throw new Error("Daftar kecamatan kosong.");
			}
			locationStatusMessage.textContent = "Pilih kecamatan untuk memuat desa/kelurahan.";
		} catch {
			enableManualLocationFields("Kecamatan gagal dimuat. Silakan isi provinsi, kabupaten/kota, kecamatan, dan desa secara manual.");
		}
	}

	async function loadVillages(districtCode) {
		resetLocationSelect(villageSelect, locationPlaceholders[3]);
		locationStatusMessage.textContent = "Memuat desa/kelurahan...";
		try {
			const villages = await fetchIndonesianRegions(`villages/${encodeURIComponent(districtCode)}.json`);
			if (districtSelect.selectedOptions[0]?.dataset.code !== districtCode) {
				return;
			}
			if (populateLocationSelect(villageSelect, villages, locationPlaceholders[3]) === 0) {
				throw new Error("Daftar desa/kelurahan kosong.");
			}
			locationStatusMessage.textContent = "Pilih desa/kelurahan.";
		} catch {
			enableManualLocationFields("Desa/kelurahan gagal dimuat. Silakan isi provinsi, kabupaten/kota, kecamatan, dan desa secara manual.");
		}
	}

	function configureLocationFields(country) {
		clearManualLocationInputs();
		if (!country.trim()) {
			indonesiaLocationFields.hidden = false;
			manualLocationFields.hidden = true;
			manualLocationInputs.forEach((input) => { input.disabled = true; });
			locationSelects.forEach((select, index) => resetLocationSelect(select, locationPlaceholders[index]));
			return;
		}

		if (country.trim().toLocaleLowerCase("id") === "indonesia") {
			indonesiaLocationFields.hidden = false;
			manualLocationFields.hidden = true;
			manualLocationInputs.forEach((input) => { input.disabled = true; });
			loadProvinces();
			return;
		}

		enableManualLocationFields("Untuk negara selain Indonesia, provinsi/daerah dapat menggunakan saran API; rincian lainnya diisi manual.");
		loadInternationalProvinces(country.trim());
	}

	function reset() {
		if (!countrySelect.disabled) {
			const indonesia = Array.from(countrySelect.options).find(
				(option) => option.value.toLocaleLowerCase("id") === "indonesia"
			);
			countrySelect.value = indonesia ? indonesia.value : "";
			indonesiaCountryName = countrySelect.value || "Indonesia";
			configureLocationFields(countrySelect.value);
			return;
		}

		countryManualInput.value = indonesiaCountryName;
		configureLocationFields(countryManualInput.value);
	}

	provinceSelect.addEventListener("change", () => {
		const provinceCode = provinceSelect.selectedOptions[0]?.dataset.code;
		if (provinceCode) {
			loadRegencies(provinceCode);
		} else {
			resetLocationSelect(regencySelect, locationPlaceholders[1]);
			resetLocationSelect(districtSelect, locationPlaceholders[2]);
			resetLocationSelect(villageSelect, locationPlaceholders[3]);
		}
	});
	regencySelect.addEventListener("change", () => {
		const regencyCode = regencySelect.selectedOptions[0]?.dataset.code;
		if (regencyCode) {
			loadDistricts(regencyCode);
		} else {
			resetLocationSelect(districtSelect, locationPlaceholders[2]);
			resetLocationSelect(villageSelect, locationPlaceholders[3]);
		}
	});
	districtSelect.addEventListener("change", () => {
		const districtCode = districtSelect.selectedOptions[0]?.dataset.code;
		if (districtCode) {
			loadVillages(districtCode);
		} else {
			resetLocationSelect(villageSelect, locationPlaceholders[3]);
		}
	});
	countrySelect.addEventListener("change", () => configureLocationFields(countrySelect.value));
	countryManualInput.addEventListener("change", () => configureLocationFields(countryManualInput.value));

	async function loadCountries() {
		try {
			const result = await fetchLocationData("https://countriesnow.space/api/v0.1/countries/iso");
			if (result.error || !Array.isArray(result.data)) {
				throw new Error("Format daftar negara tidak valid.");
			}

			const countries = result.data
				.filter((country) => typeof country.name === "string" && country.name.trim() !== "")
				.sort((first, second) => first.name.localeCompare(second.name, "id"));
			if (countries.length === 0) {
				throw new Error("Daftar negara kosong.");
			}
			const indonesia = countries.find((country) => country.name.toLocaleLowerCase("id") === "indonesia");
			if (!indonesia) {
				throw new Error("Indonesia tidak tersedia pada daftar negara.");
			}

			indonesiaCountryName = indonesia.name;
			countrySelect.replaceChildren(new Option("Pilih negara", ""));
			countries.forEach((country) => countrySelect.add(new Option(country.name, country.name)));
			countrySelect.value = indonesia.name;
			countrySelect.disabled = false;
			countrySelect.hidden = false;
			countryLabel.htmlFor = countrySelect.id;
			countryStatus.textContent = `${countries.length} negara tersedia.`;
			configureLocationFields(countrySelect.value);
		} catch {
			countrySelect.disabled = true;
			countrySelect.hidden = true;
			countrySelect.removeAttribute("name");
			countryManualInput.name = "country";
			countryManualInput.disabled = false;
			countryManualInput.hidden = false;
			countryLabel.htmlFor = countryManualInput.id;
			countryStatus.textContent = "Daftar negara tidak dapat dimuat. Indonesia dipilih sebagai nilai awal; kamu dapat mengubahnya.";
			configureLocationFields(countryManualInput.value);
		}
	}

	loadCountries();
	return { countrySelect, countryManualInput, configureLocationFields, reset };
};
