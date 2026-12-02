const panelMessage = document.querySelector("#panel-message");

document.addEventListener("DOMContentLoaded", async function () {
    try {
        if (!(await LogiTransAPI.requireSession())) {
            return;
        }

        const [vehicles, drivers, schedules, trips] = await Promise.all([
            LogiTransAPI.request("vehiculos", "/vehiculos"),
            LogiTransAPI.request("conductores", "/conductores"),
            LogiTransAPI.request("rutas", "/programaciones"),
            LogiTransAPI.request("viajes", "/viajes"),
        ]);

        const latestTripBySchedule = new Map();
        trips.forEach(function (trip) {
            const key = String(trip.programacion_viaje_id);
            const current = latestTripBySchedule.get(key);
            const tripTime = (trip.fecha || "") + " " + (trip.hora || "");
            const currentTime = current ? (current.fecha || "") + " " + (current.hora || "") : "";
            if (!current || tripTime >= currentTime) {
                latestTripBySchedule.set(key, trip);
            }
        });

        const readCount = function (id) {
            return document.getElementById(id);
        };
        readCount("total-vehiculos").textContent = vehicles.length;
        readCount("conductores-disponibles").textContent = drivers.filter(function (driver) {
            return driver.estado === "disponible";
        }).length;
        readCount("viajes-en-transito").textContent = schedules.filter(function (schedule) {
            const latest = latestTripBySchedule.get(String(schedule.id));
            const state = latest ? latest.estado : schedule.estado;
            return state === "en_transito" || state === "retrasado";
        }).length;
        readCount("viajes-programados").textContent = schedules.filter(function (schedule) {
            const latest = latestTripBySchedule.get(String(schedule.id));
            const state = latest ? latest.estado : schedule.estado;
            return !state || state === "programado";
        }).length;

        LogiTransAPI.showMessage(panelMessage, "");
    } catch (error) {
        LogiTransAPI.showMessage(panelMessage, error.message, "error");
    }
});
