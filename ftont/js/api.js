(function () {
    const API_BASES = {
        auth: "http://localhost:8081",
        conductores: "http://localhost:8082",
        vehiculos: "http://localhost:8083",
        rutas: "http://localhost:8084",
        viajes: "http://localhost:8085",
    };
    const TOKEN_KEY = "logitrans_token";
    const USER_KEY = "logitrans_user";
    let floatingMessage = null;
    let floatingMessageTimer = null;

    function clearSession() {
        localStorage.removeItem(TOKEN_KEY);
        localStorage.removeItem(USER_KEY);
    }

    function redirectToLogin() {
        window.location.replace("index.html");
    }

    async function request(service, path, options) {
        const settings = options || {};
        const baseUrl = API_BASES[service];
        if (!baseUrl) {
            throw new Error("No existe una URL configurada para el servicio " + service + ".");
        }

        const headers = new Headers(settings.headers || {});
        headers.set("Accept", "application/json");

        let body = settings.body;
        if (body !== undefined && body !== null && typeof body !== "string" && !(body instanceof FormData)) {
            headers.set("Content-Type", "application/json");
            body = JSON.stringify(body);
        }

        const token = localStorage.getItem(TOKEN_KEY);
        if (token && !(service === "auth" && path === "/login")) {
            headers.set("Authorization", "Bearer " + token);
        }

        let response;
        try {
            response = await fetch(baseUrl + path, {
                ...settings,
                headers,
                body,
                credentials: "omit",
            });
        } catch (error) {
            throw new Error("No se pudo conectar con " + service + " en " + baseUrl + ". Verifica que el microservicio esté iniciado.");
        }

        if (response.status === 204) {
            return null;
        }

        const responseText = await response.text();
        let result = null;
        if (responseText) {
            try {
                result = JSON.parse(responseText);
            } catch (error) {
                if (response.ok) {
                    throw new Error("El servicio " + service + " respondió con datos que no son JSON.");
                }
                result = {};
            }
        }

        if (!response.ok) {
            const message = result && (result.message || result.error);
            const apiError = new Error(message || ("Error HTTP " + response.status + " en " + service + "."));
            apiError.status = response.status;

            if (response.status === 401 && !(service === "auth" && path === "/login")) {
                clearSession();
                redirectToLogin();
            }

            throw apiError;
        }

        return result;
    }

    async function requireSession() {
        if (!localStorage.getItem(TOKEN_KEY)) {
            redirectToLogin();
            return false;
        }

        const result = await request("auth", "/session/validate", { method: "GET" });
        if (!result || result.valid !== true) {
            clearSession();
            redirectToLogin();
            return false;
        }
        return true;
    }

    function dismissMessage() {
        if (floatingMessageTimer) {
            window.clearTimeout(floatingMessageTimer);
            floatingMessageTimer = null;
        }
        if (floatingMessage) {
            floatingMessage.classList.remove("is-visible");
            floatingMessage.setAttribute("aria-hidden", "true");
        }
    }

    function getFloatingMessage() {
        if (floatingMessage) {
            return floatingMessage;
        }

        floatingMessage = document.createElement("div");
        floatingMessage.id = "floating-message";
        floatingMessage.className = "floating-message";
        floatingMessage.setAttribute("aria-hidden", "true");

        const text = document.createElement("span");
        text.className = "floating-message__text";
        floatingMessage.appendChild(text);

        const closeButton = document.createElement("button");
        closeButton.id = "floating-message-close";
        closeButton.type = "button";
        closeButton.setAttribute("aria-label", "Cerrar mensaje");
        closeButton.textContent = "×";
        closeButton.addEventListener("click", dismissMessage);
        floatingMessage.appendChild(closeButton);

        document.body.appendChild(floatingMessage);
        return floatingMessage;
    }

    function showMessage(element, message, type) {
        if (element) {
            element.textContent = "";
            element.classList.toggle("is-error", type === "error");
            element.classList.toggle("is-success", type === "success");
        }

        if (!message) {
            dismissMessage();
            return;
        }

        const toast = getFloatingMessage();
        toast.classList.remove("is-error", "is-success", "is-info");
        toast.classList.add(type === "error" ? "is-error" : (type === "success" ? "is-success" : "is-info"));
        toast.querySelector(".floating-message__text").textContent = message;
        toast.setAttribute("role", type === "error" ? "alert" : "status");
        toast.setAttribute("aria-live", type === "error" ? "assertive" : "polite");
        toast.setAttribute("aria-hidden", "false");
        toast.classList.add("is-visible");

        if (floatingMessageTimer) {
            window.clearTimeout(floatingMessageTimer);
        }
        floatingMessageTimer = window.setTimeout(dismissMessage, type === "error" ? 8000 : 5000);
    }

    window.LogiTransAPI = {
        request,
        requireSession,
        showMessage,
        saveSession(token, user) {
            localStorage.setItem(TOKEN_KEY, token);
            if (user) {
                localStorage.setItem(USER_KEY, JSON.stringify(user));
            }
        },
        clearSession,
        getUser() {
            const user = localStorage.getItem(USER_KEY);
            return user ? JSON.parse(user) : null;
        },
    };

    const logoutButton = document.querySelector("#logout-button");
    if (logoutButton) {
        logoutButton.addEventListener("click", async function (event) {
            event.preventDefault();
            try {
                await request("auth", "/logout", { method: "POST" });
            } catch (error) {
                window.alert("No se pudo cerrar la sesión en el servidor: " + error.message);
            } finally {
                clearSession();
                redirectToLogin();
            }
        });
    }
})();
