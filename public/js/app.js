document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll("form").forEach(function (form) {
    form.addEventListener("submit", function () {
      if (form.id === "registerForm") return;
      var button = form.querySelector('button[type="submit"]');
      if (!button || button.disabled) return;
      button.dataset.label = button.textContent;
      button.textContent = "Envoi en cours…";
      button.disabled = true;
    });
  });

  var search = document.querySelector("[data-book-search]");
  if (!search) return;
  var timer = null;
  var status = document.querySelector("[data-list-status]");
  var results = document.querySelector("[data-list-results]");
  function load() {
    var form = search.closest("form");
    var params = new URLSearchParams(new FormData(form));
    var target = form.action + "?" + params.toString();
    if (status) status.textContent = "Chargement…";
    fetch(target, { headers: { "X-Requested-With": "fetch" } })
      .then(function (response) {
        if (!response.ok) throw new Error("Échec du chargement");
        return response.text();
      })
      .then(function (html) {
        results.innerHTML = html;
        history.replaceState(null, "", target);
        if (status) status.textContent = "";
      })
      .catch(function () {
        if (status) status.textContent = "Impossible de charger la liste. Réessayez.";
      });
  }
  search.addEventListener("input", function () {
    window.clearTimeout(timer);
    timer = window.setTimeout(load, 300);
  });
});
