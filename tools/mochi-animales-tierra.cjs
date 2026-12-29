// Original transparent 300 × 300 puppets. Time is in seconds, never frames.
const {brush, buddy} = require('./mochi-illustrations.cjs');
const ink = '#214356', cream = '#fff6df', white = '#fffdf7', pink = '#f9a6aa';
const gold = '#ffd261', orange = '#f6a04d', clay = '#c77446', brown = '#89533b';
const blue = '#57bde7', teal = '#3bafad', green = '#86d583', red = '#ee7067';

module.exports = function (c, id, t = 0) {
  const {oval, box, path, withTransform: at} = brush(c);
  const pulse = Math.sin(t * 3.5);
  const blink = ((t + id.length * .21) % 3.8 + 3.8) % 3.8 < .12;
  const line = (d, w = 4, color = ink) => path(d, null, color, w);
  const shape = (d, fill) => path(d, fill, ink);
  const ellipse = (x, y, w, h, fill, angle = 0) => oval(x, y, w, h, fill, ink, angle);
  const sides = fn => { fn(-1); fn(1); };
  const eyes = (x, y, dx, size = 1) => sides(side => {
    const cx = x + side * dx;
    at(cx, y, size, () => {
      if (blink) line('M-15 2 Q0 14 15 2', 5);
      else {
        oval(0, 0, 17, 22, '#182e3f');
        oval(-6, -8, 6, 7, white);
        oval(7, 7, 3, 3, white);
      }
      oval(side * 13, 25, 15, 8, '#fa9794');
    });
  });
  const smile = (x, y) => at(x, y, 1, () => line('M-15 0 Q0 17 15 0'));
  const nose = (x, y, color = ink) => at(x, y, 1, () => {
    path('M-13 -4 Q0 -10 13 -4 Q12 2 0 9 Q-12 2 -13 -4Z', color);
    line('M0 7 Q-9 19 -17 11 M0 7 Q9 19 17 11', 3.5);
  });
  const whiskers = (x, y) => sides(side => at(x + side * 69, y, 1, () => {
    c.scale(side, 1);
    line('M0 0 L28 -10 M0 10 L28 14', 3);
  }));
  const paws = (fur, toes = cream, wide = false) => {
    sides(s => ellipse(150 + s * (wide ? 69 : 52), 256, wide ? 31 : 28, 18, toes));
    ellipse(150, 216, wide ? 81 : 70, 49, fur);
    oval(150, 222, 43, 37, cream);
    sides(s => ellipse(150 + s * 45, 222, 19, 29, fur, -s * .45));
  };
  const wag = (x, y, draw, amount = .16) => at(x, y, 1, draw, pulse * amount);
  const head = fn => at(0, pulse * 1.9, 1, fn);
  const ears = (fur, size = 34) => sides(s => {
    const x = 150 + s * 73;
    ellipse(x, 74, size, size, fur);
    oval(x, 74, size * .66, size * .67, pink);
  });
  const farmBody = (fur, hoof, patch = null) => {
    sides(s => {
      const x = 150 + s * 46;
      box(x - 17, 218, 34, 51, 14, fur, ink);
      box(x - 17, 250, 34, 23, 9, hoof, ink);
    });
    ellipse(150, 210, 83, 48, fur);
    if (patch) oval(204, 213, 21, 23, patch, null, -.5);
    sides(s => {
      const x = 150 + s * 23;
      box(x - 13, 211, 26, 60, 13, fur, ink);
      box(x - 13, 251, 26, 22, 9, hoof, ink);
    });
  };
  const tail = color => wag(220, 212, () => {
    shape('M-5 0 Q39 -4 32 -40 Q49 -42 46 -18 Q42 21 -5 17Z', color);
    ellipse(39, -43, 11, 20, color, .42);
  }, .13);
  const sidewaysEars = fur => sides(s => at(150 + 75 * s, 91, 1, () => {
    c.scale(s, 1);
    shape('M-12 -10 Q20 -37 54 -20 Q43 9 9 16Z', fur);
    path('M3 -4 Q21 -19 39 -15 Q28 1 7 6Z', pink);
  }));
  const beak = (x, y) => at(x, y, 1, () => {
    shape('M-20 0 Q0 -18 20 0 Q8 19 0 19 Q-8 19 -20 0Z', orange);
    line('M-14 1 Q0 8 14 1', 3);
  });
  const birdFeet = (web = false) => sides(s => at(150 + s * 36, 235, 1, () => {
    box(-7, 0, 14, 32, 7, orange, ink);
    if (web) shape('M-10 20 Q-35 25 -28 36 Q-15 43 -5 35 Q6 43 17 35 Q35 42 29 30 Q27 22 10 20Z', orange);
    else {
      line('M0 26 L-17 36 M0 26 L0 39 M0 26 L17 36', 9);
      line('M0 26 L-17 36 M0 26 L0 39 M0 26 L17 36', 5, orange);
    }
  }));
  const birdBody = (body, wing, breast) => {
    ellipse(150, 201, 75, 55, body);
    oval(150, 207, 48, 43, breast);
    sides(s => at(150 + s * 65, 202, 1, () => {
      c.scale(s, 1);
      shape('M-16 -18 Q29 -29 27 7 Q23 33 2 34 Q-2 25 -15 29 Q-33 8 -16 -18Z', wing);
      line('M0 3 Q13 15 19 0 M0 16 Q11 24 17 15', 3);
    }, pulse * .07));
  };
  const crest = large => at(150, large ? 71 : 64, large ? 1.1 : .78, () => {
    shape('M-39 8 Q-56 -33 -28 -29 Q-16 -28 -14 -17 Q-17 -51 6 -43 Q19 -38 15 -16 Q32 -43 45 -24 Q52 -7 28 7Z', red);
  });
  const fluff = (x, y, k = 1) => at(x, y, k, () => {
    shape('M-63 14 Q-97 -16 -63 -40 Q-55 -70 -27 -61 Q-5 -85 22 -64 Q54 -78 63 -47 Q97 -41 83 -10 Q100 20 65 28 Q32 44 -2 31 Q-42 50 -63 14Z', white);
  });

  c.save();
  try {
    switch (id) {
      case 'gato':
        at(7.5, 7.5 + pulse * 1.8, .95, () => buddy(c, 2, blink));
        break;
      case 'perro':
        wag(209, 232, () => shape('M0 -10 Q50 -19 48 -57 Q49 -72 65 -62 Q83 -21 12 14Z', clay), .1);
        paws('#d99256');
        head(() => {
          ellipse(150, 125, 87, 78, '#e2a266');
          oval(106, 114, 41, 46, brown, null, -.4);
          sides(s => ellipse(150 + s * 87, 108, 26, 60, brown, s * -.28));
          oval(150, 160, 50, 36, cream);
          eyes(150, 112, 42);
          shape('M139 171 Q149 165 161 171 L160 184 Q150 198 140 184Z', pink);
          nose(150, 148);
        });
        box(99, 194, 102, 17, 9, teal, ink);
        ellipse(150, 216, 13, 13, gold);
        break;
      case 'conejo':
        paws('#f1eeef', white, true);
        head(() => {
          sides(s => {
            const x = 150 + s * 39;
            ellipse(x, 78, 28, 57, '#f1eeef', s * .21);
            oval(x, 75, 15, 44, pink, null, s * .21);
          });
          ellipse(150, 143, 84, 67, '#f1eeef');
          eyes(150, 133, 41, .96);
          oval(150, 166, 42, 27, white);
          box(138, 172, 24, 20, 4, white, ink);
          line('M150 177 L150 190', 3);
          nose(150, 158, '#ed8c94');
          whiskers(150, 165);
        });
        break;
      case 'hamster':
        paws('#e4a75c', cream, true);
        head(() => {
          ears('#e4a75c', 27);
          ellipse(150, 133, 100, 81, '#f7bb67');
          path('M150 54 Q116 92 130 120 Q57 115 59 151 Q66 211 150 211 Q230 211 241 151 Q242 113 170 120 Q182 90 150 54Z', cream);
          eyes(150, 119, 45, .9);
          nose(150, 153, '#d78485');
          for (const x of [115, 185]) oval(x, 181, 5, 4, '#e2b987');
        });
        break;
      case 'raton':
        wag(209, 240, () => {
          line('M1 0 Q53 8 60 -26 Q65 -44 46 -53', 13);
          line('M1 0 Q53 8 60 -26 Q65 -44 46 -53', 8, pink);
        }, .09);
        paws('#a8b9cb', pink);
        head(() => {
          ears('#a8b9cb', 39);
          shape('M150 56 Q72 50 68 120 Q67 162 150 200 Q232 160 232 120 Q226 53 150 56Z', '#b9c8d6');
          oval(150, 161, 44, 29, '#f2f6f7');
          eyes(150, 117, 40, .93);
          nose(150, 154, '#d77788');
          whiskers(150, 153);
        });
        break;
      case 'cobaya':
        paws('#b16a3e', white, true);
        head(() => {
          ears('#794230', 23);
          shape('M150 43 Q76 35 64 97 L45 145 L55 140 L45 181 Q100 211 150 212 Q201 211 255 181 L245 140 L255 145 L236 97 Q221 39 150 43Z', '#c47b45');
          path('M158 46 Q226 40 235 108 L208 180 Q197 114 161 121Z', '#6a453b');
          path('M125 49 Q164 62 144 91 Q170 112 170 143 Q218 130 233 184 Q152 216 67 184 Q79 134 130 143 Q103 113 125 49Z', white);
          eyes(150, 114, 43, .94);
          nose(150, 154, '#b56b69');
        });
        break;
      case 'tortuga':
        for (const x of [121, 217]) ellipse(x, 224, 25, 32, green);
        shape('M241 190 Q279 211 272 178 L245 166Z', green);
        ellipse(174, 161, 86, 69, '#56ad76');
        oval(174, 156, 70, 54, '#98cf64');
        shape('M147 128 L179 112 L211 129 L211 163 L178 181 L147 164Z', '#c5eb91');
        line('M148 128 L124 114 M210 129 L229 121 M178 181 L178 209 M147 164 L127 179 M211 163 L234 183');
        head(() => {
          ellipse(89, 133, 63, 60, '#a3e48f');
          eyes(89, 116, 30, .77);
          smile(89, 152);
        });
        break;
      case 'pez':
        head(() => {
          wag(213, 150, () => shape('M0 0 Q30 -55 59 -43 Q38 -3 62 44 Q31 49 0 0Z', '#ff827c'), .18);
          shape('M101 81 Q121 28 187 57 L193 93Z', '#f78d57');
          shape('M111 217 Q147 263 185 230 L198 195Z', '#f78d57');
          ellipse(132, 150, 100, 79, gold);
          path('M166 80 Q197 147 166 221 Q193 211 206 193 Q220 144 200 99Z', '#ff904e');
          path('M125 74 Q161 141 121 226 L151 224 Q192 138 151 76Z', cream);
          ellipse(160, 164, 26, 17, '#fe9865', .35);
          eyes(86, 132, 27, .76);
          smile(86, 170);
          oval(53, 110, 8, 5, white);
        });
        break;
      case 'vaca':
        tail('#514d59');
        farmBody(white, '#525164', '#514d59');
        head(() => {
          sidewaysEars('#544e5d');
          sides(s => at(150 + s * 58, 75, 1, () => {
            c.scale(s, 1);
            shape('M-12 -8 Q8 -42 37 -40 Q7 -24 14 1Z', '#eec184');
          }));
          ellipse(150, 123, 84, 77, white);
          path('M73 105 Q102 46 134 52 Q152 132 102 139 Q66 139 73 105Z', '#6b6270');
          eyes(150, 111, 41, .97);
          ellipse(150, 168, 61, 37, '#f6bab2');
          sides(s => oval(150 + s * 26, 160, 7, 8, brown));
          smile(150, 171);
        });
        break;
      case 'caballo':
      case 'burro': {
        const donkey = id === 'burro', fur = donkey ? '#99aabb' : '#bd7546';
        const mane = donkey ? '#3d5062' : '#72412c';
        tail(mane);
        farmBody(fur, mane);
        head(() => {
          sides(s => {
            ellipse(150 + s * 51, donkey ? 71 : 60, 20, donkey ? 47 : 32, fur, s * .37);
            oval(150 + s * 51, donkey ? 71 : 60, 11, donkey ? 33 : 18, pink, null, s * .37);
          });
          ellipse(150, 130, 76, 89, fur);
          if (donkey) shape('M101 73 Q112 43 128 47 L125 31 L145 44 L159 30 L164 46 L184 35 L199 70 L173 63 L163 83 L142 68 L130 77Z', mane);
          else {
            path('M142 60 Q136 112 152 156 L170 154 Q167 109 163 60Z', cream);
            shape('M92 74 Q91 35 142 32 Q187 20 216 72 Q183 62 163 88 L156 68 Q127 90 119 99 Q114 75 92 74Z', mane);
          }
          eyes(150, 116, 40, .9);
          ellipse(150, 177, 55, 39, donkey ? '#e2e8e8' : '#f2c28a');
          sides(s => oval(150 + s * 22, 165, 7, 8, mane));
          smile(150, 182);
        });
        break;
      }
      case 'cerdo':
        wag(219, 210, () => line('M0 0 Q38 9 42 -15 Q43 -35 29 -26 Q12 -10 37 -6 Q53 -6 53 -27', 6), .15);
        farmBody('#ffa7ae', '#e78690');
        head(() => {
          sides(s => at(150 + s * 70, 76, 1, () => {
            c.scale(s, 1);
            shape('M-22 -2 Q9 -47 43 -29 Q46 14 13 23Z', '#ffa7ae');
            path('M-3 -2 Q14 -22 29 -19 Q29 3 11 11Z', '#ea7782');
          }));
          ellipse(150, 130, 90, 77, '#ffb5b9');
          eyes(150, 115, 44, .94);
          ellipse(150, 155, 38, 27, '#f18b9c');
          sides(s => oval(150 + s * 15, 154, 6, 10, '#994651'));
          smile(150, 186);
        });
        break;
      case 'oveja':
        farmBody(white, '#536372');
        fluff(150, 212, 1.04);
        head(() => {
          sidewaysEars('#6c7d8c');
          fluff(150, 111, 1.06);
          ellipse(150, 141, 65, 70, '#77899b');
          eyes(150, 125, 33, .86);
          nose(150, 160);
          fluff(150, 71, .62);
        });
        break;
      case 'cabra':
        tail('#b7845c');
        farmBody(cream, brown);
        head(() => {
          sides(s => at(150 + s * 50, 73, 1, () => {
            c.scale(s, 1);
            shape('M-10 -11 Q-5 -53 38 -52 Q13 -30 17 7Z', '#d2a477');
            line('M-4 -23 L13 -22 M6 -37 L21 -34', 3);
          }));
          sidewaysEars('#dbb68f');
          shape('M124 177 Q127 229 153 241 Q171 216 176 177Z', white);
          ellipse(150, 127, 75, 79, cream);
          path('M150 49 Q131 92 139 142 L163 142 Q175 92 150 49Z', white);
          eyes(150, 111, 37, .95);
          nose(150, 150, brown);
        });
        break;
      case 'canario':
      case 'periquito': {
        const parrot = id === 'periquito', fur = parrot ? blue : gold;
        wag(206, 209, () => shape('M-15 -15 Q15 0 62 41 Q28 51 -17 17Z', parrot ? '#3865bd' : orange), .1);
        birdFeet();
        birdBody(fur, parrot ? '#4296cd' : '#ffbc45', parrot ? '#afe1ef' : '#fff1a0');
        head(() => {
          ellipse(150, 121, 77, 73, parrot ? '#fce379' : fur);
          if (parrot) {
            path('M87 94 Q150 16 213 94 L215 111 Q150 59 85 111Z', '#6f9c64');
            sides(s => {
              for (let i = 0; i < 3; i++) oval(150 + s * (48 - i * 9), 149 + i * 6, 4, 4, '#466795');
            });
            oval(150, 129, 15, 9, blue);
          } else {
            line('M140 51 Q123 24 111 39 M154 51 Q168 19 180 36', 6);
          }
          eyes(150, 111, 36, .92);
          beak(150, 144);
        });
        break;
      }
      case 'gallina':
      case 'gallo': {
        const rooster = id === 'gallo';
        if (rooster) {
          wag(202, 204, () => {
            shape('M-12 -5 Q12 -112 63 -106 Q94 -63 61 -39 Q56 -87 36 -49 Q27 -1 -12 13Z', teal);
            shape('M-9 7 Q9 -67 43 -46 Q76 -20 48 4 Q29 -28 17 10Z', '#376e97');
          }, .05);
        } else wag(214, 196, () => ellipse(21, -10, 19, 35, white, .6));
        birdFeet();
        birdBody(rooster ? clay : white, rooster ? '#ec9a55' : '#e9e1cf', rooster ? gold : cream);
        head(() => {
          crest(rooster);
          ellipse(150, 119, 73, 68, rooster ? '#ffbd64' : white);
          ellipse(150, 165, 13, 21, red);
          eyes(150, 109, 35, .88);
          beak(150, 139);
        });
        break;
      }
      case 'pato':
        birdFeet(true);
        birdBody('#ffe073', '#f4be51', '#fff0a7');
        head(() => {
          ellipse(150, 113, 78, 69, gold);
          line('M149 44 Q138 23 124 34 M152 44 Q165 24 174 35', 5);
          eyes(150, 103, 37, .92);
          shape('M107 141 Q113 122 150 134 Q187 122 193 141 Q205 171 150 176 Q95 171 107 141Z', orange);
          sides(s => oval(150 + s * 12, 142, 4, 3, brown));
          line('M116 152 Q150 170 184 152', 3);
        });
        break;
      case 'pavo':
        for (let i = -5; i <= 5; i++) {
          at(150, 192, .89, () => {
            ellipse(0, -92, 26, 71, i % 2 ? clay : brown);
            oval(0, -132, 20, 22, orange);
            oval(0, -139, 12, 14, gold);
          }, i * .204 + pulse * .016);
        }
        birdFeet();
        birdBody('#955738', '#bf8050', '#d29352');
        head(() => {
          ellipse(150, 125, 62, 62, '#9fdbed');
          eyes(150, 115, 30, .8);
          ellipse(161, 166, 10, 22, red, -.21);
          beak(150, 141);
        });
        break;
      default:
        throw new RangeError('Unknown Mochi animal: ' + id);
    }
  } finally {
    c.restore();
  }
};
