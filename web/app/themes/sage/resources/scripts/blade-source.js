/**
 * Sorgente Blade senza il codice e senza i commenti, per i test che leggono le
 * view (`blade-attributes.test.js`, `components.test.js`). Le parti tolte
 * diventano spazi, con gli a capo al loro posto: posizioni e righe restano
 * quelle dell'originale.
 */

/** Sostituisce un tratto con spazi, lasciando gli a capo (per i numeri di riga). */
export const blank = (text) => text.replace(/[^\n]/g, ' ');

/**
 * Fine (esclusa) delle parentesi bilanciate che si aprono a `start`, saltando
 * le stringhe PHP. -1 se non si chiudono.
 *
 * @param {string} source
 * @param {number} start Indice della `(`.
 */
function closingParen(source, start) {
  let depth = 0;

  for (let i = start; i < source.length; i++) {
    const char = source[i];

    if (char === "'" || char === '"') {
      for (i++; i < source.length && source[i] !== char; i++) {
        if (source[i] === '\\') {
          i++;
        }
      }
    } else if (char === '(') {
      depth++;
    } else if (char === ')' && --depth === 0) {
      return i + 1;
    }
  }

  return -1;
}

/**
 * La view con i commenti (`{{-- --}}`, `<!-- -->`) e il contenuto di `<script>`
 * e `<style>` sostituiti da spazi: resta il markup con il codice Blade/PHP.
 *
 * @param {string} source
 * @returns {string}
 */
export function maskComments(source) {
  return source
    .replace(/\{\{--[\s\S]*?--\}\}/g, blank)
    .replace(/<!--[\s\S]*?-->/g, blank)
    .replace(/<(script|style)\b[^>]*>[\s\S]*?<\/\1\s*>/gi, (match) => {
      const open = match.indexOf('>') + 1;
      const close = match.lastIndexOf('<');

      return match.slice(0, open) + blank(match.slice(open, close)) + match.slice(close);
    });
}

/**
 * La view con il codice Blade/PHP, i commenti e il contenuto di `<script>` e
 * `<style>` sostituiti da spazi: resta solo l'HTML scritto com'è.
 *
 * @param {string} source
 * @returns {string}
 */
export function maskBlade(source) {
  let masked = maskComments(source)
    .replace(/@php\b(?!\s*\()[\s\S]*?@endphp\b/g, blank)
    .replace(/\{!![\s\S]*?!!\}/g, blank)
    .replace(/(?<!@)\{\{[\s\S]*?\}\}/g, blank);

  // Argomenti delle direttive: @if (...), @foreach(...), @class([...]), @php(...).
  for (const match of [...masked.matchAll(/(?<![\w@])@[a-zA-Z]+\s*\(/g)]) {
    const open = match.index + match[0].length - 1;
    const end = closingParen(masked, open);

    if (end !== -1) {
      masked = masked.slice(0, open) + blank(masked.slice(open, end)) + masked.slice(end);
    }
  }

  return masked;
}
