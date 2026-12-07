document.addEventListener("DOMContentLoaded", function () {
  var form = document.querySelector("#registerForm");
  if (!form) return;
  var fields = ["nom", "prenom", "email", "password", "confirm_password", "telephone"];
  var pending = null;
  var url = form.getAttribute("data-ajax-validation");
  var status = document.getElementById("formStatus");

  function display(result) {
    fields.forEach(function (name) {
      var input = form.elements[name];
      var feedback = document.getElementById(name + "Error");
      var message = result.errors && result.errors[name] ? result.errors[name] : "";
      input.classList.toggle("is-invalid", !!message);
      if (feedback) feedback.textContent = message;
    });
    if (status) {
      status.textContent = result.ok ? "" : "Veuillez corriger les champs indiqués.";
    }
    return result;
  }

  function validate() {
    if (pending) pending.abort();
    pending = new AbortController();
    return fetch(url, {
      method: "POST",
      body: new FormData(form),
      headers: {
        "X-Requested-With": "XMLHttpRequest",
        "X-CSRF-Token": form.elements.csrf_token.value
      },
      signal: pending.signal
    }).then(function (response) {
      if (!response.ok) throw new Error("La validation est momentanément indisponible.");
      return response.json();
    }).then(display);
  }

  form.addEventListener("submit", function (event) {
    event.preventDefault();
    validate().then(function (result) {
      if (result && result.ok) {
        var button = form.querySelector('button[type="submit"]');
        if (button) {
          button.textContent = "Envoi en cours…";
          button.disabled = true;
        }
        form.submit();
      }
    }).catch(function () {
      if (status) status.textContent = "La validation est momentanément indisponible. Réessayez.";
    });
  });
  fields.forEach(function (name) {
    form.elements[name].addEventListener("blur", function () {
      validate().catch(function () {
        if (status) status.textContent = "La validation est momentanément indisponible. Réessayez.";
      });
    });
  });
});
