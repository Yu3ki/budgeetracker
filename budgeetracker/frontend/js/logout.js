async function logout() {
  try {
    const response = await fetch("../backend/logout.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      }
    });

    const data = await response.json();

    if (data.success) {
      localStorage.removeItem("budgeeRole");
      localStorage.removeItem("userId");
      localStorage.removeItem("username");
      window.location.href = "login.html";
    }
  } catch (error) {
    console.error("Error logging out:", error);
    localStorage.removeItem("budgeeRole");
    localStorage.removeItem("userId");
    localStorage.removeItem("username");
    window.location.href = "login.html";
  }
}
