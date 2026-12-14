{{-- Staff/Admin: live list of customer delivery requests (updates without refreshing). --}}
<div class="card" id="liveRequests">
  <div class="toolbar">
    <h3>Customer requests <span class="badge warn" id="newCount" hidden>0 new</span></h3>
    <button type="button" class="alt sm" id="clearDone">Clear finished</button>
  </div>
  <div id="liveToast" class="flash ok" role="status" hidden></div>
  <table>
    <thead><tr><th>Customer</th><th>Order</th><th>Received</th><th>Status</th><th>Action</th></tr></thead>
    <tbody id="liveRows"></tbody>
  </table>
</div>
