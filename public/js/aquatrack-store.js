/*
 * AquaTrack front-end store (NO DATABASE NEEDED)
 * ------------------------------------------------
 * Keeps the "store open/closed" status and the customer delivery requests in the
 * browser's localStorage, and syncs between tabs/windows of the same browser
 * (customer tab <-> staff tab) using the `storage` event + BroadcastChannel.
 *
 * Later, when the backend is ready, only the functions in this file need to be
 * replaced with fetch() calls to the API (see the "BACKEND:" comments).
 */
(function () {
  const KEY_STATUS = 'aquatrack.store.status';
  const KEY_REQUESTS = 'aquatrack.delivery.requests';
  const KEY_MINE = 'aquatrack.customer.mine';
  const listeners = new Set();
  const channel = 'BroadcastChannel' in window ? new BroadcastChannel('aquatrack') : null;

  const read = (key, fallback) => {
    try { const v = localStorage.getItem(key); return v ? JSON.parse(v) : fallback; }
    catch (e) { return fallback; }
  };
  const write = (key, value) => {
    try { localStorage.setItem(key, JSON.stringify(value)); } catch (e) { console.warn('Storage unavailable', e); }
  };
  const emit = (type) => {
    listeners.forEach(fn => { try { fn(type); } catch (e) { console.error(e); } });
    if (channel) channel.postMessage({ type });
  };

  const AquaStore = {
    // ---- Store open / closed ------------------------------------------------
    // BACKEND: GET /api/store-status
    getStatus() { return read(KEY_STATUS, { open: true, updatedAt: null }); },
    // BACKEND: POST /api/store-status  { open: true|false }
    setStatus(open) { write(KEY_STATUS, { open: !!open, updatedAt: new Date().toISOString() }); emit('status'); },

    // ---- Delivery requests --------------------------------------------------
    // BACKEND: GET /api/delivery-requests
    getRequests() { return read(KEY_REQUESTS, []); },

    // BACKEND: POST /api/delivery-requests
    addRequest(data) {
      if (!this.getStatus().open) return { ok: false, error: 'The store is closed right now.' };
      const list = this.getRequests();
      const req = {
        id: Date.now().toString(36) + Math.random().toString(36).slice(2, 6),
        name: data.name, phone: data.phone, address: data.address,
        gallons: data.gallons, note: data.note || '',
        status: 'New', createdAt: new Date().toISOString(),
      };
      list.unshift(req);
      write(KEY_REQUESTS, list);
      write(KEY_MINE, [req.id, ...read(KEY_MINE, [])].slice(0, 20));
      emit('requests');
      return { ok: true, request: req };
    },

    // BACKEND: PATCH /api/delivery-requests/{id}  { status }
    updateRequest(id, status) {
      const list = this.getRequests().map(r => r.id === id ? { ...r, status, updatedAt: new Date().toISOString() } : r);
      write(KEY_REQUESTS, list); emit('requests');
    },
    clearFinished() {
      write(KEY_REQUESTS, this.getRequests().filter(r => r.status === 'New' || r.status === 'Accepted'));
      emit('requests');
    },
    myRequests() { const ids = read(KEY_MINE, []); return this.getRequests().filter(r => ids.includes(r.id)); },

    // ---- Live updates -------------------------------------------------------
    subscribe(fn) { listeners.add(fn); return () => listeners.delete(fn); },
  };

  window.addEventListener('storage', e => {
    if ([KEY_STATUS, KEY_REQUESTS].includes(e.key)) listeners.forEach(fn => fn(e.key === KEY_STATUS ? 'status' : 'requests'));
  });
  if (channel) channel.onmessage = e => listeners.forEach(fn => fn(e.data.type));

  window.AquaStore = AquaStore;
})();
