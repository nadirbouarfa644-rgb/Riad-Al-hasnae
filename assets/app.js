// Dates : pas de date passée, et le départ suit toujours l'arrivée.
(function () {
  var i = document.getElementById('in'), o = document.getElementById('out');
  if (!i || !o) return;
  function iso(d) { var z = new Date(d.getTime() - d.getTimezoneOffset() * 60000); return z.toISOString().slice(0, 10); }
  var today = iso(new Date());
  i.min = today; o.min = today;
  function sync() {
    if (!i.value) return;
    var next = new Date(i.value + 'T00:00:00'); next.setDate(next.getDate() + 1);
    o.min = iso(next);
    if (!o.value || o.value <= i.value) o.value = iso(next);
  }
  i.addEventListener('change', sync);
  if (i.value) sync();
})();
