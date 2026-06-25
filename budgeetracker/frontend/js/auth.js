const loginForm = document.getElementById("loginForm");
const loginError = document.getElementById("loginError");

loginForm.addEventListener("submit", async function (event) {
  event.preventDefault();

  const username = document.getElementById("username").value.trim();
  const password = document.getElementById("password").value;

  try {
    const response = await fetch("../backend/login.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify({
        username: username,
        password: password
      })
    });

    const data = await response.json();

    if (data.success) {
      localStorage.setItem("budgeeRole", data.user.role);
      localStorage.setItem("userId", data.user.id);
      localStorage.setItem("username", data.user.username);
      
      if (data.user.role === "admin") {
        window.location.href = "admin_homepage.html";
      } else {
        window.location.href = "user_homepage.html";
      }
    } else {
      loginError.textContent = data.message || "Login failed";
    }
  } catch (error) {
    loginError.textContent = "Error connecting to server: " + error.message;
  }
});
