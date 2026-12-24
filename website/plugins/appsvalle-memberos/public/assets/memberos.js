/* SPDX-License-Identifier: GPL-2.0-or-later */
/* ============================================================
   AppsValle MemberOS — Public JS
   ------------------------------------------------------------
   - Directory: AJAX search + filtering + load more
   ============================================================ */
(function () {
  'use strict';

  if (typeof window.MemberOS === 'undefined') return;

  // ---------------------------------------------------------
  // Directory
  // ---------------------------------------------------------
  function initDirectory() {
    var root = document.querySelector('.mos-directory');
    if (!root) return;

    var perPage    = parseInt(root.getAttribute('data-per-page'), 10) || 12;
    var qEl        = document.getElementById('mos-dir-q');
    var typeEl     = document.getElementById('mos-dir-type');
    var regionEl   = document.getElementById('mos-dir-region');
    var productEl  = document.getElementById('mos-dir-product');
    var tierEl     = document.getElementById('mos-dir-tier');
    var goBtn      = document.getElementById('mos-dir-go');
    var resultsEl  = document.getElementById('mos-dir-results');
    var countEl    = document.getElementById('mos-dir-count');
    var loadMore   = document.getElementById('mos-dir-loadmore');

    var currentPage = 1;
    var maxPage     = 1;
    var debounceTimer = null;

    function gatherFilters() {
      return {
        q:        qEl       ? qEl.value       : '',
        type:     typeEl    ? typeEl.value    : '',
        region:   regionEl  ? regionEl.value  : '',
        product:  productEl ? productEl.value : '',
        tier:     tierEl    ? tierEl.value    : '',
        per_page: perPage
      };
    }

    function fetchResults(page, append) {
      var filters = gatherFilters();
      filters.page = page || 1;

      var fd = new FormData();
      fd.append('action', 'mos_directory_search');
      fd.append('nonce',  MemberOS.nonce);
      Object.keys(filters).forEach(function (k) { fd.append(k, filters[k]); });

      if (!append) {
        resultsEl.innerHTML = '<div class="mos-dir-empty"><p>' + (MemberOS.i18n.searching || 'Searching…') + '</p></div>';
      }

      fetch(MemberOS.ajax_url, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (json) {
          if (!json || !json.success) {
            resultsEl.innerHTML = '<div class="mos-dir-empty"><p>Search failed. Try again.</p></div>';
            return;
          }
          if (append) {
            resultsEl.insertAdjacentHTML('beforeend', json.data.html);
          } else {
            resultsEl.innerHTML = json.data.html || '<div class="mos-dir-empty"><p>' + (MemberOS.i18n.no_results || 'No results.') + '</p></div>';
          }
          if (countEl) countEl.textContent = json.data.found;
          currentPage = filters.page;
          maxPage     = json.data.max_page;
          if (loadMore) {
            loadMore.style.display = (currentPage < maxPage) ? '' : 'none';
          }
        })
        .catch(function () {
          resultsEl.innerHTML = '<div class="mos-dir-empty"><p>Network error.</p></div>';
        });
    }

    function debounce(fn, ms) {
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(fn, ms);
    }

    // Listeners
    [typeEl, regionEl, productEl, tierEl].forEach(function (el) {
      if (!el) return;
      el.addEventListener('change', function () { fetchResults(1, false); });
    });
    if (qEl) {
      qEl.addEventListener('input', function () {
        debounce(function () { fetchResults(1, false); }, 350);
      });
      qEl.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); fetchResults(1, false); }
      });
    }
    if (goBtn) goBtn.addEventListener('click', function () { fetchResults(1, false); });
    if (loadMore) loadMore.addEventListener('click', function () { fetchResults(currentPage + 1, true); });

    // Initial: hydrate count from existing markup
    fetchResults(1, false);
  }

  // ---------------------------------------------------------
  // Boot
  // ---------------------------------------------------------
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDirectory);
  } else {
    initDirectory();
  }
})();
