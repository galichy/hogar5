<?php
/**
 * Casa de ejemplo en sección. Los objetos seguidos son botones; .on = en garantía.
 * @var array<string,array{cents:int,left:int,room:string}> $items
 */
$open = static function (string $k) use ($items): string {
    return '<g class="it on" role="button" tabindex="0" data-item="' . $k . '" aria-label="' . e(__('landing.item.' . $k)) . '"><title>' . e(__('landing.item.' . $k)) . '</title>';
};
?>
<svg class="house" viewBox="0 0 900 708" role="group" aria-label="<?= e(__('landing.house.alt')) ?>">
  <!-- Estancias -->
  <path class="tint" d="M78 232 360 44l460 188zM414 476h432v232H414z"/>
  <path class="room" d="M54 246h486v216H54zM54 476h346v232H54z"/>
  <path class="tint" d="M554 246h292v216H554z"/>

  <!-- Dormitorio -->
  <g class="ob">
    <path d="M112 282h92v78h-92zM158 282v78M112 321h92"/>
    <path d="M72 376h12v86H72zM84 416h176v30H84zM84 446v16M254 446v16"/><path class="sol" d="M140 412h120v34H140z"/><path d="M90 400h44v16H90z"/>
    <path d="M284 286h92v176h-92zM330 286v176M322 368v16M338 368v16"/>
    <path class="sol" d="M392 398h138v8H392z"/><path d="M402 406v56M520 406v56M480 406h40v26h-40z"/>
    <path d="M428 426h36v8h-36zM446 434v28M432 462h28M428 426v-34"/>
  </g>
  <?= $open('laptop') ?>
    <rect class="hit" x="412" y="330" width="104" height="72"/>
    <path class="bd" d="M426 340h74v50h-74zM414 390h98v8h-98z"/>
  </g>

  <!-- Lavadero -->
  <?= $open('boiler') ?>
    <rect class="hit" x="684" y="262" width="72" height="124"/>
    <path class="ln" d="M720 246v28M706 372v90M734 372v90"/><rect class="bd" x="690" y="274" width="60" height="98"/><path class="ln" d="M690 344h60M704 358h10M728 358h10"/>
  </g>
  <?= $open('washer') ?>
    <rect class="hit" x="572" y="374" width="90" height="88"/>
    <rect class="bd" x="578" y="380" width="78" height="82"/><path class="ln" d="M578 398h78M588 389h14M642 389h4"/><circle class="gl" cx="617" cy="430" r="23"/><path class="ln" d="M600 436c8-7 14 6 22 0s8-4 12-4"/>
  </g>
  <g class="ob"><circle cx="804" cy="322" r="27"/><path d="M772 398h64l-10 22h-44zM798 420h12v42h-12zM804 398v-14h-10"/><path d="M584 366h26l6 14h-38z"/></g>

  <!-- Cocina -->
  <?= $open('fridge') ?>
    <rect class="hit" x="66" y="534" width="78" height="174"/>
    <rect class="bd" x="72" y="540" width="66" height="168"/><path class="ln" d="M72 598h66M82 574v14M82 610v26"/>
  </g>
  <g class="ob">
    <path d="M148 634h84v74h-84zM190 634v74M304 634h88v74h-88zM348 634v74M182 664v10M198 664v10M340 664v10M356 664v10"/>
    <path class="sol" d="M144 624h252v10H144zM246 476h44v72h-44zM228 568l18-20h44l18 20v10h-80z"/>
    <path d="M350 624v-28c0-12 18-12 18 0v6M250 624v-16h34v16M284 612h22"/>
    <path class="sol" d="M320 552h72v6h-72z"/><path d="M328 530h14v22h-14zM348 536h12v16h-12zM368 526h16v26h-16z"/>
    <path d="M154 520h56v42h-56zM168 520v-12h28v12"/>
  </g>
  <?= $open('oven') ?>
    <rect class="hit" x="230" y="632" width="76" height="76"/>
    <rect class="bd" x="236" y="638" width="64" height="70"/><path class="ln" d="M236 656h64M246 647h4M258 647h4M284 647h4"/><rect class="gl" x="246" y="666" width="44" height="28"/>
  </g>

  <!-- Salón -->
  <g class="ob">
    <path d="M428 668h142v26H428zM499 668v26M438 694v14M560 694v14"/>
    <path d="M664 506h84v62h-84z"/><path class="sol" d="M676 558v-14l18-18 14 14 10-8 18 26z"/>
    <path d="M584 708l-5-30h28l-5 30z"/><path class="sol" d="M593 678c-26-14-28-44-22-60 18 12 24 34 22 60zM593 678c-4-30 6-62 24-74 6 24-4 56-24 74z"/>
    <path d="M828 708V566M814 708h28"/><path class="sol" d="M814 566l6-36h16l6 36z"/>
  </g>
  <?= $open('tv') ?>
    <rect class="hit" x="428" y="566" width="142" height="100"/>
    <rect class="bd" x="434" y="572" width="130" height="78"/><path class="ln" d="M499 650v18M480 668h38"/>
  </g>
  <?= $open('sofa') ?>
    <rect class="hit" x="614" y="606" width="190" height="102"/>
    <path class="bd" d="M634 612h146v50H634zM628 660h158v34H628zM616 640h22v54h-22zM776 640h22v54h-22z"/><path class="ln" d="M707 612v82M624 694v14M790 694v14"/>
  </g>
  <path class="cat" d="M730 660c-4-16 6-26 16-27l-1-13 7 6h7l7-6 1 14c3 8-2 11-5 13l3 13z"/>

  <!-- Desván -->
  <?= $open('bike') ?>
    <rect class="hit" x="252" y="126" width="172" height="106"/>
    <circle class="bd" cx="288" cy="202" r="28"/><circle class="bd" cx="388" cy="202" r="28"/>
    <path class="ln bk" d="M288 202l30-42h50l20 42M318 160l20 42 30-42M338 202h-50M312 150h18M318 160l-4-10M368 160l-5-18h16"/>
  </g>
  <g class="ob"><path d="M470 184h66v48h-66zM470 200h66M496 200v12h14v-12M482 146h44v38h-44zM482 158h44M570 178h76v54h-76zM594 178v-10h28v10M584 178v54M632 178v54"/></g>

  <!-- Muros: poché macizo -->
  <path class="wall" fill-rule="evenodd" d="M10 246 360 14 700 163V92h44v90l146 64h-30v462H40V246zM78 232h742L360 44zM54 246v216h486V246zM554 246v216h292V246zM54 476v232h346V476zM414 476v232h432V476z"/>
  <path class="room" d="M39 532h16v66H39zM845 532h16v84h-16z"/><path class="ob" d="M47 532v66M853 532v84"/>
</svg>
