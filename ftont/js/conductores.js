const driverForm = document.querySelector("#driver-form");
const driverList = document.querySelector("#driver-list");
const driverMessage = document.querySelector("#driver-message");
const driverSearchForm = document.querySelector("#driver-search-form");

function driverField(name) {
    return driverForm.elements.namedItem(name);
}

function setDriverForm(driver) {
    driverForm.elements.namedItem("id").value = driver ? driver.id : "";
    driverField("nombre").value = driver ? (driver.nombres || driver.nombre || "") : "";
    driverField("apellido").value = driver ? (driver.apellidos || driver.apellido || "") : "";
    ["documento", "telefono", "correo", "numero_licencia", "categoria_licencia", "fecha_vencimiento_licencia", "estado"].forEach(function (name) {
        driverField(name).value = driver ? (driver[name] || "") : (name === "estado" ? "disponible" : "");
    });
    document.querySelector("#driver-submit").textContent = driver ? "Actualizar conductor" : "Guardar conductor";
    if (driver) {
        driverForm.scrollIntoView({ behavior: "smooth", block: "start" });
    }
}

function addDriverCell(row, value) {
    const cell = document.createElement("td");
    cell.textContent = value === null || value === undefined ? "" : String(value);
    row.appendChild(cell);
}

function renderDrivers(drivers) {
    driverList.replaceChildren();
    if (!drivers.length) {
        const row = document.createElement("tr");
        const cell = document.createElement("td");
        cell.colSpan = 8;
        cell.textContent = "No hay conductores para mostrar.";
        row.appendChild(cell);
        driverList.appendChild(row);
        return;
    }

    drivers.forEach(function (driver) {
        const row = document.createElement("tr");
        addDriverCell(row, [driver.nombres || driver.nombre, driver.apellidos || driver.apellido].filter(Boolean).join(" "));
        addDriverCell(row, driver.documento);
        addDriverCell(row, driver.telefono);
        addDriverCell(row, driver.correo);
        addDriverCell(row, driver.numero_licencia);
        addDriverCell(row, driver.fecha_vencimiento_licencia);

        const statusCell = document.createElement("td");
        const statusSelect = document.createElement("select");
        statusSelect.dataset.statusId = driver.id;
        [["disponible", "Disponible"], ["en_ruta", "En ruta"], ["inactivo", "Inactivo"]].forEach(function (optionData) {
            const option = document.createElement("option");
            option.value = optionData[0];
            option.textContent = optionData[1];
            option.selected = driver.estado === option.value;
            statusSelect.appendChild(option);
        });
        statusCell.appendChild(statusSelect);
        row.appendChild(statusCell);

        const actions = document.createElement("td");
        [["edit", "Editar"], ["delete", "Eliminar"]].forEach(function (actionData) {
            const button = document.createElement("button");
            button.type = "button";
            button.dataset.action = actionData[0];
            button.dataset.id = driver.id;
            button.textContent = actionData[1];
            actions.appendChild(button);
        });
        row.appendChild(actions);
        driverList.appendChild(row);
    });
}

async function loadDrivers() {
    const params = new URLSearchParams(new FormData(driverSearchForm));
    const query = params.toString();
    const drivers = await LogiTransAPI.request("conductores", "/conductores" + (query ? "?" + query : ""));
    renderDrivers(drivers);
}

document.addEventListener("DOMContentLoaded", async function () {
    try {
        if (await LogiTransAPI.requireSession()) {
            await loadDrivers();
        }
    } catch (error) {
        LogiTransAPI.showMessage(driverMessage, error.message, "error");
    }
});

driverSearchForm.addEventListener("submit", async function (event) {
    event.preventDefault();
    try {
        await loadDrivers();
        LogiTransAPI.showMessage(driverMessage, "Búsqueda actualizada.", "success");
    } catch (error) {
        LogiTransAPI.showMessage(driverMessage, error.message, "error");
    }
});

driverForm.addEventListener("submit", async function (event) {
    event.preventDefault();
    const values = Object.fromEntries(new FormData(driverForm).entries());
    const id = values.id;
    const payload = {
        documento: values.documento,
        telefono: values.telefono,
        correo: values.correo,
        numero_licencia: values.numero_licencia,
        categoria_licencia: values.categoria_licencia,
        fecha_vencimiento_licencia: values.fecha_vencimiento_licencia,
        estado: values.estado,
    };

    if (id) {
        payload.nombres = values.nombre;
        payload.apellidos = values.apellido;
    } else {
        payload.nombre = values.nombre;
        payload.apellido = values.apellido;
    }

    try {
        await LogiTransAPI.request("conductores", id ? "/conductores/" + encodeURIComponent(id) : "/conductores", {
            method: id ? "PUT" : "POST",
            body: payload,
        });
        setDriverForm(null);
        await loadDrivers();
        LogiTransAPI.showMessage(driverMessage, id ? "Conductor actualizado." : "Conductor registrado.", "success");
    } catch (error) {
        LogiTransAPI.showMessage(driverMessage, error.message, "error");
    }
});

document.querySelector("#driver-cancel").addEventListener("click", function () {
    setDriverForm(null);
});

driverList.addEventListener("click", async function (event) {
    const button = event.target.closest("button[data-action]");
    if (!button) {
        return;
    }
    const id = button.dataset.id;
    try {
        if (button.dataset.action === "edit") {
            const result = await LogiTransAPI.request("conductores", "/conductores/" + encodeURIComponent(id));
            setDriverForm(result.conductor);
            return;
        }
        if (button.dataset.action === "delete" && window.confirm("¿Eliminar este conductor?")) {
            await LogiTransAPI.request("conductores", "/conductores/" + encodeURIComponent(id), { method: "DELETE" });
            await loadDrivers();
            LogiTransAPI.showMessage(driverMessage, "Conductor eliminado.", "success");
        }
    } catch (error) {
        LogiTransAPI.showMessage(driverMessage, error.message, "error");
    }
});

driverList.addEventListener("change", async function (event) {
    const select = event.target.closest("select[data-status-id]");
    if (!select) {
        return;
    }
    try {
        await LogiTransAPI.request("conductores", "/conductores/" + encodeURIComponent(select.dataset.statusId) + "/estado", {
            method: "PATCH",
            body: { estado: select.value },
        });
        LogiTransAPI.showMessage(driverMessage, "Estado del conductor actualizado.", "success");
    } catch (error) {
        LogiTransAPI.showMessage(driverMessage, error.message, "error");
        await loadDrivers();
    }
});
