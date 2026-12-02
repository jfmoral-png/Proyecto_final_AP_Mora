const vehicleForm = document.querySelector("#vehicle-form");
const vehicleList = document.querySelector("#vehicle-list");
const vehicleMessage = document.querySelector("#vehicle-message");
const vehicleSearchForm = document.querySelector("#vehicle-search-form");

function setVehicleForm(vehicle) {
    vehicleForm.elements.namedItem("id").value = vehicle ? vehicle.id : "";
    ["placa", "tipo_vehiculo", "marca", "modelo", "capacidad_carga", "estado"].forEach(function (name) {
        vehicleForm.elements.namedItem(name).value = vehicle ? (vehicle[name] ?? "") : (name === "estado" ? "disponible" : "");
    });
    document.querySelector("#vehicle-submit").textContent = vehicle ? "Actualizar vehículo" : "Guardar vehículo";
    if (vehicle) {
        vehicleForm.scrollIntoView({ behavior: "smooth", block: "start" });
    }
}

function addVehicleCell(row, value) {
    const cell = document.createElement("td");
    cell.textContent = value === null || value === undefined ? "" : String(value);
    row.appendChild(cell);
}

function renderVehicles(vehicles) {
    vehicleList.replaceChildren();
    if (!vehicles.length) {
        const row = document.createElement("tr");
        const cell = document.createElement("td");
        cell.colSpan = 7;
        cell.textContent = "No hay vehículos para mostrar.";
        row.appendChild(cell);
        vehicleList.appendChild(row);
        return;
    }

    vehicles.forEach(function (vehicle) {
        const row = document.createElement("tr");
        ["placa", "tipo_vehiculo", "marca", "modelo", "capacidad_carga"].forEach(function (name) {
            addVehicleCell(row, vehicle[name]);
        });

        const statusCell = document.createElement("td");
        const statusSelect = document.createElement("select");
        statusSelect.dataset.statusId = vehicle.id;
        [["disponible", "Disponible"], ["en_ruta", "En ruta"], ["mantenimiento", "Mantenimiento"], ["inactivo", "Inactivo"]].forEach(function (optionData) {
            const option = document.createElement("option");
            option.value = optionData[0];
            option.textContent = optionData[1];
            option.selected = vehicle.estado === option.value;
            statusSelect.appendChild(option);
        });
        statusCell.appendChild(statusSelect);
        row.appendChild(statusCell);

        const actions = document.createElement("td");
        [["edit", "Editar"], ["delete", "Eliminar"]].forEach(function (actionData) {
            const button = document.createElement("button");
            button.type = "button";
            button.dataset.action = actionData[0];
            button.dataset.id = vehicle.id;
            button.textContent = actionData[1];
            actions.appendChild(button);
        });
        row.appendChild(actions);
        vehicleList.appendChild(row);
    });
}

async function loadVehicles() {
    const params = new URLSearchParams(new FormData(vehicleSearchForm));
    const query = params.toString();
    const vehicles = await LogiTransAPI.request("vehiculos", "/vehiculos" + (query ? "?" + query : ""));
    renderVehicles(vehicles);
}

document.addEventListener("DOMContentLoaded", async function () {
    try {
        if (await LogiTransAPI.requireSession()) {
            await loadVehicles();
        }
    } catch (error) {
        LogiTransAPI.showMessage(vehicleMessage, error.message, "error");
    }
});

vehicleSearchForm.addEventListener("submit", async function (event) {
    event.preventDefault();
    try {
        await loadVehicles();
        LogiTransAPI.showMessage(vehicleMessage, "Búsqueda actualizada.", "success");
    } catch (error) {
        LogiTransAPI.showMessage(vehicleMessage, error.message, "error");
    }
});

vehicleForm.addEventListener("submit", async function (event) {
    event.preventDefault();
    const values = Object.fromEntries(new FormData(vehicleForm).entries());
    const id = values.id;
    delete values.id;
    values.capacidad_carga = Number(values.capacidad_carga);

    try {
        await LogiTransAPI.request("vehiculos", id ? "/vehiculos/" + encodeURIComponent(id) : "/vehiculos", {
            method: id ? "PUT" : "POST",
            body: values,
        });
        setVehicleForm(null);
        await loadVehicles();
        LogiTransAPI.showMessage(vehicleMessage, id ? "Vehículo actualizado." : "Vehículo registrado.", "success");
    } catch (error) {
        LogiTransAPI.showMessage(vehicleMessage, error.message, "error");
    }
});

document.querySelector("#vehicle-cancel").addEventListener("click", function () {
    setVehicleForm(null);
});

vehicleList.addEventListener("click", async function (event) {
    const button = event.target.closest("button[data-action]");
    if (!button) {
        return;
    }
    const id = button.dataset.id;
    try {
        if (button.dataset.action === "edit") {
            const vehicles = await LogiTransAPI.request("vehiculos", "/vehiculos");
            const vehicle = vehicles.find(function (item) {
                return String(item.id) === String(id);
            });
            if (!vehicle) {
                throw new Error("No se encontró el vehículo seleccionado.");
            }
            setVehicleForm(vehicle);
            return;
        }
        if (button.dataset.action === "delete" && window.confirm("¿Eliminar este vehículo?")) {
            await LogiTransAPI.request("vehiculos", "/vehiculos/" + encodeURIComponent(id), { method: "DELETE" });
            await loadVehicles();
            LogiTransAPI.showMessage(vehicleMessage, "Vehículo eliminado.", "success");
        }
    } catch (error) {
        LogiTransAPI.showMessage(vehicleMessage, error.message, "error");
    }
});

vehicleList.addEventListener("change", async function (event) {
    const select = event.target.closest("select[data-status-id]");
    if (!select) {
        return;
    }
    try {
        await LogiTransAPI.request("vehiculos", "/vehiculos/" + encodeURIComponent(select.dataset.statusId) + "/estado", {
            method: "PATCH",
            body: { estado: select.value },
        });
        LogiTransAPI.showMessage(vehicleMessage, "Estado del vehículo actualizado.", "success");
    } catch (error) {
        LogiTransAPI.showMessage(vehicleMessage, error.message, "error");
        await loadVehicles();
    }
});
