const routeForm = document.querySelector("#route-form");
const routeList = document.querySelector("#route-list");
const routeMessage = document.querySelector("#route-message");
const routeSearchForm = document.querySelector("#route-search-form");

function setRouteForm(route) {
    routeForm.elements.namedItem("id").value = route ? route.id : "";
    ["ciudad origen", "ciudad destino", "distancia", "tiempo estimado", "observaciones"].forEach(function (name) {
        routeForm.elements.namedItem(name).value = route ? (route[name] ?? "") : "";
    });
    document.querySelector("#route-submit").textContent = route ? "Actualizar ruta" : "Guardar ruta";
    if (route) {
        routeForm.scrollIntoView({ behavior: "smooth", block: "start" });
    }
}

function addRouteCell(row, value) {
    const cell = document.createElement("td");
    cell.textContent = value === null || value === undefined ? "" : String(value);
    row.appendChild(cell);
}

function renderRoutes(routes) {
    routeList.replaceChildren();
    if (!routes.length) {
        const row = document.createElement("tr");
        const cell = document.createElement("td");
        cell.colSpan = 6;
        cell.textContent = "No hay rutas para mostrar.";
        row.appendChild(cell);
        routeList.appendChild(row);
        return;
    }

    routes.forEach(function (route) {
        const row = document.createElement("tr");
        ["ciudad origen", "ciudad destino", "distancia", "tiempo estimado", "observaciones"].forEach(function (name) {
            addRouteCell(row, route[name]);
        });
        const actions = document.createElement("td");
        [["edit", "Editar"], ["delete", "Eliminar"]].forEach(function (actionData) {
            const button = document.createElement("button");
            button.type = "button";
            button.dataset.action = actionData[0];
            button.dataset.id = route.id;
            button.textContent = actionData[1];
            actions.appendChild(button);
        });
        row.appendChild(actions);
        routeList.appendChild(row);
    });
}

async function loadRoutes() {
    const params = new URLSearchParams(new FormData(routeSearchForm));
    const query = params.toString();
    const routes = await LogiTransAPI.request("rutas", "/rutas" + (query ? "?" + query : ""));
    renderRoutes(routes);
}

document.addEventListener("DOMContentLoaded", async function () {
    try {
        if (await LogiTransAPI.requireSession()) {
            await loadRoutes();
        }
    } catch (error) {
        LogiTransAPI.showMessage(routeMessage, error.message, "error");
    }
});

routeSearchForm.addEventListener("submit", async function (event) {
    event.preventDefault();
    try {
        await loadRoutes();
        LogiTransAPI.showMessage(routeMessage, "Búsqueda actualizada.", "success");
    } catch (error) {
        LogiTransAPI.showMessage(routeMessage, error.message, "error");
    }
});

routeForm.addEventListener("submit", async function (event) {
    event.preventDefault();
    const values = Object.fromEntries(new FormData(routeForm).entries());
    const id = values.id;
    delete values.id;
    values.distancia = Number(values.distancia);

    try {
        await LogiTransAPI.request("rutas", id ? "/rutas/" + encodeURIComponent(id) : "/rutas", {
            method: id ? "PUT" : "POST",
            body: values,
        });
        setRouteForm(null);
        await loadRoutes();
        LogiTransAPI.showMessage(routeMessage, id ? "Ruta actualizada." : "Ruta registrada.", "success");
    } catch (error) {
        LogiTransAPI.showMessage(routeMessage, error.message, "error");
    }
});

document.querySelector("#route-cancel").addEventListener("click", function () {
    setRouteForm(null);
});

routeList.addEventListener("click", async function (event) {
    const button = event.target.closest("button[data-action]");
    if (!button) {
        return;
    }
    const id = button.dataset.id;
    try {
        if (button.dataset.action === "edit") {
            const route = await LogiTransAPI.request("rutas", "/rutas/" + encodeURIComponent(id));
            setRouteForm(route);
            return;
        }
        if (button.dataset.action === "delete" && window.confirm("¿Eliminar esta ruta?")) {
            await LogiTransAPI.request("rutas", "/rutas/" + encodeURIComponent(id), { method: "DELETE" });
            await loadRoutes();
            LogiTransAPI.showMessage(routeMessage, "Ruta eliminada.", "success");
        }
    } catch (error) {
        LogiTransAPI.showMessage(routeMessage, error.message, "error");
    }
});
