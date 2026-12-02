const loginForm = document.querySelector("#login-form");
const loginMessage = document.querySelector("#login-message");
const api = window.LogiTransAPI;

loginForm.addEventListener("submit", async function (event) {
    event.preventDefault();
    api.showMessage(loginMessage, "Iniciando sesión...");

    const formData = new FormData(loginForm);

    try {
        const result = await api.request("auth", "/login", {
            method: "POST",
            body: {
                username: formData.get("username"),
                password: formData.get("password"),
            },
        });

        if (!result || !result.token) {
            throw new Error("El servidor no devolvió un token de sesión.");
        }

        api.saveSession(result.token, result.user);
        window.location.replace("panel.html");
    } catch (error) {
        api.showMessage(loginMessage, error.message, "error");
    }
});