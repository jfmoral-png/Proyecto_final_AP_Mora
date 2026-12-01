const loginForm = document.querySelector("#login-form");
const loginMessage = document.querySelector("#login-message");

loginForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    loginMessage.textContent = "Iniciando sesión...";

    const formData = new FormData(loginForm);

    try {
        const response = await fetch(loginForm.action, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                username: formData.get("username"),
                password: formData.get("password"),
            }),
        });
        const result = await response.json();

        if (!response.ok) {
            loginMessage.textContent = result.message || "No se pudo iniciar sesión.";
            return;
        }

        window.location.href = "panel.html";
    } catch (error) {
        loginMessage.textContent = "No se pudo conectar con el servidor. Verifica que Apache y MySQL estén activos.";
    }
});