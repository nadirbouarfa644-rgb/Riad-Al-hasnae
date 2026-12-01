<?php
// Tout est dessiné en SVG intégré : aucune image externe, rien à télécharger, net sur tous les écrans.

function logo(int $s = 44): string {
  return '<svg class="logo" width="' . $s . '" height="' . $s . '" viewBox="0 0 64 64" role="img" aria-label="Riad Al Hasnae">'
    . '<rect x="13" y="13" width="38" height="38" fill="#d9a02b"/>'
    . '<rect x="13" y="13" width="38" height="38" fill="#d9a02b" transform="rotate(45 32 32)"/>'
    . '<circle cx="32" cy="32" r="17" fill="#151a3d"/>'
    . '<path d="M23 45V33a9 9 0 0 1 18 0v12z" fill="#d9a02b"/>'
    . '<path d="M27.5 45V34.5a4.5 4.5 0 0 1 9 0V45z" fill="#151a3d"/></svg>';
}

function icon(string $n): string {
  $p = [
    'pool'   => '<path d="M2 18c2 0 2-1.5 4-1.5s2 1.5 4 1.5 2-1.5 4-1.5 2 1.5 4 1.5 2-1.5 4-1.5M2 22c2 0 2-1.5 4-1.5s2 1.5 4 1.5 2-1.5 4-1.5 2 1.5 4 1.5 2-1.5 4-1.5M8 14V5a3 3 0 0 1 6 0M16 14V5"/>',
    'ac'     => '<path d="M12 2v20M4 7l16 10M20 7 4 17M9 3l3 2 3-2M9 21l3-2 3 2"/>',
    'fridge' => '<rect x="6" y="2" width="12" height="20" rx="2"/><path d="M6 10h12M9 5.5v1.5M9 13v3"/>',
    'dinner' => '<circle cx="13" cy="12" r="5.5"/><circle cx="13" cy="12" r="2"/><path d="M3 4v7a2 2 0 0 0 2 2M5 4v17M22 4c-2 2-2 6 0 8v9"/>',
    'moon'   => '<path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a7 7 0 0 0 10.5 10.5z"/>',
    'users'  => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-4 3-6 6.5-6s6.5 2 6.5 6M16 4.5a3.5 3.5 0 0 1 0 7M18 14c2.5.5 3.5 2.5 3.5 6"/>',
  ];
  return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

// Cour du riad vue à travers une arche
function hero_art(): string {
  return '<svg class="hero-art" viewBox="0 0 520 450" role="img" aria-label="Cour intérieure d’un riad avec piscine et palmiers au coucher du soleil">
<defs>
 <linearGradient id="hSky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2336a8"/><stop offset=".55" stop-color="#c8685a"/><stop offset="1" stop-color="#f2b85c"/></linearGradient>
 <linearGradient id="hPool" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#32b6d6"/><stop offset="1" stop-color="#1c7fa8"/></linearGradient>
 <clipPath id="hArch"><path d="M70 440V210C70 90 170 30 260 30S450 90 450 210V440z"/></clipPath>
</defs>
<path d="M50 440V210C50 70 160 8 260 8S470 70 470 210V440z" fill="#d9a02b"/>
<path d="M60 440V210C60 78 166 18 260 18S460 78 460 210V440z" fill="#151a3d"/>
<g clip-path="url(#hArch)">
 <rect x="0" y="0" width="520" height="450" fill="url(#hSky)"/>
 <circle cx="190" cy="250" r="46" fill="#ffe3a0" opacity=".9"/>
 <g fill="#151a3d" opacity=".88"><rect x="366" y="120" width="34" height="320"/><rect x="372" y="104" width="22" height="18"/><path d="M376 104l7-26 7 26z"/><circle cx="383" cy="74" r="4"/></g>
 <g fill="#9c3f3a"><rect x="60" y="300" width="400" height="140"/></g>
 <g fill="#151a3d" opacity=".55"><path d="M98 340v-22a14 14 0 0 1 28 0v22z"/><path d="M168 340v-22a14 14 0 0 1 28 0v22z"/><path d="M238 340v-22a14 14 0 0 1 28 0v22z"/></g>
 <g stroke="#151a3d" stroke-width="7" stroke-linecap="round" fill="none"><path d="M128 400c4-40 2-80-6-110"/><path d="M430 400c-4-40-2-70 4-100"/></g>
 <g fill="#2d7a66"><ellipse cx="122" cy="285" rx="42" ry="9" transform="rotate(-28 122 285)"/><ellipse cx="122" cy="285" rx="42" ry="9" transform="rotate(28 122 285)"/><ellipse cx="122" cy="283" rx="40" ry="8"/><ellipse cx="122" cy="285" rx="38" ry="8" transform="rotate(-70 122 285)"/><ellipse cx="122" cy="285" rx="38" ry="8" transform="rotate(70 122 285)"/>
 <ellipse cx="434" cy="298" rx="36" ry="8" transform="rotate(-28 434 298)"/><ellipse cx="434" cy="298" rx="36" ry="8" transform="rotate(28 434 298)"/><ellipse cx="434" cy="296" rx="34" ry="7"/></g>
 <rect x="60" y="340" width="400" height="100" fill="#e8dcc8"/>
 <rect x="84" y="356" width="352" height="74" rx="4" fill="url(#hPool)"/>
 <g stroke="#bfeaf5" stroke-width="2" fill="none" opacity=".75"><path d="M100 378c20-8 40 8 60 0s40 8 60 0 40 8 60 0 40 8 60 0 40 8 56 0"/><path d="M112 402c20-8 40 8 60 0s40 8 60 0 40 8 60 0 40 8 60 0"/></g>
 <ellipse cx="190" cy="372" rx="38" ry="6" fill="#ffe3a0" opacity=".35"/>
</g>
<path d="M60 440V210C60 78 166 18 260 18S460 78 460 210V440" fill="none" stroke="#d9a02b" stroke-width="3"/>
<g fill="#d9a02b"><path d="M260 0l9 9-9 9-9-9z"/></g>
</svg>';
}

// Illustration d'une chambre : 'twin' (deux lits) ou 'suite' (grand lit à baldaquin)
function room_art(string $kind): string {
  static $n = 0; $n++; $id = 'r' . $n;
  if ($kind === 'suite') {
    return '<svg class="room-art" viewBox="0 0 400 250" role="img" aria-label="Suite royale avec grand lit à baldaquin">
<defs><linearGradient id="' . $id . 'w" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2336a8"/><stop offset="1" stop-color="#151a3d"/></linearGradient>
<linearGradient id="' . $id . 's" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e98f6b"/><stop offset="1" stop-color="#f6c36a"/></linearGradient></defs>
<rect width="400" height="250" fill="url(#' . $id . 'w)"/>
<rect y="196" width="400" height="54" fill="#6b3a2a"/><rect y="196" width="400" height="5" fill="#d9a02b"/>
<g><path d="M40 190v-70a30 30 0 0 1 60 0v70z" fill="#d9a02b"/><path d="M47 190v-70a23 23 0 0 1 46 0v70z" fill="url(#' . $id . 's)"/><rect x="62" y="96" width="16" height="70" fill="#151a3d" opacity=".8"/><path d="M62 96l8-18 8 18z" fill="#151a3d" opacity=".8"/></g>
<g><path d="M300 190v-70a30 30 0 0 1 60 0v70z" fill="#d9a02b"/><path d="M307 190v-70a23 23 0 0 1 46 0v70z" fill="url(#' . $id . 's)"/><path d="M330 170c0-22 2-40-6-56M330 118c-14 0-22 8-26 18M330 118c14 0 22 8 26 18" stroke="#151a3d" stroke-width="4" fill="none" stroke-linecap="round" opacity=".8"/></g>
<path d="M120 20h160v18c-30 22-130 22-160 0z" fill="#c8685a"/><path d="M120 20c4 60 4 110 0 150M280 20c-4 60-4 110 0 150" stroke="#c8685a" stroke-width="14" fill="none"/>
<rect x="128" y="150" width="144" height="46" rx="6" fill="#3b2418"/>
<rect x="134" y="118" width="132" height="44" rx="10" fill="#f4efe6"/>
<rect x="142" y="104" width="50" height="26" rx="9" fill="#fff"/><rect x="208" y="104" width="50" height="26" rx="9" fill="#fff"/>
<rect x="128" y="150" width="144" height="38" rx="6" fill="#d9a02b"/><path d="M128 162h144" stroke="#a8761a" stroke-width="3"/>
<g fill="#d9a02b"><path d="M110 56v22M110 78l-7 12h14z"/><path d="M290 56v22M290 78l-7 12h14z"/></g>
</svg>';
  }
  return '<svg class="room-art" viewBox="0 0 400 250" role="img" aria-label="Chambre twin avec deux lits">
<defs><linearGradient id="' . $id . 's" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2336a8"/><stop offset="1" stop-color="#f2b85c"/></linearGradient></defs>
<rect width="400" height="250" fill="#e9e3f4"/>
<rect y="196" width="400" height="54" fill="#b98458"/><rect y="196" width="400" height="5" fill="#2336a8"/>
<g fill="#2336a8" opacity=".12"><path d="M0 40h400v8H0z"/></g>
<path d="M160 190v-90a40 40 0 0 1 80 0v90z" fill="#2336a8"/><path d="M168 190v-90a32 32 0 0 1 64 0v90z" fill="url(#' . $id . 's)"/>
<path d="M200 190v-95M168 140h64" stroke="#2336a8" stroke-width="3"/>
<g><rect x="24" y="150" width="116" height="40" rx="5" fill="#6b3a2a"/><rect x="30" y="128" width="104" height="38" rx="8" fill="#fff"/><rect x="36" y="116" width="40" height="22" rx="8" fill="#f4efe6"/><rect x="24" y="150" width="116" height="32" rx="5" fill="#2336a8"/><path d="M24 160h116" stroke="#d9a02b" stroke-width="3"/></g>
<g><rect x="260" y="150" width="116" height="40" rx="5" fill="#6b3a2a"/><rect x="266" y="128" width="104" height="38" rx="8" fill="#fff"/><rect x="324" y="116" width="40" height="22" rx="8" fill="#f4efe6"/><rect x="260" y="150" width="116" height="32" rx="5" fill="#d9a02b"/><path d="M260 160h116" stroke="#2336a8" stroke-width="3"/></g>
<rect x="148" y="166" width="12" height="30" fill="#6b3a2a"/><rect x="240" y="166" width="12" height="30" fill="#6b3a2a"/>
<path d="M60 20c0 14 10 24 20 24" stroke="#c8685a" stroke-width="3" fill="none"/><circle cx="80" cy="50" r="9" fill="#d9a02b"/>
<rect x="150" y="205" width="100" height="26" rx="4" fill="#c8685a" opacity=".85"/><path d="M160 218h80" stroke="#f4efe6" stroke-width="3" stroke-dasharray="6 6"/>
</svg>';
}
