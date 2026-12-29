// Original animated puppets for the nature lessons. All coordinates are local to 300 × 300.
const {brush, buddy} = require('./mochi-illustrations.cjs');

const ink = '#214356', dark = '#182e3f', cream = '#fff4d4', pink = '#fa9d95';
const gold = '#ffd261', orange = '#f7a55c', russet = '#bc6842', cocoa = '#824938';
const grey = '#9fb8ce', charcoal = '#435873', white = '#fffdf6', red = '#f75f59';

module.exports = function drawNature(c, id, t = 0) {
  c.save();
  try {
    const {withTransform: at, oval, box, path} = brush(c);
    const phase = t * Math.PI * 2;
    const wave = Math.sin(phase * .62);
    const bob = 2.5 * Math.sin(phase * .48);
    const blink = ((t + .32) % 3.4) < .13;
    const line = (d, color = ink, width = 5) => path(d, null, color, width);
    const stroke = (d, color, width) => {
      line(d, ink, width + 9);
      line(d, color, width);
    };
    const face = (x, y, fn, scale = 1) => at(x, y + bob, scale, fn, .035 * wave);
    const sym = fn => {
      for (const side of [-1, 1]) {
        c.save();
        c.scale(side, 1);
        fn(side);
        c.restore();
      }
    };
    function eye(x, y, size = 1) {
      at(x, y, size, () => {
        if (blink) return line('M-14 0 Q0 12 14 0', ink, 4);
        oval(0, 0, 15, 20, dark);
        oval(-5, -7, 5.5, 6.3, white);
        oval(6, 6, 2.7, 3, white);
      });
    }
    function gaze(separation = 33, y = -7, scale = 1, cheek = 51) {
      for (const s of [-1, 1]) {
        eye(s * separation, y, scale);
        oval(s * cheek, y + 22, 13 * scale, 7 * scale, pink);
      }
    }
    const smile = (x = 0, y = 19, width = 15) =>
      at(x, y, width / 15, () => line('M-15 0 Q0 16 15 0', ink, 4));
    const nose = (y = 15) => {
      at(0, y, 1, () => {
        path('M-12 -4 Q0 -10 12 -4 Q10 4 0 8 Q-10 4 -12 -4Z', dark);
        line('M0 5 Q-9 18 -19 9 M0 5 Q9 18 19 9', ink, 3.5);
      });
    };
    const ears = (fur, inside, x = 60, y = -47, r = 25) => sym(() => {
      oval(x, y, r, r, fur, ink);
      oval(x, y, r * .57, r * .57, inside);
    });
    const paw = (x, y, color, size = 1) => at(x, y, size, () => {
      oval(0, 0, 30, 19, color, ink);
      line('M-8 8 L-8 16 M8 8 L8 16', ink, 3);
    });
    const body = (fur, belly, feet = fur, arms = fur) => {
      oval(150, 210, 69, 60, fur, ink);
      if (belly) oval(150, 215, 42, 41, belly);
      for (const s of [-1, 1]) {
        oval(150 + 60 * s, 211, 20, 33, arms, ink, -s * .33);
        paw(150 + 42 * s, 260, feet);
      }
    };
    const catEars = (fur, inside) => sym(() => {
      path('M24 -46 Q73 -100 75 -81 L73 -20Z', fur, ink);
      path('M40 -48 L64 -68 L63 -37Z', inside);
    });
    const catHead = fur => {
      oval(0, 0, 82, 66, fur, ink);
      oval(0, 30, 46, 29, cream);
      gaze();
      nose();
    };
    const stripes = (d, color = ink) => path(d, color);
    const feelers = (tips, color = ink) => sym(() => {
      at(25, -32, 1, () => {
        line('M0 0 Q8 -45 39 -51', color, 5);
        oval(39, -51, 8, 9, tips, ink);
      }, wave * .05);
    });

    switch (id) {
      case 'leon': {
        at(205, 225, 1, () => {
          stroke('M0 0 Q74 13 56 -47', gold, 12);
          path('M56 -39 Q25 -59 55 -80 Q81 -60 56 -39Z', russet, ink);
        }, wave * .1);
        body(gold, cream);
        face(150, 120, () => {
          const ring = Array.from({length: 14}, (_, i) => i * Math.PI / 7);
          const point = (angle, radius) => [Math.cos(angle) * radius, Math.sin(angle) * radius].join(' ');
          path('M' + point(0, 95) + ring.map(a => ' Q' + point(a + Math.PI / 14, 124) +
            ' ' + point(a + Math.PI / 7, 95)).join('') + 'Z', '#b95d36', ink);
          ears(gold, '#ffb09e', 57, -45, 23);
          catHead(gold);
          sym(() => {
            oval(36, 30, 2.8, 2.8, russet);
            oval(28, 37, 2.8, 2.8, russet);
          });
        }, .92);
        break;
      }
      case 'elefante': {
        body(grey, '#d5e2ee');
        face(150, 108, () => {
          sym(() => {
            oval(84, -3, 51, 70, grey, ink, -.35);
            oval(86, -2, 35, 51, '#f9b5bf', null, -.35);
          });
          oval(0, 0, 78, 76, '#acc7da', ink);
          gaze(35, -5, .95, 55);
          sym(() => path('M12 29 Q39 32 39 66 Q24 58 12 29Z', white, ink, 4));
          at(0, 34, 1, () => {
            const trunk = 'M-21 -8 Q-22 79 36 71 Q66 65 56 38 Q50 24 37 36 Q35 55 21 44 Q10 36 15 -7';
            path(trunk, '#acc7da', ink);
            line('M-11 12 Q0 18 11 12 M-10 28 Q0 33 9 28', '#758fa8', 4);
            oval(47, 37, 6, 3, '#607f98');
          }, wave * .09);
        }, .94);
        break;
      }
      case 'jirafa': {
        oval(150, 224, 69, 44, gold, ink);
        for (const x of [105, 195]) paw(x, 260, cocoa, .9);
        for (const s of [-1, 1]) {
          oval(150 + 55 * s, 226, 17, 31, gold, ink, -.29 * s);
          oval(150 + 44 * s, 210, 12, 10, russet);
        }
        box(116, 92, 68, 145, 29, gold, ink);
        for (const [x,y,r] of [[135,143,11],[162,166,13],[133,195,10],[162,214,9]]) {
          oval(x, y, r, r * .85, russet, null, .5);
        }
        face(150, 99, () => {
          sym(() => {
            box(23, -64, 16, 36, 8, gold, ink);
            oval(31, -65, 13, 13, cocoa, ink);
            oval(68, -25, 35, 17, gold, ink, -.5);
            oval(71, -25, 20, 8, '#ffa494', null, -.5);
          });
          oval(0, 0, 66, 56, gold, ink);
          oval(0, 31, 46, 28, cream, ink);
          gaze(31, -12, .88, 48);
          for (const s of [-1, 1]) oval(s * 12, 20, 4, 5, cocoa);
          smile(0, 33, 12);
          for (const x of [-15, 8]) oval(x, -33, 9, 6, russet);
        });
        break;
      }
      case 'cebra': {
        body(white, '#e7edf5', charcoal);
        for (const s of [-1, 1]) at(150 + s * 56, 196, 1, () => {
          line('M-11 0 L12 7 M-11 15 L12 22', charcoal, 9);
        }, -s * .35);
        face(150, 112, () => {
          sym(() => {
            oval(55, -60, 19, 31, white, ink, .55);
            oval(56, -62, 9, 19, '#f3babe', null, .55);
          });
          path('M-35 -50 L-37 -81 L-14 -72 L-2 -88 L14 -72 L37 -81 L35 -50Z', charcoal, ink);
          oval(0, 0, 74, 68, white, ink);
          sym(() => stripes('M71 -27 Q52 -32 44 -52 Q65 -42 71 -27 M69 0 L54 -21 Q72 -22 74 -9 M65 23 L55 12 L73 7 M20 -64 L31 -35 L45 -54', charcoal));
          stripes('M-12 -65 L0 -22 L12 -65Z', charcoal);
          oval(0, 36, 48, 32, '#9eafc0', ink);
          gaze(30, -9, .94, 51);
          for (const s of [-1, 1]) oval(s * 14, 29, 5, 6, ink);
          smile(0, 43);
        });
        break;
      }
      case 'mono': {
        at(203, 228, .96, () => stroke('M0 0 Q80 10 63 -52 Q49 -90 24 -67 Q9 -46 40 -41', cocoa, 15), .14 * wave);
        body('#a86343', '#f9c590', '#efaf7e');
        face(150, 111, () => {
          ears('#b9784c', '#ffb699', 75, -1, 35);
          oval(0, 0, 76, 70, '#a86343', ink);
          path('M-27 -57 Q-32 -77 -11 -88 L-8 -73 Q7 -89 27 -77 Q8 -70 9 -59', '#a86343', ink);
          path('M0 -29 C-51 -75 -81 3 -52 29 C-28 67 28 67 52 29 C81 3 51 -75 0 -29Z', '#ffdbac');
          gaze(29, -8, .95, 45);
          for (const x of [-6, 6]) oval(x, 17, 3, 3, cocoa);
          smile(0, 29);
        });
        break;
      }
      case 'tigre': {
        at(204, 233, 1, () => {
          stroke('M0 0 Q79 8 59 -63', orange, 17);
          line('M30 -4 L35 10 M55 -20 L71 -15 M54 -46 L68 -48', dark, 10);
          oval(59, -64, 10, 11, dark);
        }, .1 * wave);
        body(orange, cream, white);
        face(150, 110, () => {
          ears(orange, cocoa, 57, -49, 28);
          oval(0, 0, 83, 70, orange, ink);
          sym(() => {
            stripes('M77 -20 L50 -28 L70 -39 M82 2 L55 -9 L81 -10 M74 27 L55 16 L81 15 M18 -66 L25 -32 L37 -61', dark);
            oval(30, 30, 34, 23, cream, null, -.35);
          });
          stripes('M-11 -68 L0 -27 L11 -68Z', dark);
          gaze(31, -7, 1, 48);
          nose();
        });
        break;
      }
      case 'rinoceronte': {
        body('#909fb9', '#ccd3e1');
        face(150, 113, () => {
          sym(() => {
            oval(57, -57, 22, 35, '#a5b6cc', ink, .52);
            oval(57, -56, 11, 23, '#ffb2b0', null, .52);
          });
          oval(0, 0, 85, 70, '#a7bbce', ink);
          oval(0, 37, 62, 39, '#ccd9e9', ink);
          gaze(43, -10, .95, 62);
          path('M-17 15 Q-5 -17 0 -50 Q25 -20 19 16 Q0 25 -17 15Z', cream, ink);
          for (const s of [-1, 1]) oval(29 * s, 34, 6, 7, charcoal);
          smile(0, 49, 20);
        });
        break;
      }
      case 'hipopotamo': {
        body('#a39dd1', '#dccde8');
        face(150, 108, () => {
          ears('#aaa3d7', '#ffadbf', 62, -55, 20);
          oval(0, -3, 80, 69, '#aaa3d7', ink);
          box(-93, 5, 186, 80, 39, '#eabbd4', ink);
          gaze(35, -19, .92, 58);
          sym(() => {
            oval(44, 30, 10, 8, '#a06a91');
            box(17, 51, 17, 20, 6, white, ink);
          });
          line('M-43 46 Q0 65 43 46', ink, 4);
        });
        break;
      }
      case 'gorila': {
        oval(150, 211, 81, 62, '#425774', ink);
        oval(150, 218, 45, 43, '#8599b0');
        for (const s of [-1, 1]) {
          oval(150 + 76 * s, 214, 30, 53, charcoal, ink, -s * .26);
          paw(150 + 79 * s, 254, '#657b93', 1.05);
          paw(150 + 34 * s, 262, charcoal, .92);
        }
        face(150, 108, () => {
          ears(charcoal, '#8399ac', 80, 2, 21);
          path('M-82 -4 Q-76 -58 -24 -63 Q-14 -86 13 -86 Q25 -70 31 -65 Q88 -47 82 4 Q72 95 0 88 Q-72 95 -82 -4Z', charcoal, ink);
          sym(() => oval(30, -8, 34, 34, '#9eb1c2'));
          oval(0, 31, 56, 40, '#9eb1c2', ink);
          gaze(31, -16, .95, 55);
          oval(0, 15, 23, 13, '#637c95');
          for (const x of [-10, 10]) oval(x, 16, 5, 4, dark);
          smile(0, 37, 20);
        });
        break;
      }
      case 'panda': {
        body(white, '#fff1df', dark, dark);
        face(150, 112, () => {
          ears(dark, charcoal, 64, -51, 31);
          oval(0, 0, 86, 70, white, ink);
          sym(() => oval(36, -7, 27, 34, dark, null, .52));
          for (const s of [-1, 1]) {
            if (blink) at(s * 34, -8, 1, () => line('M-13 0 Q0 11 13 0', white, 4));
            else {
              oval(s * 34, -8, 15, 20, '#697f9b');
              eye(s * 34, -8, .88);
            }
            oval(s * 57, 23, 14, 8, pink);
          }
          nose(20);
        });
        break;
      }
      case 'rana': {
        at(12, 10 + bob, .92, () => buddy(c, 0, blink, Math.sin(phase * .84) > .8));
        break;
      }
      case 'mariposa': {
        at(150, 150 + bob, .94, () => {
          sym(() => {
            c.save();
            c.rotate(.06 * wave);
            c.scale(.92 + .07 * wave, 1);
            path('M15 4 C90 -139 151 -119 127 -41 Q114 6 41 26 C143 27 125 128 63 104 Q21 84 15 4Z', '#f38fb0', ink);
            oval(89, -57, 33, 34, gold);
            oval(90, -57, 19, 19, '#ffefb1');
            oval(71, 65, 25, 25, '#8cded1');
            oval(72, 65, 12, 12, '#fff4d4');
            oval(48, -18, 15, 12, '#ffdaec');
            oval(108, -24, 7, 7, cream);
            c.restore();
          });
          feelers('#ff90ad');
          oval(0, 53, 27, 66, '#775792', ink);
          for (const y of [49, 71, 92]) line('M-15 ' + y + ' Q0 ' + (y + 8) + ' 15 ' + y, '#ae82bc', 6);
          oval(0, -3, 57, 54, '#fbc86f', ink);
          gaze(24, -8, .84, 37);
          smile(0, 19, 14);
        });
        break;
      }
      case 'abeja': {
        at(150, 148 + 5 * wave, .93, () => {
          sym(() => {
            at(48, 21, 1, () => {
              oval(34, -32, 27, 48, '#c6efff', ink, .74);
              oval(40, 17, 26, 39, '#e3f6ff', ink, -.65);
              line('M29 -25 L44 -45', white, 6);
            }, wave * .15);
          });
          path('M-21 93 L0 130 L21 93Z', charcoal, ink);
          oval(0, 50, 59, 64, gold, ink);
          path('M-58 39 Q0 62 58 39 L57 62 Q0 87 -57 62Z M-47 80 Q0 101 47 80 L30 105 Q0 119 -30 105Z', charcoal);
          at(0, -36, 1, () => {
            feelers(charcoal);
            oval(0, 0, 67, 59, gold, ink);
            gaze(28, -7, .92, 43);
            smile(0, 21);
          });
        }, .05 * wave);
        break;
      }
      case 'caracol': {
        at(0, bob, 1, () => {
          path('M33 206 C81 186 143 230 170 185 Q171 130 198 111 L259 134 Q279 231 235 242 Q181 256 62 244 Q6 235 33 206Z', '#7cd8ab', ink);
          oval(110, 149, 79, 80, '#f39753', ink);
          oval(110, 149, 66, 65, '#ffd282');
          line('M152 190 C97 242 35 156 73 116 C123 60 183 132 139 168 C93 201 73 134 110 131 Q139 132 123 153', russet, 10);
          for (const s of [-1, 1]) {
            const x = 212 + 29 * s;
            at(x, 128, 1, () => {
              stroke('M0 0 L0 -61', '#7cd8ab', 14);
              oval(0, -61, 23, 25, white, ink);
              eye(0, -61, .86);
            }, s * .11 + wave * .07);
          }
          oval(212, 150, 54, 48, '#7cd8ab', ink);
          for (const s of [-1, 1]) oval(212 + 31 * s, 148, 10, 6, pink);
          smile(212, 157, 18);
        });
        break;
      }
      case 'hormiga': {
        at(150, 134 + bob, .92, () => {
          sym(() => {
            for (const [r, y] of [[-.28, 27], [.12, 53], [.54, 79]]) {
              at(24, y, 1, () => {
                line('M0 0 L49 5 L69 26', ink, 10);
                oval(73, 27, 11, 8, cocoa, ink);
              }, r + wave * .08);
            }
          });
          oval(0, 97, 48, 49, '#b6563c', ink);
          oval(0, 47, 32, 37, '#d77656', ink);
          oval(-12, 93, 14, 23, '#e79269', null, .4);
          at(0, -26, 1, () => {
            feelers(russet);
            oval(0, 0, 65, 60, '#df7e58', ink);
            gaze(27, -7, .95, 43);
            smile(0, 21);
          }, .03 * wave);
        });
        break;
      }
      case 'mariquita': {
        at(150, 154 + bob, .87, () => {
          sym(() => {
            for (const y of [-3, 37, 72]) line('M66 ' + y + ' L100 ' + (y + 15) + ' L110 ' + (y + 24), ink, 10);
          });
          oval(0, 37, 95, 85, red, ink);
          sym(() => {
            for (const [x,y,r] of [[40,-8,13],[67,34,15],[29,58,18],[50,88,10]]) oval(x, y, r, r, dark);
          });
          line('M0 -10 L0 120', ink, 6);
          at(0, -54, 1, () => {
            feelers(charcoal);
            oval(0, 0, 70, 58, charcoal, ink);
            oval(0, 7, 56, 46, '#f5c398');
            gaze(25, -5, .84, 39);
            smile(0, 20);
          }, .04 * wave);
        });
        break;
      }
      case 'ardilla': {
        at(201, 225, 1, () => {
          path('M-24 16 C82 42 100 -69 43 -90 Q15 -103 30 -140 C-60 -148 -57 -64 6 -46 Q48 -18 -24 16Z', '#d8793d', ink);
          path('M28 -121 C-30 -127 -39 -76 7 -64 Q32 -56 37 -42 Q39 -82 22 -90 Q12 -101 28 -121Z', '#f8bd76');
        }, .08 * wave);
        at(-28, 0, 1, () => {
          body('#d8793d', cream, '#ffbd83');
          face(150, 115, () => {
            sym(() => {
              path('M20 -45 Q61 -110 62 -78 L76 -92 L74 -21Z', '#d8793d', ink);
              oval(53, -47, 10, 21, '#ffb59b', null, .32);
            });
            catHead('#e7914d');
            box(-9, 30, 18, 15, 3, white, ink);
            line('M0 31 V44', ink, 2.5);
          });
          oval(150, 219, 25, 30, '#be7540', ink);
          oval(150, 200, 31, 15, cocoa, ink);
          line('M150 185 L156 176', cocoa, 6);
          for (const s of [-1, 1]) oval(150 + s * 35, 219, 18, 16, orange, ink);
        });
        break;
      }
      case 'erizo': {
        at(150, 154 + bob, 1, () => {
          const spikes = Array.from({length: 22}, (_, i) => {
            const a = i * Math.PI / 11;
            const point = (angle, r) => [Math.cos(angle) * r, Math.sin(angle) * r].join(' ');
            return ' L' + point(a + .14, 125) + ' L' + point(a + .28, 107);
          });
          path('M107 0' + spikes.join('') + 'Z', '#905744', ink);
          for (const s of [-1, 1]) {
            paw(s * 39, 106, '#f8c48e', .9);
            at(s * 85, 35, 1, () => line('M-8 -9 L7 8', '#f6c077', 6), -s * .75);
          }
          for (const x of [-43, 0, 43]) at(x, -85, 1, () => line('M-8 7 L0 -9 L8 7', '#f4b76f', 6));
          face(0, -1, () => {
            ears('#f5bf91', pink, 57, -43, 23);
            path('M0 -69 C90 -79 114 45 34 63 L0 83 L-34 63 C-114 45 -90 -79 0 -69Z', '#ffdcad', ink);
            gaze(34, -10, 1, 54);
            oval(0, 19, 16, 12, dark);
            oval(-5, 14, 5, 3, white);
            smile(0, 39, 18);
          });
          for (const s of [-1, 1]) oval(s * 52, 66, 18, 20, '#f5bf91', ink);
        });
        break;
      }
      case 'zorro': {
        at(194, 229, .94, () => {
          path('M-14 -4 Q85 0 64 -99 Q118 -60 66 5 Q38 36 -14 16Z', '#ee8445', ink);
          path('M67 -93 Q75 -72 66 -53 L77 -60 L83 -49 Q88 -79 67 -93Z', cream);
        }, .09 * wave);
        body('#ee8445', cream, charcoal);
        face(150, 110, () => {
          catEars('#ee8445', '#ffc2a5');
          path('M0 -65 Q72 -60 82 -1 L99 12 L76 20 L86 31 Q38 56 0 71 Q-38 56 -86 31 L-76 20 L-99 12 L-82 -1 Q-72 -60 0 -65Z', '#ee8445', ink);
          path('M-80 16 Q-47 2 0 41 Q47 2 80 16 Q51 49 0 65 Q-51 49 -80 16Z', cream);
          gaze(35, -10, 1, 57);
          nose(32);
        });
        break;
      }
      case 'buho': {
        at(150, 146 + bob, 1, () => {
          for (const s of [-1, 1]) {
            paw(s * 35, 117, gold, .9);
            at(s * 74, 32, 1, () => {
              oval(0, 13, 34, 65, russet, ink, -s * .28);
              line('M-13 14 Q0 28 13 14 M-11 35 Q0 46 11 35', '#e19a64', 6);
            }, -s * wave * .13);
          }
          oval(0, 38, 83, 79, '#b77548', ink);
          oval(0, 49, 54, 59, cream);
          for (const [x, y] of [[-20,53],[20,53],[0,78]]) at(x, y, 1, () => line('M-12 -3 Q0 13 12 -3', '#bd8757', 5));
          face(0, -46, () => {
            path('M-89 -72 L-42 -53 Q0 -65 42 -53 L89 -72 L78 -23 C122 88 -122 88 -78 -23Z', '#b77548', ink);
            sym(() => {
              oval(37, -2, 43, 43, cream, ink);
              oval(37, -2, 30, 30, gold);
              oval(59, 24, 12, 7, pink);
            });
            eye(-37, -2, 1.16);
            eye(37, -2, 1.16);
            path('M-13 14 Q0 7 13 14 L0 35Z', orange, ink, 4);
          });
        });
        break;
      }
      default: throw new Error('Nature artwork missing: ' + id);
    }
  } finally {
    c.restore();
  }
};
