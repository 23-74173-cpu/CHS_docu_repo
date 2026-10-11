/* Committee member-row editor. Loaded via dynamic import() only on the
   committee edit screen. (Extracted from the inline page script; no
   behavior change.) */
(function () {
  'use strict';
  var rows = document.getElementById('member-rows');
  var tpl = document.getElementById('member-template');
  var add = document.getElementById('add-member');
  if (!rows || !tpl || !add) return;
  function reindex() {
    rows.querySelectorAll('.member-row-form').forEach(function (row, i) {
      row.querySelector('[data-member-id], input[name$="[member_id]"]').setAttribute('name', 'members[' + i + '][member_id]');
      row.querySelector('[data-name], input[name$="[name]"]').setAttribute('name', 'members[' + i + '][name]');
      row.querySelector('[data-position], input[name$="[position]"]').setAttribute('name', 'members[' + i + '][position]');
      row.querySelector('[data-rank], input[name$="[rank]"]').setAttribute('name', 'members[' + i + '][rank]');
    });
  }
  add.addEventListener('click', function () {
    var clone = tpl.content.cloneNode(true);
    clone.querySelector('[data-member-id]').setAttribute('name', 'members[__i__][member_id]');
    clone.querySelector('[data-member-id]').value = '';
    clone.querySelector('[data-name]').setAttribute('name', 'members[__i__][name]');
    clone.querySelector('[data-position]').setAttribute('name', 'members[__i__][position]');
    clone.querySelector('[data-rank]').setAttribute('name', 'members[__i__][rank]');
    rows.appendChild(clone);
    reindex();
  });
  rows.addEventListener('click', function (e) {
    if (e.target.closest('[data-remove-row]')) {
      e.target.closest('.member-row-form').remove();
      reindex();
    }
  });
})();
