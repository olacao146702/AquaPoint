@extends('layouts.app')
@section('title', 'Order water delivery')
@section('content')
<div class="card order">
  <div class="toolbar">
    <h2>Water delivery</h2>
    <span id="storeBadge" class="badge" role="status" aria-live="polite">Checking…</span>
  </div>
  <p id="storeMsg"><small>Checking if the store is open…</small></p>

  <button type="button" id="requestBtn" class="big" disabled>💧 Request delivery</button>

  <form id="requestForm" hidden novalidate>
    <label for="c_name">Your name</label>
    <input id="c_name" name="name" maxlength="80" autocomplete="name" required>
    <label for="c_phone">Phone number</label>
    <input id="c_phone" name="phone" type="tel" maxlength="20" autocomplete="tel" required>
    <label for="c_addr">Delivery address</label>
    <input id="c_addr" name="address" maxlength="255" autocomplete="street-address" required>
    <label for="c_qty">Number of gallons</label>
    <input id="c_qty" name="gallons" type="number" min="1" max="500" value="1" required>
    <label for="c_note">Note <small>(optional)</small></label>
    <input id="c_note" name="note" maxlength="255">
    <p class="actions"><button type="submit">Send request</button><button type="button" class="alt" id="cancelBtn">Cancel</button></p>
    <div id="formErr" class="flash err" role="alert" hidden></div>
  </form>
</div>

<div class="card" id="mineCard" hidden>
  <h3>Your requests</h3>
  <table><thead><tr><th>Order</th><th>Sent</th><th>Status</th></tr></thead><tbody id="mineRows"></tbody></table>
</div>

<script src="{{ asset('js/aquatrack-store.js') }}"></script>
<script>
(function () {
  const $ = id => document.getElementById(id);
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const badgeClass = { New: '', Accepted: 'good', 'On the way': 'good', Done: 'good', Declined: 'warn' };

  function render() {
    const open = AquaStore.getStatus().open;
    $('storeBadge').textContent = open ? '● We are OPEN' : '● We are CLOSED';
    $('storeBadge').className = 'badge ' + (open ? 'good' : 'warn');
    $('storeMsg').innerHTML = open
      ? '<small>Tap the button and our staff will receive your request right away.</small>'
      : '<small>Sorry, the store is closed right now. Please come back later.</small>';
    $('requestBtn').disabled = !open;
    if (!open) $('requestForm').hidden = true;

    const mine = AquaStore.myRequests();
    $('mineCard').hidden = mine.length === 0;
    $('mineRows').innerHTML = mine.map(r =>
      `<tr><td>${esc(r.gallons)} gallon(s)<br><small>${esc(r.address)}</small></td>
       <td>${new Date(r.createdAt).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'})}</td>
       <td><span class="badge ${badgeClass[r.status] || ''}">${esc(r.status)}</span></td></tr>`).join('');
  }

  $('requestBtn').addEventListener('click', () => { $('requestForm').hidden = false; $('requestBtn').hidden = true; $('c_name').focus(); });
  $('cancelBtn').addEventListener('click', () => { $('requestForm').hidden = true; $('requestBtn').hidden = false; });

  $('requestForm').addEventListener('submit', e => {
    e.preventDefault();
    const f = e.target, err = $('formErr');
    const data = { name: f.name.value.trim(), phone: f.phone.value.trim(), address: f.address.value.trim(),
                   gallons: parseInt(f.gallons.value, 10), note: f.note.value.trim() };
    if (!data.name || !data.phone || data.address.length < 5 || !(data.gallons >= 1 && data.gallons <= 500)) {
      err.textContent = 'Please fill in your name, phone, address (min 5 characters) and 1–500 gallons.'; err.hidden = false; return;
    }
    const res = AquaStore.addRequest(data);
    if (!res.ok) { err.textContent = res.error; err.hidden = false; return; }
    err.hidden = true; f.reset(); f.gallons.value = 1; f.hidden = true; $('requestBtn').hidden = false;
    $('storeMsg').innerHTML = '<small>✅ Request sent! Please wait for the staff to confirm.</small>';
    render();
  });

  AquaStore.subscribe(render);
  render();
})();
</script>
@endsection
