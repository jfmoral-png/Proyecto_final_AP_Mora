const scheduleForm = document.querySelector("#schedule-form");
const scheduleList = document.querySelector("#schedule-list");
const scheduleMessage = document.querySelector("#schedule-message");
const scheduleSearchForm = document.querySelector("#schedule-search-form");

let scheduleDrivers = [];
let scheduleVehicles = [];
let scheduleRoutes = [];

function driverName(driver) {
    return [driver.nombres || driver.nombre, driver.apellidos || driver.apellido].filter(Boolean).join(" ");
}

function routeName(route) {
    return (route.ciudad_origen || "") + " → " + (route.ciudad_destino || "");
}

function fillSelect(select, items, placeholder, labelForItem) {
    const currentValue = select.value;
    select.replaceChildren();
    const emptyOption = document.createElement("option");
    emptyOption.value = "";
    emptyOption.textContent = placeholder;
    select.appendChild(emptyOption);
    items.forEach(function (item) {
        const option = document.createElement("option");
        option.value = item.id;
        option.textContent = labelForItem(item);
        select.appendChild(option);
    });
    if (currentValue && items.some(function (item) { return String(item.id) === currentValue; })) {
        select.value = currentValue;
    }
}

async function loadScheduleOptions() {
    const [drivers, vehicles, routes] = await Promise.all([
        LogiTransAPI.request("conductores", "/conductores"),
        LogiTransAPI.request("vehiculos", "/vehiculos"),
        LogiTransAPI.request("rutas", "/rutas"),
    ]);

    scheduleDrivers = drivers;
    scheduleVehicles = vehicles;
    scheduleRoutes = routes;

    const availableDrivers = drivers.filter(function (driver) {
        return driver.estado === "disponible";
    });
    const availableVehicles = vehicles.filter(function (vehicle) {
        return vehicle.estado === "disponible";
    });

    fillSelect(document.querySelector("#schedule-driver"), availableDrivers, "Selecciona un conductor disponible", driverName);
    fillSelect(document.querySelector("#schedule-vehicle"), availableVehicles, "Selecciona un vehículo disponible", function (vehicle) {
        return vehicle.placa + " — " + vehicle.tipo_vehiculo;
    });
    fillSelect(document.querySelector("#schedule-route"), routes, "Selecciona una ruta", routeName);
    fillSelect(document.querySelector("#schedule-driver-filter"), drivers, "Todos los conductores", driverName);
    fillSelect(document.querySelector("#schedule-vehicle-filter"), vehicles, "Todos los vehículos", function (vehicle) {
        return vehicle.placa;
    });
}

function lookupLabel(items, id, labelForItem) {
    const item = items.find(function (candidate) {
        return String(candidate.id) === String(id);
    });
    return item ? labelForItem(item) : "ID " + id;
}

function addScheduleCell(row, value) {
    const cell = document.createElement("td");
    cell.textContent = value === null || value === undefined ? "" : String(value);
    row.appendChild(cell);
}

function renderSchedules(schedules) {
    scheduleList.replaceChildren();
    if (!schedules.length) {
        const row = document.createElement("tr");
        const cell = document.createElement("td");
        cell.colSpan = 7;
        cell.textContent = "No hay programaciones para mostrar.";
        row.appendChild(cell);
        scheduleList.appendChild(row);
        return;
    }

    schedules.forEach(function (schedule) {
        const row = document.createElement("tr");
        addScheduleCell(row, lookupLabel(scheduleDrivers, schedule.conductor_id, driverName));
        addScheduleCell(row, lookupLabel(scheduleVehicles, schedule.vehiculo_id, function (vehicle) { return vehicle.placa; }));
        addScheduleCell(row, lookupLabel(scheduleRoutes, schedule.ruta_id, routeName));
        addScheduleCell(row, (schedule.fecha_salida || "") + " " + (schedule.hora_salida || ""));
        addScheduleCell(row, schedule.fecha_estimada_llegada);
        addScheduleCell(row, schedule.estado || "programado");

        const actions = document.createElement("td");
        [["edit", "Editar"], ["delete", "Eliminar"]].forEach(function (actionData) {
            const button = document.createElement("button");
            button.type = "button";
            button.dataset.action = actionData[0];
            button.dataset.id = schedule.id;
            button.textContent = actionData[1];
            actions.appendChild(button);
        });
        row.appendChild(actions);
        scheduleList.appendChild(row);
    });
}

async function loadSchedules() {
    const params = new URLSearchParams(new FormData(scheduleSearchForm));
    const query = params.toString();
    const schedules = await LogiTransAPI.request("rutas", "/programaciones" + (query ? "?" + query : ""));
    renderSchedules(schedules);
}

async function validateScheduleAvailability(driverId, vehicleId) {
    const [drivers, vehicles] = await Promise.all([
        LogiTransAPI.request("conductores", "/conductores"),
        LogiTransAPI.request("vehiculos", "/vehiculos"),
    ]);
    scheduleDrivers = drivers;
    scheduleVehicles = vehicles;

    const driver = drivers.find(function (item) {
        return String(item.id) === String(driverId);
    });
    if (!driver) {
        throw new Error("No se encontró el conductor seleccionado. Actualiza la página y elige otro.");
    }
    if (driver.estado !== "disponible") {
        const status = driver.estado === "en_ruta" ? "está ocupado en otro viaje" : "no está disponible";
        throw new Error("No se puede programar: el conductor " + driverName(driver) + " " + status + ". Elige un conductor disponible.");
    }

    const vehicle = vehicles.find(function (item) {
        return String(item.id) === String(vehicleId);
    });
    if (!vehicle) {
        throw new Error("No se encontró el vehículo seleccionado. Actualiza la página y elige otro.");
    }
    if (vehicle.estado === "mantenimiento") {
        throw new Error("No se puede programar: el vehículo " + vehicle.placa + " está en mantenimiento. Elige otro vehículo.");
    }
    if (vehicle.estado !== "disponible") {
        const status = vehicle.estado === "en_ruta" ? "está ocupado en otro viaje" : "no está disponible";
        throw new Error("No se puede programar: el vehículo " + vehicle.placa + " " + status + ". Elige un vehículo disponible.");
    }
}

function setScheduleForm(schedule) {
    let drivers = scheduleDrivers.filter(function (driver) {
        return driver.estado === "disponible";
    });
    let vehicles = scheduleVehicles.filter(function (vehicle) {
        return vehicle.estado === "disponible";
    });
    if (schedule) {
        const selectedDriver = scheduleDrivers.find(function (driver) {
            return String(driver.id) === String(schedule.conductor_id);
        });
        const selectedVehicle = scheduleVehicles.find(function (vehicle) {
            return String(vehicle.id) === String(schedule.vehiculo_id);
        });
        if (selectedDriver && !drivers.includes(selectedDriver)) {
            drivers = [selectedDriver].concat(drivers);
        }
        if (selectedVehicle && !vehicles.includes(selectedVehicle)) {
            vehicles = [selectedVehicle].concat(vehicles);
        }
    }

    fillSelect(document.querySelector("#schedule-driver"), drivers, "Selecciona un conductor disponible", driverName);
    fillSelect(document.querySelector("#schedule-vehicle"), vehicles, "Selecciona un vehículo disponible", function (vehicle) {
        return vehicle.placa + " — " + vehicle.tipo_vehiculo;
    });
    scheduleForm.elements.namedItem("id").value = schedule ? schedule.id : "";
    ["conductor_id", "vehiculo_id", "ruta_id", "fecha_salida", "hora_salida", "fecha_estimada_llegada", "observaciones"].forEach(function (name) {
        scheduleForm.elements.namedItem(name).value = schedule ? (schedule[name] ?? "") : "";
    });
    document.querySelector("#schedule-submit").textContent = schedule ? "Actualizar programación" : "Guardar programación";
    if (schedule) {
        scheduleForm.scrollIntoView({ behavior: "smooth", block: "start" });
    }
}

document.addEventListener("DOMContentLoaded", async function () {
    try {
        if (!(await LogiTransAPI.requireSession())) {
            return;
        }
        await loadScheduleOptions();
        await loadSchedules();
    } catch (error) {
        LogiTransAPI.showMessage(scheduleMessage, error.message, "error");
    }
});

scheduleSearchForm.addEventListener("submit", async function (event) {
    event.preventDefault();
    try {
        await loadSchedules();
        LogiTransAPI.showMessage(scheduleMessage, "Búsqueda actualizada.", "success");
    } catch (error) {
        LogiTransAPI.showMessage(scheduleMessage, error.message, "error");
    }
});

scheduleForm.addEventListener("submit", async function (event) {
    event.preventDefault();
    const values = Object.fromEntries(new FormData(scheduleForm).entries());
    const id = values.id;
    delete values.id;

    try {
        await validateScheduleAvailability(values.conductor_id, values.vehiculo_id);
        await LogiTransAPI.request("rutas", id ? "/programaciones/" + encodeURIComponent(id) : "/programaciones", {
            method: id ? "PUT" : "POST",
            body: values,
        });
        setScheduleForm(null);
        await loadScheduleOptions();
        await loadSchedules();
        LogiTransAPI.showMessage(scheduleMessage, id ? "Programación actualizada." : "Viaje programado.", "success");
    } catch (error) {
        LogiTransAPI.showMessage(scheduleMessage, error.message, "error");
    }
});

document.querySelector("#schedule-cancel").addEventListener("click", function () {
    setScheduleForm(null);
});

scheduleList.addEventListener("click", async function (event) {
    const button = event.target.closest("button[data-action]");
    if (!button) {
        return;
    }
    const id = button.dataset.id;
    try {
        if (button.dataset.action === "edit") {
            const schedule = await LogiTransAPI.request("rutas", "/programaciones/" + encodeURIComponent(id));
            setScheduleForm(schedule);
            return;
        }
        if (button.dataset.action === "delete" && window.confirm("¿Eliminar esta programación?")) {
            await LogiTransAPI.request("rutas", "/programaciones/" + encodeURIComponent(id), { method: "DELETE" });
            await loadSchedules();
            LogiTransAPI.showMessage(scheduleMessage, "Programación eliminada.", "success");
        }
    } catch (error) {
        LogiTransAPI.showMessage(scheduleMessage, error.message, "error");
    }
});
