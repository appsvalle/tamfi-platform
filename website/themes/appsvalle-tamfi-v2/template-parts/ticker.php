<?php
// SPDX-License-Identifier: GPL-2.0-or-later if ( ! defined( 'ABSPATH' ) ) exit; ?>
<div class="ticker-band" aria-label="<?php esc_attr_e( 'Sector intelligence ticker', 'appsvalle-tamfi' ); ?>">
  <div class="ticker-rail">
    <?php
    // Doubled (twice) for seamless loop
    $items = '
      <span><span class="lbl arrow-new">★ Sector landmark</span> Bank of Tanzania elevates TAMFI to <strong>Guided Self-Regulator</strong> status — 11 Aug 2025</span>
      <span><span class="lbl">AGM 2026</span> 120+ members convened at Peacock Hotel, Dar es Salaam · 26 Feb 2026</span>
      <span><span class="lbl">WSS Phase 2</span> Water Supply &amp; Sanitation programme launches Phase 2 — partnership with BoT Microfinance Department</span>
      <span><span class="lbl arrow-up">▲ Partnership</span> TAWAH × TAMFI MoU signed — housing microfinance for women builders · 19 Mar 2026</span>
      <span><span class="lbl">Convening</span> 4<sup>th</sup> Microfinance Technology Summit — "Collaborate. Digitize. Empower." · Dar es Salaam 2026</span>
      <span><span class="lbl">Call for application</span> Core Banking Management System (CBMS) procurement — open to members</span>
      <span><span class="lbl arrow-up">▲ Inclusion</span> Financial Services Week 2026 — TAMFI on National Secretariat · 19–26 Jan</span>
      <span><span class="lbl">RE Financing</span> C.S. Mott Foundation extends Renewable Energy programme — 14 partner MFIs active</span>
    ';
    echo $items . $items; // duplicated for seamless infinite scroll
    ?>
  </div>
</div>
