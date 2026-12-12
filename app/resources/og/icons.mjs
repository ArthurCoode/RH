// Gera os ícones PNG/ICO da marca sem dependências: o desenho é só retângulos
// arredondados (mesma geometria do SVG em icon.html), rasterizados com
// supersampling 4x4 para suavizar as bordas.
//
// Uso, a partir de app/: node resources/og/icons.mjs
import { writeFileSync } from 'node:fs';
import { deflateSync } from 'node:zlib';

const FOREST = [0x0f, 0x5c, 0x4d];
const MINT = [0xd9, 0xee, 0xe5];
const AMBER = [0xf2, 0xa5, 0x41];

// Coordenadas no viewBox 32x32.
const shapes = [
    { x: 0, y: 0, w: 32, h: 32, r: 8, color: FOREST },
    ...Array.from({ length: 7 }, (_, i) => ({ x: 4 + i * 3.6, y: 9, w: 2.4, h: 14, r: 1.2, color: i >= 5 ? AMBER : MINT })),
];

function inside(s, px, py) {
    if (px < s.x || px > s.x + s.w || py < s.y || py > s.y + s.h) return false;
    const cx = Math.min(Math.max(px, s.x + s.r), s.x + s.w - s.r);
    const cy = Math.min(Math.max(py, s.y + s.r), s.y + s.h - s.r);
    return (px - cx) ** 2 + (py - cy) ** 2 <= s.r ** 2;
}

function render(size) {
    const ss = 4;
    const scale = 32 / size;
    const rgba = Buffer.alloc(size * size * 4);

    for (let y = 0; y < size; y++) {
        for (let x = 0; x < size; x++) {
            let [r, g, b, a] = [0, 0, 0, 0];
            for (let sy = 0; sy < ss; sy++) {
                for (let sx = 0; sx < ss; sx++) {
                    const px = (x + (sx + 0.5) / ss) * scale;
                    const py = (y + (sy + 0.5) / ss) * scale;
                    const hit = shapes.findLast((s) => inside(s, px, py));
                    if (hit) {
                        r += hit.color[0]; g += hit.color[1]; b += hit.color[2]; a += 255;
                    }
                }
            }
            const n = ss * ss;
            const covered = a / 255;
            const i = (y * size + x) * 4;
            rgba[i] = covered ? Math.round(r / covered) : 0;
            rgba[i + 1] = covered ? Math.round(g / covered) : 0;
            rgba[i + 2] = covered ? Math.round(b / covered) : 0;
            rgba[i + 3] = Math.round(a / n);
        }
    }

    return png(size, rgba);
}

const crcTable = Array.from({ length: 256 }, (_, n) => {
    let c = n;
    for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
    return c >>> 0;
});

function crc32(buf) {
    let c = 0xffffffff;
    for (const byte of buf) c = crcTable[(c ^ byte) & 0xff] ^ (c >>> 8);
    return (c ^ 0xffffffff) >>> 0;
}

function chunk(type, data) {
    const len = Buffer.alloc(4);
    len.writeUInt32BE(data.length);
    const body = Buffer.concat([Buffer.from(type, 'ascii'), data]);
    const crc = Buffer.alloc(4);
    crc.writeUInt32BE(crc32(body));
    return Buffer.concat([len, body, crc]);
}

function png(size, rgba) {
    const ihdr = Buffer.alloc(13);
    ihdr.writeUInt32BE(size, 0);
    ihdr.writeUInt32BE(size, 4);
    ihdr[8] = 8; // bits por canal
    ihdr[9] = 6; // RGBA
    const raw = Buffer.alloc(size * (size * 4 + 1));
    for (let y = 0; y < size; y++) {
        rgba.copy(raw, y * (size * 4 + 1) + 1, y * size * 4, (y + 1) * size * 4);
    }
    return Buffer.concat([
        Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]),
        chunk('IHDR', ihdr),
        chunk('IDAT', deflateSync(raw)),
        chunk('IEND', Buffer.alloc(0)),
    ]);
}

// ICO com PNGs embutidos (aceito por todos os navegadores atuais).
function ico(images) {
    const header = Buffer.alloc(6);
    header.writeUInt16LE(1, 2);
    header.writeUInt16LE(images.length, 4);
    let offset = 6 + 16 * images.length;
    const entries = images.map(({ size, data }) => {
        const e = Buffer.alloc(16);
        e[0] = size >= 256 ? 0 : size;
        e[1] = size >= 256 ? 0 : size;
        e.writeUInt16LE(1, 4);
        e.writeUInt16LE(32, 6);
        e.writeUInt32LE(data.length, 8);
        e.writeUInt32LE(offset, 12);
        offset += data.length;
        return e;
    });
    return Buffer.concat([header, ...entries, ...images.map((i) => i.data)]);
}

writeFileSync('public/apple-touch-icon.png', render(180));
writeFileSync('public/icon-512.png', render(512));
writeFileSync('public/favicon.ico', ico([16, 32, 48].map((size) => ({ size, data: render(size) }))));

console.log('Ícones gerados: public/apple-touch-icon.png, public/icon-512.png, public/favicon.ico');
