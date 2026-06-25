const registerForm = document.getElementById("registerForm");
const registerMessage = document.getElementById("registerMessage");

registerForm.addEventListener("submit", async function (event) {
  event.preventDefault();

  const fullname = document.getElementById("fullname").value.trim();
  const username = document.getElementById("newUsername").value.trim();
  const email = document.getElementById("email").value.trim();
  const password = document.getElementById("newPassword").value;

  if (!fullname || !username || !email || !password) {
    registerMessage.textContent = "All fields are required";
    registerMessage.style.color = "red";
    return;
  }

  try {
    const response = await fetch("../backend/register.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify({
        fullname: fullname,
        username: username,
        email: email,
        password: password
      })
    });

    const data = await response.json();

    if (data.success) {
      registerMessage.textContent = "Registration successful! Redirecting to login page...";
      registerMessage.style.color = "green";

      setTimeout(function () {
        window.location.href = "login.html";
      }, 1500);
    } else {
      registerMessage.textContent = data.message || "Registration failed";
      registerMessage.style.color = "red";
    }
  } catch (error) {
    registerMessage.textContent = "Error: " + error.message;
    registerMessage.style.color = "red";
  }
});
