<script setup lang="ts">
/**
 * 写真がないときの挿絵。2色刷りのように、色の版と線の版を少しずらして重ねる。
 * 色の版は地域の色（CSS変数 --area）を使う。装飾なので読み上げ対象にしない。
 */
import { useId } from 'vue'

import type { MotifKind } from '@/shared/utils/motif'

defineProps<{ kind: MotifKind }>()

const dots = `dots-${useId()}`
</script>

<template>
  <svg class="motif" viewBox="0 0 400 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
    <defs>
      <pattern :id="dots" width="8" height="8" patternUnits="userSpaceOnUse" patternTransform="rotate(30)">
        <circle cx="4" cy="4" r="2" class="area" />
      </pattern>
    </defs>
    <rect width="400" height="300" class="wash" />

    <template v-if="kind === 'temple'">
      <circle cx="290" cy="90" r="46" class="sun" />
      <rect y="236" width="400" height="64" :fill="`url(#${dots})`" />
      <g class="plate">
        <path d="M60 132Q130 122 200 62Q270 122 340 132L322 150H78Z" class="area" />
        <rect x="112" y="150" width="176" height="86" class="area soft" />
        <ellipse cx="200" cy="186" rx="25" ry="31" class="sun" />
      </g>
      <g class="line">
        <path d="M60 132Q130 122 200 62Q270 122 340 132L322 150H78ZM112 150V236M288 150V236M150 150V236M250 150V236M92 236H308M80 248H320M200 62V48" />
        <path d="M100 138Q160 124 200 88Q240 124 300 138M200 150V155M176 178H224M176 194H224" />
        <ellipse cx="200" cy="186" rx="25" ry="31" /><path d="M188 155H212M188 217H212" class="thick" />
      </g>
    </template>

    <template v-else-if="kind === 'shrine'">
      <circle cx="200" cy="120" r="66" class="sun" />
      <path d="M0 240Q100 214 200 236T400 226V300H0Z" :fill="`url(#${dots})`" />
      <g class="plate">
        <path d="M84 74Q200 92 316 74L320 96Q200 108 80 96ZM106 128H294V144H106ZM128 100H150L144 256H122ZM250 100H272L278 256H256Z" class="area" />
        <path d="M30 244Q26 160 58 140Q88 162 84 244ZM322 244Q316 172 346 152Q376 172 372 244Z" class="area soft" />
      </g>
      <g class="line">
        <path d="M84 74Q200 92 316 74L320 96Q200 108 80 96ZM106 128H294V144H106ZM128 104L122 256H144L150 104M250 104L256 256H278L272 104M190 104H210V128H190Z" />
        <path d="M58 150V250M346 160V250M156 256H244M148 268H252M138 282H262" />
        <path d="M152 150Q200 172 248 150M176 160V176M200 163V180M224 160V176" class="thick" />
      </g>
    </template>

    <template v-else-if="kind === 'shopping-street'">
      <path d="M60 300V120Q200 -20 340 120V300Z" class="sun soft" />
      <path d="M170 196L60 300H340L230 196Z" :fill="`url(#${dots})`" />
      <g class="plate">
        <path d="M0 110L150 170V210L0 300ZM400 110L250 170V210L400 300Z" class="area" />
        <path d="M100 112H134V158H100ZM270 104H300V150H270Z" class="paper" />
        <circle cx="200" cy="112" r="15" class="area" />
      </g>
      <g class="line">
        <path d="M40 120Q200 -50 360 120M84 136Q200 14 316 136M124 152Q200 70 276 152M150 168Q200 118 250 168M200 36V130" />
        <path d="M0 110L150 170V210L0 300M400 110L250 170V210L400 300M50 130V270M100 150V240M350 130V270M300 150V240M170 196L60 300M230 196L340 300M150 210H250" />
        <path d="M100 112H134V158H100ZM270 104H300V150H270ZM108 124H126M108 134H126M108 144H120M278 116H292M278 126H292" />
        <circle cx="200" cy="112" r="15" />
      </g>
    </template>

    <template v-else-if="kind === 'market'">
      <rect y="214" width="400" height="86" :fill="`url(#${dots})`" />
      <g class="plate">
        <path d="M40 40H80V86Q60 102 40 86ZM120 40H160V86Q140 102 120 86ZM200 40H240V86Q220 102 200 86ZM280 40H320V86Q300 102 280 86ZM360 40H400V86Q380 102 360 86Z" class="area" />
        <path d="M112 176Q168 124 240 162L286 136Q276 176 286 210L240 188Q168 224 112 176Z" class="area soft" />
        <path d="M76 214H324L306 270H94Z" class="sun" />
      </g>
      <g class="line">
        <path d="M0 40H400M0 40V86Q20 102 40 86T80 86T120 86T160 86T200 86T240 86T280 86T320 86T360 86T400 86" />
        <path d="M112 176Q168 124 240 162L286 136Q276 176 286 210L240 188Q168 224 112 176ZM150 154Q162 176 150 198M176 160Q186 174 176 190M200 162Q208 174 200 186" />
        <circle cx="134" cy="170" r="4" class="dot" />
        <path d="M76 214H324L306 270H94ZM84 238H316M140 214L146 270M200 214V270M260 214L254 270" />
      </g>
    </template>

    <template v-else-if="kind === 'theater'">
      <rect y="224" width="400" height="76" :fill="`url(#${dots})`" />
      <g class="plate">
        <path d="M0 50H44V224H0ZM88 50H112L100 224H88ZM288 50H312V224H300ZM356 50H400V224H356Z" class="area" />
        <path d="M44 50H88V224H44ZM312 50H356V224H312Z" class="sun" />
        <path d="M168 224Q160 150 200 138Q240 150 232 224Z" class="area" />
        <path d="M164 160L122 190L134 204L170 188ZM236 160L276 144L282 160L238 184Z" class="area soft" />
        <circle cx="200" cy="112" r="25" class="paper" />
      </g>
      <g class="line">
        <path d="M0 50H400M0 34H400M44 50V224M88 50V224M112 50L100 224M312 50V224M356 50V224M288 50L300 224M0 224H400" />
        <path d="M168 224Q160 150 200 138Q240 150 232 224M164 160L122 190L134 204L170 188M236 160L276 144L282 160L238 184M200 138L190 170L206 224" />
        <circle cx="200" cy="112" r="25" />
        <path d="M175 108Q178 80 200 80T225 108Q212 92 200 94T175 108Z" class="solid" /><path d="M190 110V115M210 110V115M196 123H204" class="thick" />
        <path d="M60 34V16M140 34V16M220 34V16M300 34V16" /><path d="M50 4H70V20H50ZM130 4H150V20H130ZM210 4H230V20H210ZM290 4H310V20H290Z" />
      </g>
    </template>

    <template v-else-if="kind === 'department-store'">
      <circle cx="322" cy="62" r="34" class="sun" />
      <g class="plate">
        <path d="M70 96H330V270H70ZM162 46H238V96H162Z" class="area soft" />
        <path d="M94 270V206Q122 174 150 206V270ZM250 270V206Q278 174 306 206V270Z" class="area" />
        <path d="M172 270V196Q200 160 228 196V270Z" class="sun" />
        <path d="M200 52L206 64L220 60L214 72L226 78L214 84L220 96H180L186 84L174 78L186 72L180 60L194 64Z" class="area" />
      </g>
      <rect y="270" width="400" height="30" :fill="`url(#${dots})`" />
      <g class="line">
        <path d="M70 96H330V270H70ZM162 96V46H238V96M152 46H248M60 96H340M60 106H340M0 270H400M70 166H330M200 46V26" />
        <path d="M94 270V206Q122 174 150 206V270M250 270V206Q278 174 306 206V270M172 270V196Q200 160 228 196V270M200 178V270M122 190V270M278 190V270" />
        <path d="M86 120H106V150H86ZM120 120H140V150H120ZM154 120H174V150H154ZM188 120H212V150H188ZM226 120H246V150H226ZM260 120H280V150H260ZM294 120H314V150H294Z" />
        <circle cx="200" cy="74" r="12" />
      </g>
    </template>

    <template v-else-if="kind === 'library'">
      <rect width="400" height="300" :fill="`url(#${dots})`" class="faint" />
      <g class="plate">
        <path d="M66 52H92V130H66ZM120 40H150V130H120ZM206 60H226V130H206ZM286 46H318V130H286ZM84 168H112V252H84ZM190 158H214V252H190ZM264 176H296V252H264Z" class="area" />
        <path d="M92 66H120V130H92ZM226 48H256V130H226ZM112 156H140V252H112ZM296 160H322V252H296Z" class="sun" />
        <path d="M150 56H176V130H150ZM214 170H244V252H214Z" class="area soft" />
      </g>
      <g class="line">
        <path d="M40 130H360M40 138H360M40 252H360M40 260H360M50 24V276M350 24V276" />
        <path d="M66 52H92V130H66ZM92 66H120V130H92ZM120 40H150V130H120ZM150 56H176V130H150ZM206 60H226V130H206ZM226 48H256V130H226ZM286 46H318V130H286ZM176 130L190 62L206 66L194 130M256 130L264 72L286 76L278 130" />
        <path d="M84 168H112V252H84ZM112 156H140V252H112ZM190 158H214V252H190ZM214 170H244V252H214ZM264 176H296V252H264ZM296 160H322V252H296ZM140 252L156 172L178 176L164 252" />
        <path d="M72 66H86M72 72H86M126 56H144M126 116H144M232 62H250M292 62H312M292 68H312M90 184H106M118 172H134M196 174H208M270 190H290M302 176H316M302 236H316" />
      </g>
    </template>

    <template v-else-if="kind === 'shop'">
      <rect y="250" width="400" height="50" :fill="`url(#${dots})`" />
      <g class="plate">
        <path d="M44 64H356L336 104H64Z" class="area" />
        <path d="M110 116H156V178H110ZM160 116H206V178H160ZM210 116H256V178H210ZM260 116H300V178H260Z" class="area" />
        <path d="M120 196H290V250H120Z" class="sun" />
      </g>
      <g class="line">
        <path d="M44 64H356L336 104H64ZM64 104V250M336 104V250M0 250H400M90 64L98 104M140 64L145 104M200 64V104M260 64L255 104M310 64L302 104M100 116H306M76 24H324V56H76Z" />
        <path d="M110 116H156V178H110ZM160 116H206V178H160ZM210 116H256V178H210ZM260 116H300V178H260ZM120 196H290V250H120ZM120 212H290" />
        <path d="M134 196V186H156V196M164 196V180H190V196M200 196V188H224V196M232 196V182H254V196M262 196V188H280V196" />
      </g>
      <g class="paperline"><circle cx="133" cy="146" r="11" /><circle cx="183" cy="146" r="11" /><circle cx="233" cy="146" r="11" /><circle cx="280" cy="146" r="11" /></g>
    </template>

    <template v-else-if="kind === 'historic-building'">
      <circle cx="84" cy="62" r="34" class="sun" />
      <path d="M0 258L400 236V300H0Z" :fill="`url(#${dots})`" />
      <g class="plate">
        <path d="M24 128L60 88H206L222 128ZM206 112L238 70H372L392 112Z" class="area" />
        <path d="M40 172H214V192H40ZM222 156H384V176H222Z" class="area" />
        <path d="M54 202H120V252H54ZM296 186H368V238H296Z" class="sun" />
      </g>
      <g class="line">
        <path d="M24 128L60 88H206L222 128ZM206 112L238 70H372L392 112ZM38 128V256L214 248V128M222 112V248L384 238V112M32 172H214V192H32M222 156H388V176H222" />
        <path d="M54 102H212M46 114H216M232 82H378M224 98H386M84 88L72 128M112 88L104 128M140 88L138 128M168 88L172 128M262 70L250 112M290 70L284 112M318 70L320 112M346 70L354 112" />
        <path d="M60 138H112V164H60ZM72 138V164M84 138V164M98 138V164M138 138H192V164H138ZM152 138V164M166 138V164M180 138V164M240 122H290V148H240ZM252 122V148M264 122V148M278 122V148M310 122H364V148H310ZM324 122V148M338 122V148M350 122V148" />
        <path d="M54 202H120V253M76 202V253M98 202V252M140 202H196V250M168 202V250M240 186H280V244M296 186H368V239M320 186V241M344 186V240" />
      </g>
    </template>

    <template v-else-if="kind === 'tree'">
      <circle cx="296" cy="78" r="40" class="sun" />
      <path d="M0 246H400V300H0Z" :fill="`url(#${dots})`" />
      <g class="plate">
        <path d="M92 168Q52 150 70 112Q66 70 116 70Q132 28 182 42Q224 14 258 52Q306 54 304 100Q338 126 308 158Q292 190 250 178Q216 200 184 180Q130 198 92 168Z" class="area" />
        <path d="M182 176H222L234 252H168Z" class="area soft" />
        <path d="M148 206H180V212H148ZM152 198H176V202H152Z" class="sun" />
      </g>
      <g class="line">
        <path d="M92 168Q52 150 70 112Q66 70 116 70Q132 28 182 42Q224 14 258 52Q306 54 304 100Q338 126 308 158Q292 190 250 178Q216 200 184 180Q130 198 92 168Z" />
        <path d="M182 178Q184 220 166 254M222 178Q220 220 238 254M200 180Q196 150 160 122M206 176Q216 140 250 118M202 200Q204 130 200 88" />
        <path d="M108 112Q122 98 138 108M150 78Q166 64 184 76M232 82Q250 72 264 88M262 140Q280 132 290 144M112 144Q128 134 140 146" />
        <path d="M130 206H182M136 216H176M142 206V252M170 206V252M100 254H304Q312 268 300 276H108Q92 268 100 254ZM20 288H70M330 288H380" class="thick" />
      </g>
    </template>

    <template v-else-if="kind === 'canal'">
      <circle cx="292" cy="78" r="42" class="sun" />
      <g class="plate">
        <path d="M0 190Q200 70 400 190V214Q200 106 0 214Z" class="area" />
        <path d="M0 226H400V300H0Z" class="area soft" />
        <path d="M120 238H272L254 264H140Z" class="area" /><path d="M172 214H226V238H172Z" class="sun" />
      </g>
      <g class="line">
        <path d="M0 190Q200 70 400 190M0 214Q200 106 400 214M0 166Q200 46 400 166M40 148V194M90 126V170M145 110V154M200 106V149M255 110V154M310 126V170M360 148V194M100 168V228M300 168V228M60 190V232M340 190V232" />
        <path d="M120 238H272L254 264H140ZM172 214H226V238M166 214H232M172 226H226" />
        <path d="M14 248H70M30 264H96M300 250H372M286 270H340M120 284H196M232 282H272" />
      </g>
    </template>

    <template v-else>
      <path d="M0 250H400V300H0Z" :fill="`url(#${dots})`" />
      <g class="plate">
        <path d="M30 96H150V250H30Z" class="area" /><path d="M168 60H262V250H168Z" class="area soft" /><path d="M280 116H376V250H280Z" class="sun" />
        <circle cx="215" cy="120" r="32" class="area" /><path d="M54 190L66 168H82Q90 176 98 168H114L126 190L112 200V238H68V200Z" class="paper" />
      </g>
      <g class="line">
        <path d="M30 96H150V250H30ZM168 60H262V250H168ZM280 116H376V250H280ZM0 250H400M30 124H150M30 136H150M280 140H376M44 104H136V118H44Z" />
        <path d="M54 190L66 168H82Q90 176 98 168H114L126 190L112 200V238H68V200ZM90 172V156Q98 150 92 146" />
        <circle cx="215" cy="120" r="32" /><circle cx="215" cy="120" r="22" /><circle cx="215" cy="120" r="10" /><circle cx="215" cy="120" r="3" class="dot" />
        <path d="M190 178H240V250M215 178V250M294 156H362V200H294ZM306 250V214H334V250M328 168L350 190M306 190L322 168M100 96V50H130V78H100" />
      </g>
    </template>
  </svg>
</template>

<style scoped>
.motif {
  display: block;
  width: 100%;
  height: 100%;
}
.wash { fill: color-mix(in srgb, var(--area) 15%, var(--paper-light)); }
.area { fill: var(--area); }
.sun { fill: var(--sun); }
.paper { fill: var(--paper-light); }
.soft { opacity: 0.45; }
.faint { opacity: 0.35; }
.plate { transform: translate(5px, 4px); mix-blend-mode: multiply; }
.line,
.paperline { fill: none; stroke: var(--ink); stroke-width: 2.5; stroke-linejoin: round; stroke-linecap: round; }
.paperline { stroke: var(--paper-light); stroke-width: 3; }
.thick { stroke-width: 4; }
.dot,
.solid { fill: var(--ink); }
</style>
