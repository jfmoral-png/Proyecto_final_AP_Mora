const tripList = document.querySelector("#trip-list");
const tripMessage = document.querySelector("#trip-message");
const tripSearchForm = document.querySelector("#trip-search-form");
const tripNoveltyForm = document.querySelector("#trip-novelty-form");
const tripStateForm = document.querySelector("#trip-state-form");
const tripHistory = document.querySelector("#trip-history");

let tripSchedules = [];
let tripDrivers = [];
let tripVehicles = [];
let tripRoutes = [];
let tripEvents = [];

function tripDriverName(driverId) {
    const driver = tripDrivers.find(function (item) {
        return String(item.id) === String(driverId);
    });
    return driver ? [driver.nombres || driver.nombre, driver.apellidos || driver.apellido].filter(Boolean).join(" ") : "ID " + driverId;
}

function tripVehicleName(vehicleId) {
    const vehicle = tripVehicles.find(function (item) {
        return String(item.id) === String(vehicleId);
    });
    return vehicle ? vehicle.placa : "ID " + vehicleId;
}

function tripRouteName(routeId) {
    const route = tripRoutes.find(function (item) {
        return String(item.id) === String(routeId);
    });
    return route ? (route.ciudad_origen || "") + " → " + (route.ciudad_destino || "") : "ID " + routeId;
}

function latestTripEvents() {
    const latestBySchedule = new Map();
    tripEvents.forEach(function (trip) {
        const key = String(trip.programacion_viaje_id);
        const current = latestBySchedule.get(key);
        const tripTime = (trip.fecha || "") + " " + (trip.hora || "");
        const currentTime = current ? (current.fecha || "") + " " + (current.hora || "") : "";
        if (!current || tripTime >= currentTime) {
            latestBySchedule.set(key, trip);
        }
    });
    return latestBySchedule;
}

function addTripCell(row, value) {
    const cell = document.createElement("td");
    cell.textContent = value === null || value === undefined ? "" : String(value);
    row.appendChild(cell);
}

function tripStatus(schedule, latest) {
    return latest ? latest.estado : (schedule.estado || "programado");
}

function renderTrips() {
    const selectedStatus = document.querySelector("#trip-status-filter").value;
    const latestBySchedule = latestTripEvents();
    const schedules = tripSchedules.filter(function (schedule) {
        const latest = latestBySchedule.get(String(schedule.id));
        return !selectedStatus || tripStatus(schedule, latest) === selectedStatus;
    });

    tripList.replaceChildren();
    if (!schedules.length) {
        const row = document.createElement("tr");
        const cell = document.createElement("td");
        cell.colSpan = 6;
        cell.textContent = "No hay viajes para mostrar.";
        row.appendChild(cell);
        tripList.appendChild(row);
        return;
    }

    schedules.forEach(function (schedule) {
        const latest = latestBySchedule.get(String(schedule.id));
        const state = tripStatus(schedule, latest);
        const row = document.createElement("tr");
        addTripCell(row, tripRouteName(schedule.ruta_id));
        addTripCell(row, tripDriverName(schedule.conductor_id));
        addTripCell(row, tripVehicleName(schedule.vehiculo_id));
        addTripCell(row, (schedule.fecha_salida || "") + " " + (schedule.hora_salida || ""));
        addTripCell(row, state);

        const actions = document.createElement("td");
        const historyButton = document.createElement("button");
        historyButton.type = "button";
        historyButton.dataset.action = "history";
        historyButton.dataset.id = schedule.id;
        historyButton.textContent = "Historial";
        actions.appendChild(historyButton);

        if (state === "programado") {
            const startButton = document.createElement("button");
            startButton.type = "button";
            startButton.dataset.action = "start";
            startButton.dataset.id = schedule.id;
            startButton.textContent = "Iniciar";
            actions.appendChild(startButton);
        } else if (state === "en_transito" || state === "retrasado") {
            const finishButton = document.createElement("button");
            finishButton.type = "button";
            finishButton.dataset.action = "finish";
            finishButton.dataset.id = schedule.id;
            finishButton.textContent = "Finalizar";
            actions.appendChild(finishButton);
        }
        row.appendChild(actions);
        tripList.appendChild(row);
    });
}

async function loadTrips() {
    const [schedules, events, drivers, vehicles, routes] = await Promise.all([
        LogiTransAPI.request("rutas", "/programaciones"),
        LogiTransAPI.request("viajes", "/viajes"),
        LogiTransAPI.request("conductores", "/conductores"),
        LogiTransAPI.request("vehiculos", "/vehiculos"),
        LogiTransAPI.request("rutas", "/rutas"),
    ]);

    tripSchedules = schedules;
    tripEvents = events;
    tripDrivers = drivers;
    tripVehicles = vehicles;
    tripRoutes = routes;
    renderTrips();
}

async function loadTripHistory(programmingId) {
    const rows = await LogiTransAPI.request("viajes", "/viajes/" + encodeURIComponent(programmingId) + "/historial");
    tripHistory.replaceChildren();
    if (!rows.length) {
        const item = document.createElement("li");
        item.textContent = "Aún no hay estados registrados para este viaje.";
        tripHistory.appendChild(item);
    } else {
        rows.forEach(function (trip) {
            const item = document.createElement("li");
            item.textContent = [trip.fecha, trip.hora, trip.estado, trip.novedad].filter(Boolean).join(" — ");
            tripHistory.appendChild(item);
        });
    }
    document.querySelector("#novelty-trip-id").value = programmingId;
    document.querySelector("#trip-state-id").value = programmingId;
    document.querySelector("#trip-details").scrollIntoView({ behavior: "smooth", block: "start" });
}

document.addEventListener("DOMContentLoaded", async function () {
    try {
        if (await LogiTransAPI.requireSession()) {
            await loadTrips();
        }
    } catch (error) {
        LogiTransAPI.showMessage(tripMessage, error.message, "error");
    }
});

tripSearchForm.addEventListener("submit", function (event) {
    event.preventDefault();
    renderTrips();
});

document.querySelector("#trip-status-filter").addEventListener("change", renderTrips);

tripList.addEventListener("click", async function (event) {
    const button = event.target.closest("button[data-action]");
    if (!button) {
        return;
    }
    const id = button.dataset.id;
    try {
        if (button.dataset.action === "history") {
            await loadTripHistory(id);
            return;
        }
        if (button.dataset.action === "start") {
            await LogiTransAPI.request("viajes", "/viajes/" + encodeURIComponent(id) + "/iniciar", { method: "POST" });
            await loadTrips();
            await loadTripHistory(id);
            LogiTransAPI.showMessage(tripMessage, "Viaje iniciado.", "success");
            return;
        }
        if (button.dataset.action === "finish") {
            await LogiTransAPI.request("viajes", "/viajes/" + encodeURIComponent(id) + "/finalizar", { method: "POST" });
            await loadTrips();
            await loadTripHistory(id);
            LogiTransAPI.showMessage(tripMessage, "Viaje finalizado.", "success");
        }
    } catch (error) {
        LogiTransAPI.showMessage(tripMessage, error.message, "error");
    }
});

tripNoveltyForm.addEventListener("submit", async function (event) {
    event.preventDefault();
    const id = document.querySelector("#novelty-trip-id").value;
    const novelty = document.querySelector("#trip-novelty").value.trim();
    if (!id) {
        LogiTransAPI.showMessage(tripMessage, "Selecciona un viaje antes de registrar una novedad.", "error");
        return;
    }

    try {
        await LogiTransAPI.request("viajes", "/viajes/" + encodeURIComponent(id) + "/novedades", {
            method: "POST",
            body: { novedad: novelty },
        });
        tripNoveltyForm.reset();
        await loadTrips();
        await loadTripHistory(id);
        LogiTransAPI.showMessage(tripMessage, "Novedad registrada.", "success");
    } catch (error) {
        LogiTransAPI.showMessage(tripMessage, error.message, "error");
    }
});

tripStateForm.addEventListener("submit", async function (event) {
    event.preventDefault();
    const id = document.querySelector("#trip-state-id").value;
    const state = document.querySelector("#trip-state").value;
    if (!id) {
        LogiTransAPI.showMessage(tripMessage, "Selecciona un viaje antes de actualizar su estado.", "error");
        return;
    }

    try {
        await LogiTransAPI.request("viajes", "/viajes/" + encodeURIComponent(id) + "/estado", {
            method: "PATCH",
            body: { estado: state },
        });
        await loadTrips();
        await loadTripHistory(id);
        LogiTransAPI.showMessage(tripMessage, "Estado actualizado.", "success");
    } catch (error) {
        LogiTransAPI.showMessage(tripMessage, error.message, "error");
    }
});
